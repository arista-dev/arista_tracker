<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Role extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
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

    /**
     * Permission keys the code knows, with a default label. The labels shown in Role Management
     * come from standar_values (purpose role_label); these fill in keys missing there.
     */
    public const DEFAULT_PERMISSIONS = [
        'dashboard.view' => 'Dashboard',
        'tracking.view' => 'Tracking – view',
        'tracking.create' => 'Tracking – create',
        'tracking.update' => 'Tracking – update status',
        'tracking.delete' => 'Tracking – delete',
        'tracking.logistic' => 'Tracking – logistic',
        'report.view' => 'Report – view',
        'report.export' => 'Report – export',
        'config.company' => 'Config – companies',
        'config.user' => 'Config – users',
        'config.user.all' => 'Config – users, all companies',   // Master User: assign any company (internal users only)
        'config.role' => 'Config – roles',
        'config.trackset' => 'Config – track sets',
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

    /* ---------------- Role Management ---------------- */

    /** key => label: standar_values (role_label) in their order, then code defaults missing there. */
    public static function permissionLabels(): array
    {
        $labels = StandarValue::labels(StandarValue::PURPOSE_ROLE_LABEL);

        return $labels + array_diff_key(self::DEFAULT_PERMISSIONS, $labels);
    }

    /** The labels grouped by the part before the dot: ['tracking' => ['tracking.view' => '…'], …] */
    public static function permissionGroups(): array
    {
        $groups = [];
        foreach (static::permissionLabels() as $key => $label) {
            $groups[strstr($key, '.', true) ?: $key][$key] = $label;
        }

        return $groups;
    }

    /** Active roles with permissions and how often they are used. */
    public static function getListForConfig(): \Illuminate\Database\Eloquent\Collection
    {
        $roles = static::getList(withPermissions: true);
        $members = UserDetail::whereIn('role_id', $roles->pluck('id'))
            ->selectRaw('role_id, count(*) as total')->groupBy('role_id')->pluck('total', 'role_id');
        foreach ($roles as $role) {
            $role->members_count = (int) ($members[$role->id] ?? 0);
        }

        return $roles;
    }

    /** Non-deleted steps whose allowed_roles contain this role, with their track set. */
    public function stepsUsing(): \Illuminate\Database\Eloquent\Collection
    {
        return TracksetDetail::whereRaw('allowed_roles @> ?::jsonb', [json_encode([$this->id])])
            ->whereHas('trackset')
            ->with('trackset.company')
            ->orderBy('trackset_id')->orderBy('sequence')
            ->get();
    }

    /** Is the name used by another active role? (case-insensitive) */
    public static function isNameTaken(string $name, ?int $exceptId = null): bool
    {
        return static::active()
            ->whereRaw('lower(name) = lower(?)', [trim($name)])
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    /**
     * Create or update a role and replace its permissions.
     * $data: name, tracking_access, permissions (keys; unknown keys are ignored)
     */
    public static function saveFromForm(array $data, ?self $role): self
    {
        return DB::transaction(function () use ($data, $role) {
            $role ??= new static();
            $role->fill(['name' => trim($data['name']), 'tracking_access' => $data['tracking_access']])->save();

            $wanted = array_values(array_intersect(array_unique($data['permissions'] ?? []), array_keys(static::permissionLabels())));
            $role->permissions()->whereNotIn('permission', $wanted ?: [''])->delete();
            $have = $role->permissions()->pluck('permission')->all();
            foreach (array_diff($wanted, $have) as $key) {
                $role->permissions()->create(['permission' => $key]);
            }

            \App\Support\AccessCache::flushAfterCommit();   // the permission delete above fires no model event

            return $role->load('permissions');
        });
    }

    /** "Delete" = deleted flag; the row stays for history (memberships and steps keep their id). */
    public function markDeleted(): void
    {
        $this->update(['deleted' => true]);
    }
}
