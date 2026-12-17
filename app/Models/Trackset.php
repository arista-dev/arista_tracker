<?php

namespace App\Models;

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

    /** Active track sets with the number of trackings, for the dashboard picker. */
    public static function getForDashboard(int $companyId): Collection
    {
        return static::where('company_id', $companyId)
            ->where('is_active', true)
            ->withCount('trackings')
            ->orderBy('name')
            ->get();
    }

    /** One track set of the company with its steps; 404 otherwise. */
    public static function findForCompany(int $companyId, int $id): self
    {
        return static::where('company_id', $companyId)
            ->with(['company', 'details.creator', 'details.rejectTo'])
            ->findOrFail($id);
    }
}
