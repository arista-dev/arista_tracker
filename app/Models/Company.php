<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'company_type', 'parent_id'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'users_detail')
            ->using(UserDetail::class)
            ->withPivot(['id', 'role_id'])
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    public function tracksets(): HasMany
    {
        return $this->hasMany(Trackset::class);
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(Tracking::class);
    }

    public static function getList(): \Illuminate\Database\Eloquent\Collection
    {
        return static::orderBy('code')->get();
    }

    public const TYPE_INTERNAL = 'internal';
    public const TYPE_EXTERNAL = 'external';

    /** Group tree (internal companies only): the parent company. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'parent_id');
    }

    /** Partner links where this is the internal company. */
    public function partnerLinks(): HasMany
    {
        return $this->hasMany(CompanyDetail::class, 'company_id');
    }

    /** Partner links where this is the external partner. */
    public function internalLinks(): HasMany
    {
        return $this->hasMany(CompanyDetail::class, 'partner_company_id');
    }

    public function isInternal(): bool
    {
        return $this->company_type === self::TYPE_INTERNAL;
    }

    /** Links of this company, whichever side it is on, with the other company loaded. */
    public function links(): \Illuminate\Support\Collection
    {
        return ($this->isInternal()
            ? $this->partnerLinks()->with('partner')
            : $this->internalLinks()->with('company'))
            ->get()
            ->sortBy(fn (CompanyDetail $d) => $d->counterpartOf($this)?->code)
            ->values();
    }

    /**
     * Internal companies with their branches, for the Company -> Branch picker:
     * [{id, code, name, branches: [{id, name}]}]. Head office first, then by name.
     * For a partner's track set ($trackSetCompanyId external) only the internal companies
     * with an active link to that partner. $keepCompanyId stays in the list anyway (an existing
     * tracking whose link was deactivated later).
     */
    public static function getBranchTree(?int $trackSetCompanyId = null, ?int $keepCompanyId = null): array
    {
        // Cached (AccessCache): renewed when a company, branch or partner link changes
        return \App\Support\AccessCache::remember(
            'branch_tree:' . (int) $trackSetCompanyId . ':' . (int) $keepCompanyId,
            fn () => json_decode(json_encode(static::buildBranchTree($trackSetCompanyId, $keepCompanyId)), true)   // plain arrays
        );
    }

    private static function buildBranchTree(?int $trackSetCompanyId, ?int $keepCompanyId): array
    {
        $owner = $trackSetCompanyId ? static::find($trackSetCompanyId) : null;

        return static::where('company_type', self::TYPE_INTERNAL)
            ->when($owner && ! $owner->isInternal(), fn ($q) => $q->whereIn('id', [
                ...CompanyDetail::internalIdsFor($owner->id),
                ...array_filter([$keepCompanyId]),
            ]))
            ->with(['branches' => fn ($q) => $q->orderByDesc('is_ho')->orderBy('branch_name')])
            ->orderBy('code')
            ->get()
            ->map(fn (Company $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'branches' => $c->branches->map(fn (Branch $b) => [
                    'id' => $b->id,
                    'name' => $b->short_name . ' · ' . $b->branch_name . ($b->isExternal() ? ' (external)' : ''),
                ])->values(),
            ])
            ->values()
            ->all();
    }

    /** Ids of this company's group descendants (parent_id tree, internal only), itself excluded. */
    public static function descendantIds(array $companyIds): array
    {
        if (! $companyIds) {
            return [];
        }
        $rows = DB::select('
            WITH RECURSIVE down AS (
                SELECT id FROM companies WHERE parent_id = ANY(?::bigint[]) AND deleted_at IS NULL
                UNION
                SELECT c.id FROM companies c JOIN down ON c.parent_id = down.id WHERE c.deleted_at IS NULL
            )
            SELECT id FROM down', ['{' . implode(',', array_map('intval', $companyIds)) . '}']);

        return array_map(fn ($r) => (int) $r->id, $rows);
    }

    /* ---------------- Master Company (Configuration > Master Company) ---------------- */

    /** All companies for the list page, with branch / member counts and their links. */
    public static function getListForConfig(): \Illuminate\Database\Eloquent\Collection
    {
        return static::with(['parent', 'partnerLinks.partner', 'internalLinks.company'])
            ->withCount(['branches', 'users'])
            ->orderBy('company_type')
            ->orderBy('code')
            ->get();
    }

    /** Is the code free? (codes are unique among all companies, deleted ones too) */
    public static function isCodeTaken(string $code, ?int $exceptId = null): bool
    {
        return static::withTrashed()
            ->whereRaw('lower(code) = lower(?)', [trim($code)])
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    /** Has the company got trackings (own track sets or worked at its branches)? The code is part of TRC numbers. */
    public function hasTrackings(): bool
    {
        return Tracking::where('company_id', $this->id)
            ->orWhereIn('ars_branch_id', Branch::where('company_id', $this->id)->select('id'))
            ->exists();
    }

    /** Companies that may be the parent: internal, not itself and not one of its descendants. */
    public static function parentOptions(?self $company = null): \Illuminate\Database\Eloquent\Collection
    {
        $exclude = $company ? [$company->id, ...static::descendantIds([$company->id])] : [];

        return static::where('company_type', self::TYPE_INTERNAL)
            ->whereNotIn('id', $exclude)
            ->orderBy('code')
            ->get();
    }

    /** Companies of the other type that are not linked yet (for "add link"). */
    public function linkOptions(): \Illuminate\Database\Eloquent\Collection
    {
        $linked = $this->links()->map(fn (CompanyDetail $d) => $d->counterpartOf($this)?->id)->filter()->all();

        return static::where('company_type', $this->isInternal() ? self::TYPE_EXTERNAL : self::TYPE_INTERNAL)
            ->whereNotIn('id', $linked)
            ->orderBy('code')
            ->get();
    }

    /**
     * Create a company with its head-office branch and optional first links.
     * $data: code, name, company_type, parent_id (internal only), link_ids (companies of the other type)
     */
    public static function createFromForm(array $data, int $actorId): self
    {
        return DB::transaction(function () use ($data, $actorId) {
            $type = $data['company_type'];
            $company = static::create([
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'company_type' => $type,
                'parent_id' => $type === self::TYPE_INTERNAL ? ($data['parent_id'] ?? null) : null,
            ]);
            Branch::create([
                'company_id' => $company->id,
                'short_name' => 'HO',
                'branch_name' => 'Head Office',
                'address' => null,
                'is_ho' => true,
                'branch_type' => $type,
            ]);
            foreach (array_unique($data['link_ids'] ?? []) as $otherId) {
                CompanyDetail::link($company, static::findOrFail($otherId), $actorId);
            }

            return $company;
        });
    }

    /** Edit name, parent and (while it has no trackings) code. The type is fixed. */
    public function updateFromForm(array $data): void
    {
        $values = [
            'name' => trim($data['name']),
            'parent_id' => $this->isInternal() ? ($data['parent_id'] ?? null) : null,
        ];
        if (isset($data['code'])) {
            $values['code'] = strtoupper(trim($data['code']));
        }
        $this->update($values);
    }
}
