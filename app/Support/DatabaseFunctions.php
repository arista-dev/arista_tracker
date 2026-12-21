<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The PostgreSQL functions the app depends on, kept as files in database/sql.
 * Order matters: tracking_access and company_partner before save_tracking (it calls them).
 * company_partner.sql needs the company_details table (migration 2026_12_21_000003).
 */
class DatabaseFunctions
{
    public const FILES = [
        'generate_trc_number.sql',
        'tracking_access.sql',
        'company_partner.sql',
        'update_tracking.sql',
        'save_tracking.sql',
    ];

    public static function install(string $file): void
    {
        DB::unprepared(file_get_contents(database_path('sql/' . $file)));
    }

    public static function installAll(): void
    {
        foreach (self::FILES as $file) {
            self::install($file);
        }
    }
}
