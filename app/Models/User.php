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

    /* ---------------- In-app notifications (bell) ---------------- */

    /** For the header: unread count and the latest few. */
    public function notificationSummary(int $limit = 8): array
    {
        return [
            'unread' => $this->unreadNotifications()->count(),
            'items' => $this->notifications()->limit($limit)->get()
                ->map(fn ($n) => self::presentNotification($n))->all(),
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
}
