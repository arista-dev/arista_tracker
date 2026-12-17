<?php

namespace App\Support;

use App\Models\Menu;
use App\Models\Tracking;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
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
     * Trackings this user may see in the current company.
     * Users without "tracking.all_access" only see trackings assigned to or created by them.
     */
    public function trackings(): Builder
    {
        return Tracking::visibleFor($this);
    }

    /** Where to land after login or company switch. */
    public function homeRoute(): string
    {
        if ($this->can('dashboard.view')) {
            return 'dashboard';
        }

        return $this->can('tracking.view') ? 'tracking.index' : 'login';
    }

    /** Switch to another company the user belongs to. */
    public function switchCompany(int $companyId): bool
    {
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

        $this->memberships = $this->user->details()
            ->whereHas('company')
            ->whereHas('role', fn ($q) => $q->where('deleted', false))
            ->with(['company', 'role.permissions'])
            ->orderBy('id')
            ->get();

        $wanted = (int) session('company_id');
        $this->membership = $this->memberships->firstWhere('company_id', $wanted)
            ?? $this->memberships->first();

        if ($this->membership && $this->membership->company_id !== $wanted) {
            session()->put('company_id', $this->membership->company_id);
        }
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
