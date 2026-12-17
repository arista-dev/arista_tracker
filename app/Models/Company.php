<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'company_type'];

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

    /**
     * Internal companies with their branches, for the Company -> Branch picker:
     * [{id, code, name, branches: [{id, name}]}]. Head office first, then by name.
     */
    public static function getBranchTree(): array
    {
        return static::where('company_type', self::TYPE_INTERNAL)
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
}
