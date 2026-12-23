<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Partner link: company_id = the internal company, partner_company_id = the external partner.
 * A partner can be linked to several internal companies. Inactive links keep their history
 * (existing trackings stay as they are) but allow no new trackings.
 */
class CompanyDetail extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
    use SoftDeletes;

    protected $table = 'company_details';

    protected $fillable = ['company_id', 'partner_company_id', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** The internal company. */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** The external partner. */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'partner_company_id');
    }

    /** Link two companies (one internal, one external, in either order). */
    public static function link(Company $a, Company $b, int $actorId): self
    {
        [$internal, $external] = $a->isInternal() ? [$a, $b] : [$b, $a];

        return static::create([
            'company_id' => $internal->id,
            'partner_company_id' => $external->id,
            'is_active' => true,
            'created_by' => $actorId,
        ]);
    }

    /** The other side of the link, seen from $company. */
    public function counterpartOf(Company $company): ?Company
    {
        return $this->company_id === $company->id ? $this->partner : $this->company;
    }

    /** A link that touches the given company; 404 otherwise. */
    public static function findForCompany(int $companyId, int $linkId): self
    {
        return static::whereKey($linkId)
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhere('partner_company_id', $companyId))
            ->firstOrFail();
    }

    /** Internal company ids linked to a partner (active links only unless $activeOnly is false). */
    public static function internalIdsFor(int $partnerId, bool $activeOnly = true): array
    {
        return static::where('partner_company_id', $partnerId)
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->pluck('company_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Partner ids linked to any of these internal companies (inactive links included). */
    public static function partnerIdsFor(array $internalIds): array
    {
        return static::whereIn('company_id', $internalIds)
            ->pluck('partner_company_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
