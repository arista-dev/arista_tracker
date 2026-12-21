<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class Menu extends Model
{
    use HasDeletedFlag;

    private const CACHE_KEY = 'menus.all';

    protected $fillable = [
        'parent_id', 'title', 'icon', 'route_name', 'active_routes',
        'permissions', 'company_id', 'sort_order', 'deleted',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Any change to a menu row refreshes the cached menu for everyone
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Sidebar for the current user, already filtered:
     * [['title', 'icon', 'url', 'active', 'children' => [...same, no children]]]
     *
     * An item is dropped when the user lacks its permission, it belongs to
     * another company, or its route no longer exists. A dropdown parent is
     * dropped when none of its children are left.
     */
    public static function getForUser(array $permissions, ?int $companyId): array
    {
        $menu = [];

        foreach (static::cachedTree() as $item) {
            if (! static::visible($item, $permissions, $companyId)) {
                continue;
            }

            if ($item['route_name'] === null) {
                $children = [];
                foreach ($item['children'] as $child) {
                    if (static::visible($child, $permissions, $companyId) && Route::has($child['route_name'] ?? '')) {
                        $children[] = static::present($child);
                    }
                }
                if (! $children) {
                    continue;
                }
                $entry = static::present($item);
                $entry['children'] = $children;
                $entry['active'] = $entry['active'] || in_array(true, array_column($children, 'active'), true);
                $menu[] = $entry;
            } elseif (Route::has($item['route_name'])) {
                $menu[] = static::present($item);
            }
        }

        return $menu;
    }

    /** Route name of the first menu item the user may open (sidebar order), or null. */
    public static function firstRouteForUser(array $permissions, ?int $companyId): ?string
    {
        foreach (static::cachedTree() as $item) {
            if (! static::visible($item, $permissions, $companyId)) {
                continue;
            }
            $candidates = $item['route_name'] === null ? $item['children'] : [$item];
            foreach ($candidates as $c) {
                if (static::visible($c, $permissions, $companyId) && Route::has($c['route_name'] ?? '')) {
                    return $c['route_name'];
                }
            }
        }

        return null;
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** All active rows as plain arrays (cache-friendly), top level with children. */
    private static function cachedTree(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $rows = static::active()->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (Menu $m) => [
                    'id' => $m->id,
                    'parent_id' => $m->parent_id,
                    'title' => $m->title,
                    'icon' => $m->icon,
                    'route_name' => $m->route_name,
                    'active_routes' => $m->active_routes,
                    'permissions' => $m->permissions ?? [],
                    'company_id' => $m->company_id,
                ]);

            $children = $rows->whereNotNull('parent_id')->groupBy('parent_id');

            return $rows->whereNull('parent_id')
                ->map(fn ($m) => $m + ['children' => ($children[$m['id']] ?? collect())->values()->all()])
                ->values()
                ->all();
        });
    }

    private static function visible(array $item, array $permissions, ?int $companyId): bool
    {
        if ($item['company_id'] !== null && $item['company_id'] !== $companyId) {
            return false;
        }

        return $item['permissions'] === [] || array_intersect($item['permissions'], $permissions) !== [];
    }

    private static function present(array $item): array
    {
        $patterns = array_filter(array_map('trim', explode(',', (string) $item['active_routes'])));
        if (! $patterns && $item['route_name']) {
            $patterns = [$item['route_name']];
        }

        return [
            'id' => $item['id'],
            'title' => $item['title'],
            'icon' => $item['icon'],
            'url' => $item['route_name'] ? route($item['route_name']) : '#navbar-menu-' . $item['id'],
            'active' => $patterns && request()->routeIs(...$patterns),
            'children' => [],
        ];
    }
}
