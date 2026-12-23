<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Tracking;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

/**
 * Who is using the app right now and in which company.
 *
 * One instance per request. Everything that reads trackings should start from
 * trackings(), so the company and access rules are applied in one place.
 */
#[Scoped]
class AppContext
{
    private bool $resolved = false;

    private ?User $user = null;

    /** @var Collection<int, UserDetail> */
    private Collection $memberships;

    private ?UserDetail $membership = null;

    /** tracking_scope() row for the current company, loaded once per request. */
    private ?array $trackingScope = null;

    private bool $trackingScopeLoaded = false;

    public function user(): ?User
    {
        $this->resolve();

        return $this->user;
    }

    public function check(): bool
    {
        return $this->user() !== null && $this->membership !== null;
    }

    /** The current company membership (company + role + permissions). */
    public function membership(): ?UserDetail
    {
        $this->resolve();

        return $this->membership;
    }

    /** @return Collection<int, UserDetail> every company the user belongs to */
    public function memberships(): Collection
    {
        $this->resolve();

        return $this->memberships;
    }

    public function companyId(): ?int
    {
        return $this->membership()?->company_id;
    }

    public function roleId(): ?int
    {
        return $this->membership()?->role_id;
    }

    public function can(string $permission): bool
    {
        return (bool) $this->membership()?->role?->hasPermission($permission);
    }

    /**
     * What the user reaches in the current company, from the database rule
     * (tracking_scope in database/sql/tracking_access.sql):
     *   company_id, user_type, role_id, access_level (own | branch | company), branch_id, branch_ids.
     * Null without a membership.
     */
    public function trackingScope(): ?array
    {
        if (! $this->trackingScopeLoaded) {
            $this->trackingScopeLoaded = true;
            $user = $this->user();
            $companyId = $this->companyId();
            if ($user && $companyId) {
                // Cached with the memberships: it only changes with them or with the company's branches
                $this->trackingScope = AccessCache::remember("scope:{$user->id}:{$companyId}", function () use ($user, $companyId) {
                    $row = DB::selectOne('SELECT * FROM public.tracking_scope(?, ?)', [$user->id, $companyId]);
                    if (! $row) {
                        return null;
                    }
                    $ids = trim((string) $row->branch_ids, '{}');
                    $scope = (array) $row;
                    $scope['branch_ids'] = $ids === '' ? [] : array_map('intval', explode(',', $ids));

                    return $scope;
                });
            }
        }

        return $this->trackingScope;
    }

    /**
     * Trackings this user may see in the current company: by their role's tracking_access
     * (own / branch / company) and their branch; see Tracking::scopeVisibleTo.
     */
    public function trackings(): Builder
    {
        return Tracking::visibleFor($this);
    }

    /** Where to land after login or company switch. */
    /**
     * Where a logged-in user lands: dashboard, else tracking, else the first menu item they may
     * open (e.g. Master User for a role with config.* only), else the "no access" page.
     * Never 'login': /login sends logged-in users to / again, which would loop.
     */
    public function homeRoute(): string
    {
        if ($this->can('dashboard.view')) {
            return 'dashboard';
        }
        if ($this->can('tracking.view')) {
            return 'tracking.index';
        }
        $permissions = $this->membership()?->role?->permissions->pluck('permission')->all() ?? [];

        return Menu::firstRouteForUser($permissions, $this->companyId()) ?? 'no-access';
    }

    /** Switch to another company the user belongs to. */
    public function switchCompany(int $companyId): bool
    {
        $this->trackingScope = null;
        $this->trackingScopeLoaded = false;
        $target = $this->memberships()->firstWhere('company_id', $companyId);
        if (! $target) {
            return false;
        }

        session()->put('company_id', $companyId);
        $this->membership = $target;

        return true;
    }

    /** The arrays the layout header and sidebar expect. */
    public function layoutData(): array
    {
        $user = $this->user();
        $current = $this->membership();
        $permissions = $current?->role?->permissions->pluck('permission')->all() ?? [];

        return [
            'user' => [
                'username' => $user?->username ?? '',
                'full_name' => strtoupper($user?->name ?? ''),
                'role_name' => $current?->role?->name ?? '',
                'branch_name' => $current?->company?->code ?? '',
            ],
            'currentCompany' => [
                'id' => $current?->company_id,
                'short' => $current?->company?->code ?? '',
                'name' => $current?->company?->name ?? '',
            ],
            'permissions' => $permissions,
            'menus' => Menu::getForUser($permissions, $current?->company_id),
            'notifications' => $user?->notificationSummary() ?? ['unread' => 0, 'items' => []],
            'companies' => $this->memberships()->map(fn (UserDetail $d) => [
                'id' => $d->company_id,
                'short' => $d->company->code,
                'name' => $d->company->name,
                'role' => $d->role->name,
            ])->values()->all(),
        ];
    }

    private function resolve(): void
    {
        if ($this->resolved) {
            return;
        }
        $this->resolved = true;
        $this->memberships = new Collection();

        $this->user = auth()->user() ?? $this->devUser();
        if (! $this->user || ! $this->user->is_active) {
            $this->user = null;

            return;
        }

        // Cached (AccessCache): 4 queries less per page; renewed on any membership / role change
        $userId = $this->user->id;
        // Stored as plain arrays (Laravel doesn't unserialize objects from the cache) and rebuilt here.
        $rows = AccessCache::remember("memberships:{$userId}", fn () => UserDetail::where('user_id', $userId)
            ->whereHas('company')
            ->whereHas('role', fn ($q) => $q->where('deleted', false))
            ->with(['company', 'role.permissions'])
            ->orderBy('id')
            ->get()
            ->map(fn (UserDetail $d) => [
                'detail' => $d->getAttributes(),
                'company' => $d->company->getAttributes(),
                'role' => $d->role->getAttributes(),
                'permissions' => $d->role->permissions->map->getAttributes()->all(),
            ])
            ->all());
        $this->memberships = new Collection(array_map(fn (array $r) => self::rebuildMembership($r), $rows));

        $wanted = (int) session('company_id');
        $this->membership = $this->memberships->firstWhere('company_id', $wanted)
            ?? $this->memberships->first();

        if ($this->membership && $this->membership->company_id !== $wanted) {
            session()->put('company_id', $this->membership->company_id);
        }
    }

    /** A membership model with company, role and permissions from its cached arrays. */
    private static function rebuildMembership(array $r): UserDetail
    {
        $role = (new Role())->newFromBuilder($r['role']);
        $role->setRelation('permissions', new Collection(array_map(
            fn (array $p) => (new RolePermission())->newFromBuilder($p), $r['permissions'])));
        $detail = (new UserDetail())->newFromBuilder($r['detail']);
        $detail->setRelation('company', (new Company())->newFromBuilder($r['company']));
        $detail->setRelation('role', $role);

        return $detail;
    }

    /** Local development only: act as DEV_LOGIN_USERNAME until login exists. */
    private function devUser(): ?User
    {
        $username = config('arista.dev_login_username');
        if (! $username || ! app()->environment('local')) {
            return null;
        }

        return User::where('username', $username)->first();
    }
}
