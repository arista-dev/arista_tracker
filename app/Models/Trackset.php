<?php

namespace App\Models;

use App\Support\AppContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    /* ---------------- Track Set Management ---------------- */

    /**
     * Companies whose track sets the navbar company configures: itself and the partners linked
     * to it (company_details.company_id = navbar company; inactive links included, so an
     * existing flow can still be maintained).
     */
    public static function manageableCompanyIds(AppContext $context): array
    {
        $own = (int) $context->companyId();

        return array_values(array_unique([$own, ...CompanyDetail::partnerIdsFor([$own])]));
    }

    /** Track sets for Track Set Management: own and partners', with counts. */
    public static function getManageable(AppContext $context): Collection
    {
        return static::whereIn('company_id', static::manageableCompanyIds($context))
            ->with('company')
            ->withCount(['details', 'trackings'])
            ->orderByRaw('company_id = ? DESC', [$context->companyId()])
            ->orderBy('name')
            ->get();
    }

    /** One manageable track set with its steps; 404 otherwise. */
    public static function findManageable(AppContext $context, int $id): self
    {
        return static::whereIn('company_id', static::manageableCompanyIds($context))
            ->with(['company', 'details.creator', 'details.rejectTo'])
            ->findOrFail($id);
    }

    /** Is the name used by another track set of the company? (case-insensitive) */
    public static function isNameTaken(int $companyId, string $name, ?int $exceptId = null): bool
    {
        return static::where('company_id', $companyId)
            ->whereRaw('lower(name) = lower(?)', [trim($name)])
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    public static function saveFromForm(int $companyId, array $data, ?self $trackSet): self
    {
        $trackSet ??= new static(['company_id' => $companyId]);
        $trackSet->fill(['name' => trim($data['name']), 'is_active' => (bool) ($data['is_active'] ?? false)])->save();

        return $trackSet;
    }

    /** Unfinished trackings of this track set. */
    public function openTrackingsCount(): int
    {
        return $this->trackings()->whereNull('finished_at')->count();
    }

    /** Unfinished trackings currently on each step: [step id => count]. */
    public function openTrackingsPerStep(): array
    {
        return $this->trackings()->whereNull('finished_at')
            ->selectRaw('current_detail_id, count(*) as total')->groupBy('current_detail_id')
            ->pluck('total', 'current_detail_id')->map(fn ($n) => (int) $n)->all();
    }

    /**
     * Add a step. A final step stays last: a new non-final step goes in front of it.
     * $data: action, step_type, allowed_roles[], requires_attachment, reject_to_detail_id
     */
    public function addStep(array $data, int $actorId): TracksetDetail
    {
        return DB::transaction(function () use ($data, $actorId) {
            $steps = $this->details()->lockForUpdate()->get();
            $final = $steps->firstWhere('step_type', TracksetDetail::TYPE_FINAL);

            if ($data['step_type'] === TracksetDetail::TYPE_FINAL && $final) {
                throw ValidationException::withMessages(['step_type' => "Track set ini sudah punya step final ({$final->action})."]);
            }
            if ($final) {
                $sequence = $final->sequence;
                $final->update(['sequence' => $final->sequence + 1]);
            } else {
                $sequence = (int) $steps->max('sequence') + 1;
            }

            return TracksetDetail::create(TracksetDetail::valuesFromForm($data) + [
                'trackset_id' => $this->id,
                'sequence' => $sequence,
                'created_by' => $actorId,
            ]);
        });
    }

    public function updateStep(TracksetDetail $step, array $data): void
    {
        DB::transaction(function () use ($step, $data) {
            $step->update(TracksetDetail::valuesFromForm($data));
            $this->assertFinalIsLast();
        });
    }

    /** Swap a step with its neighbour ('up' / 'down'). */
    public function moveStep(TracksetDetail $step, string $direction): void
    {
        DB::transaction(function () use ($step, $direction) {
            $other = $direction === 'up' ? $step->previous() : $step->next();
            if (! $other) {
                return;
            }
            [$a, $b] = [$step->sequence, $other->sequence];
            // Move the later one first so a reject target is never placed after its approval step
            if ($direction === 'up') {
                $step->update(['sequence' => $b]);
                $other->update(['sequence' => $a]);
            } else {
                $other->update(['sequence' => $a]);
                $step->update(['sequence' => $b]);
            }
            $this->assertFinalIsLast();
        });
    }

    /** Soft delete; refused while unfinished trackings are on the step (the trigger also guards reject targets). */
    public function deleteStep(TracksetDetail $step): void
    {
        $open = $this->trackings()->whereNull('finished_at')->where('current_detail_id', $step->id)->count();
        if ($open) {
            throw ValidationException::withMessages(['step' => "Step \"{$step->action}\" tidak bisa dihapus: {$open} tracking sedang di step ini."]);
        }
        $step->delete();
    }

    /** Soft delete the whole track set, only when it was never used. */
    public function deleteIfUnused(): void
    {
        if ($this->trackings()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['trackset' => 'Track set yang sudah punya tracking tidak bisa dihapus; nonaktifkan saja.']);
        }
        $this->delete();
    }

    private function assertFinalIsLast(): void
    {
        $steps = $this->details()->get();
        $finals = $steps->where('step_type', TracksetDetail::TYPE_FINAL);
        if ($finals->count() > 1) {
            throw ValidationException::withMessages(['step_type' => 'Hanya boleh ada satu step final.']);
        }
        if ($finals->isNotEmpty() && $finals->first()->id !== $steps->last()->id) {
            throw ValidationException::withMessages(['step_type' => 'Step final harus menjadi step terakhir.']);
        }
    }
}
