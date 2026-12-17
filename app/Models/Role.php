<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'deleted'];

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
