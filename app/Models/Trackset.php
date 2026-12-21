<?php

namespace App\Models;

use App\Support\AppContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Trackset extends Model
{
    use SoftDeletes;

    protected $fillable = ['company_id', 'name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Steps in order. */
    public function details(): HasMany
    {
        return $this->hasMany(TracksetDetail::class)->orderBy('sequence');
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(Tracking::class);
    }

    /** Track sets of one company, by name. Optionally with step / tracking counts. */
    public static function getByCompanyId(int $companyId, bool $activeOnly = true, bool $withCounts = false): Collection
    {
        return static::where('company_id', $companyId)
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->when($withCounts, fn ($q) => $q->with('company')->withCount(['details', 'trackings']))
            ->with('details')
            ->orderBy('name')
            ->get();
    }

    /** The first (non-deleted) step: the one a new tracking starts on. */
    public function firstStep(): ?TracksetDetail
    {
        return $this->relationLoaded('details') ? $this->details->first() : $this->details()->first();
    }

    /** Creating a tracking in this set needs a document (its first step requires an attachment). */
    public function needsAttachmentOnCreate(): bool
    {
        return (bool) $this->firstStep()?->requires_attachment;
    }

    /**
     * Track sets for the dashboard: the company's own, those of its linked partners, plus those
     * of trackings the user can see (e.g. a supplier's track set handled at one of this
     * company's branches). With the number of trackings.
     */
    public static function getForDashboard(AppContext $context): Collection
    {
        return static::visibleQuery($context)->withCount('trackings')->orderBy('name')->get();
    }

    /** Same set, for the tracking list filter. */
    public static function getVisibleFor(AppContext $context): Collection
    {
        return static::visibleQuery($context)->orderBy('name')->get();
    }

    /**
     * Active track sets visible in the context company:
     *  - its own,
     *  - those of the partners linked to it (company_details.company_id = context company,
     *    active link): e.g. AJL sees PT Kuda Liar's track set before any tracking exists,
     *  - those used by trackings the user can see (also after a link was deactivated).
     * Partners don't see their internal companies' track sets: the link is read from the
     * internal side only.
     */
    private static function visibleQuery(AppContext $context): \Illuminate\Database\Eloquent\Builder
    {
        $companyId = $context->companyId();
        $used = Tracking::visibleFor($context)->select('trackings.trackset_id')->distinct();
        $partners = CompanyDetail::query()
            ->select('partner_company_id')
            ->where('company_id', $companyId)
            ->where('is_active', true);   // SoftDeletes: deleted links are left out

        return static::where('is_active', true)->where(function ($q) use ($companyId, $used, $partners) {
            $q->where('company_id', $companyId)
                ->orWhereIn('company_id', $partners)
                ->orWhereIn('id', $used);
        });
    }

    /** One track set of the company with its steps; 404 otherwise. */
    public static function findForCompany(int $companyId, int $id): self
    {
        return static::where('company_id', $companyId)
            ->with(['company', 'details.creator', 'details.rejectTo'])
            ->findOrFail($id);
    }
}
