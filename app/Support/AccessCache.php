<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cache for data that every page needs but rarely changes: a user's memberships (company, role,
 * permissions), their tracking_scope per company, the company/branch picker and the
 * brand/type/colour tree. With a remote database each query is a full network round trip,
 * so this saves several per page.
 *
 * All keys carry a version. flush() starts a new version, so every entry is renewed at once.
 * It runs automatically after any change made through the app (models using
 * Concerns\FlushesAccessCache). Changes made directly in SQL show after at most TTL seconds,
 * or right away after `php artisan access:flush`.
 */
class AccessCache
{
    public const TTL = 600;   // seconds

    private static ?string $version = null;

    public static function remember(string $key, Closure $callback): mixed
    {
        return Cache::remember('access:' . static::version() . ':' . $key, static::TTL, $callback);
    }

    public static function flush(): void
    {
        static::$version = (string) hrtime(true);
        Cache::forever('access:version', static::$version);   // old entries expire by TTL
    }

    /** Flush once the current transaction commits (right away outside a transaction). */
    public static function flushAfterCommit(): void
    {
        DB::afterCommit(fn () => static::flush());
    }

    private static function version(): string
    {
        return static::$version ??= (string) Cache::get('access:version', '1');
    }
}
