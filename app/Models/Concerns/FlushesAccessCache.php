<?php

namespace App\Models\Concerns;

use App\Support\AccessCache;

/** Saving or deleting a row of this model renews the access cache (see App\Support\AccessCache). */
trait FlushesAccessCache
{
    public static function bootFlushesAccessCache(): void
    {
        static::saved(fn () => AccessCache::flushAfterCommit());
        static::deleted(fn () => AccessCache::flushAfterCommit());
        if (method_exists(static::class, 'restored')) {
            static::restored(fn () => AccessCache::flushAfterCommit());
        }
    }
}
