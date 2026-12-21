<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public $timestamps = false;

    /** roles.tracking_access: which trackings the role sees (see database/sql/tracking_access.sql). */
    public const ACCESS_OWN = 'own';         // assigned to / created by me
    public const ACCESS_BRANCH = 'branch';   // everything at my branch
    public const ACCESS_COMPANY = 'company'; // everything at my company's branches

    public const ACCESS_LABELS = [
        self::ACCESS_OWN => 'Own (assigned / created)',
        self::ACCESS_BRANCH => 'Branch',
        self::ACCESS_COMPANY => 'Company (all branches)',
    ];

    protected $fillable = ['name', 'tracking_access', 'deleted'];

    protected $attributes = ['tracking_access' => self::ACCESS_OWN];

    protected function casts(): array
    {
        return ['deleted' => 'boolean'];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /** Roles that are not marked as deleted. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('deleted', false);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->permissions->contains('permission', $permission);
    }

    /** Active roles by name, optionally with their permissions. */
    public static function getList(bool $withPermissions = false): \Illuminate\Database\Eloquent\Collection
    {
        return static::active()
            ->when($withPermissions, fn ($q) => $q->with('permissions'))
            ->orderBy('name')
            ->get();
    }
}
