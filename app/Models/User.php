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
    /**
     * Users with a membership in any of these companies (active or not), with all memberships.
     * $companyIds null = every user, also those without any membership (config.user.all).
     */
    public static function getListByCompanies(?array $companyIds): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->when($companyIds !== null, fn ($q) => $q->whereHas('details', fn ($d) => $d->whereIn('company_id', $companyIds)))
            ->with(['details.company', 'details.role', 'details.branch'])
            ->orderBy('username')
            ->get();
    }

    public static function getListByCompany(int $companyId): \Illuminate\Database\Eloquent\Collection
    {
        return static::whereHas('details', fn ($q) => $q->where('company_id', $companyId))
            ->with(['details.company', 'details.role', 'details.branch'])
            ->orderBy('username')
            ->get();
    }

    /* ---------------- In-app notifications (bell) ---------------- */

    /** For the header: unread count and the latest few. */
    public function notificationSummary(int $limit = 8): array
    {
        // One round trip: the window count runs over all of the user's notifications before LIMIT
        $rows = $this->notifications()
            ->select('*')
            ->selectRaw('count(*) filter (where read_at is null) over () as unread_total')
            ->limit($limit)
            ->get();

        return [
            'unread' => (int) ($rows->first()->unread_total ?? 0),
            'items' => $rows->map(fn ($n) => self::presentNotification($n))->all(),
        ];
    }

    /** Full list, newest first. */
    public function getNotificationList(int $perPage = 20): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->notifications()->paginate($perPage)
            ->through(fn ($n) => self::presentNotification($n));
    }

    /** One of this user's notifications; 404 for anyone else's. */
    public function findNotificationOrFail(string $id): \Illuminate\Notifications\DatabaseNotification
    {
        return $this->notifications()->whereKey($id)->firstOrFail();
    }

    public function markAllNotificationsRead(): int
    {
        return $this->unreadNotifications()->update(['read_at' => now()]);
    }

    private static function presentNotification(\Illuminate\Notifications\DatabaseNotification $n): array
    {
        $d = $n->data;

        return [
            'id' => $n->id,
            'title' => $d['title'] ?? 'Notifikasi',
            'body' => $d['body'] ?? '',
            'icon' => $d['icon'] ?? 'bell',
            'color' => $d['color'] ?? 'blue',
            'read' => $n->read_at !== null,
            'time' => $n->created_at?->diffForHumans(),
            'url' => route('notifications.open', $n->id),
        ];
    }

    /* ---------------- Login ---------------- */

    /**
     * The user for these credentials, or null. Same work whether or not the username
     * exists (a dummy hash is checked), so response time doesn't reveal valid usernames.
     */
    public static function findByCredentials(string $username, string $password): ?self
    {
        $user = static::whereRaw('lower(username) = lower(?)', [trim($username)])->first();

        $hash = $user?->password ?: '$2y$12$qltrLAEGrrlmjFUvwaWLKuD7uo/N76c.LkT.qayobdpPJjdT0xnQm';
        if (! \Illuminate\Support\Facades\Hash::check($password, $hash) || ! $user) {
            return null;
        }

        // Keep hashes current when the hashing cost changes
        if (\Illuminate\Support\Facades\Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password)])->save();
        }

        return $user;
    }

    /** Companies the user can work in (active role), first = default after login. */
    public function firstCompanyId(): ?int
    {
        return $this->details()
            ->whereHas('company')
            ->whereHas('role', fn ($q) => $q->where('deleted', false))
            ->orderBy('id')
            ->value('company_id');
    }

    public function markLoggedIn(): void
    {
        $this->forceFill(['last_login_at' => now()])->save();
    }

    /* ---------------- Master user (Configuration > Master User) ---------------- */

    /**
     * Companies this admin may assign memberships in:
     *  1. companies where their role has config.user,
     *  2. the group descendants of those (companies.parent_id, internal only),
     *  3. the external partners linked to any of them (company_details).
     * With $allCompanies (permission config.user.all in the current company) an internal user
     * gets every company, new ones without parent or link included. External users never do.
     * Returns company ids.
     */
    public function manageableCompanyIds(bool $allCompanies = false): array
    {
        if ($allCompanies && $this->user_type === self::TYPE_INTERNAL) {
            return Company::pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $own = $this->details()
            ->whereHas('role', fn ($q) => $q->where('deleted', false)
                ->whereHas('permissions', fn ($p) => $p->where('permission', 'config.user')))
            ->pluck('company_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        if (! $own) {
            return [];
        }
        $group = array_merge($own, Company::descendantIds($own));
        $partners = CompanyDetail::partnerIdsFor($group);

        return array_values(array_unique(array_merge($group, $partners)));
    }

    /**
     * Companies (with branches) for the membership picker:
     * [{id, code, name, type, branches: [{id, name}]}]
     */
    public static function membershipOptions(array $companyIds): array
    {
        return Company::whereIn('id', $companyIds)
            ->with(['branches' => fn ($q) => $q->orderByDesc('is_ho')->orderBy('branch_name')])
            ->orderBy('code')
            ->get()
            ->map(fn (Company $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'type' => $c->company_type,
                'branches' => $c->branches->map(fn (Branch $b) => ['id' => $b->id, 'name' => $b->short_name . ' · ' . $b->branch_name])->values(),
            ])
            ->values()
            ->all();
    }

    /** Is the username / email free (also among deleted users: the columns are unique)? */
    public static function isTaken(string $column, string $value, ?int $exceptId = null): bool
    {
        return static::withTrashed()
            ->whereRaw("lower({$column}) = lower(?)", [trim($value)])
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    /**
     * Create or update a user and their memberships from the Master User form.
     * Only memberships in $manageable companies are touched: rows in other companies stay
     * as they are. A membership removed from the form is soft-deleted.
     *
     * $data: username, name, email, user_type, is_active, password (optional on edit),
     *        memberships: [{company_id, branch_id (internal only), role_id}]
     */
    public static function saveFromForm(array $data, ?self $user, array $manageable): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($data, $user, $manageable) {
            $user ??= new static();
            $user->fill([
                'username' => trim($data['username']),
                'name' => trim($data['name']),
                'email' => ($data['email'] ?? '') !== '' ? trim($data['email']) : null,
                'user_type' => $data['user_type'],
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);
            if (($data['password'] ?? '') !== '') {
                $user->password = $data['password'];   // hashed by the cast
            }
            $user->save();

            $wanted = collect($data['memberships'] ?? [])->keyBy(fn ($m) => (int) $m['company_id']);
            $current = $user->details()->whereIn('company_id', $manageable)->get()->keyBy('company_id');

            foreach ($current as $companyId => $detail) {
                if (! $wanted->has($companyId)) {
                    $detail->delete();   // soft delete
                }
            }
            foreach ($wanted as $companyId => $m) {
                $values = [
                    'role_id' => (int) $m['role_id'],
                    'branch_id' => $data['user_type'] === self::TYPE_INTERNAL ? (int) $m['branch_id'] : null,
                ];
                if ($detail = $current->get($companyId)) {
                    $detail->fill($values)->save();
                } else {
                    UserDetail::create(['user_id' => $user->id, 'company_id' => $companyId] + $values);
                }
            }

            return $user->fresh(['details.company', 'details.role', 'details.branch']);
        });
    }

    /** For the edit form: memberships in the given companies, as form rows. */
    public function membershipRows(array $companyIds): array
    {
        return $this->details()->whereIn('company_id', $companyIds)->orderBy('id')->get()
            ->map(fn (UserDetail $d) => ['company_id' => $d->company_id, 'branch_id' => $d->branch_id, 'role_id' => $d->role_id])
            ->all();
    }
}
