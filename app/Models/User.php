<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['username', 'name', 'email', 'password', 'user_type', 'is_active', 'last_login_at'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const TYPE_INTERNAL = 'internal';
    public const TYPE_EXTERNAL = 'external';

    /** The users table has no remember_token column ("remember me" is off). */
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /** Company memberships (users_detail rows). */
    public function details(): HasMany
    {
        return $this->hasMany(UserDetail::class);
    }

    /** Companies the user belongs to, with the role per company on the pivot. */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'users_detail')
            ->using(UserDetail::class)
            ->withPivot(['id', 'role_id'])
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /** The user's membership in one company, or null. */
    public function detailFor(int $companyId): ?UserDetail
    {
        return $this->details()->where('company_id', $companyId)->with('role.permissions')->first();
    }

    public function isExternal(): bool
    {
        return $this->user_type === self::TYPE_EXTERNAL;
    }

    /** Users registered in one company, with all their memberships. */
    public static function getListByCompany(int $companyId): \Illuminate\Database\Eloquent\Collection
    {
        return static::whereHas('details', fn ($q) => $q->where('company_id', $companyId))
            ->with(['details.company', 'details.role'])
            ->orderBy('username')
            ->get();
    }
}
