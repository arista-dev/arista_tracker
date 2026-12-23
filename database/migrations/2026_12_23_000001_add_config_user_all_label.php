<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Label of the permission config.user.all (Master User: assign any company, internal users only).
 * Not granted to any role here: tick it in Role Management for the role(s) that should have it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            "INSERT INTO standar_values (purpose, key, value, deleted)
             VALUES ('role_label', 'config.user.all', 'Config – users, all companies', false)
             ON CONFLICT (purpose, key) WHERE deleted = false DO NOTHING"
        );
    }

    public function down(): void
    {
        DB::table('role_permission')->where('permission', 'config.user.all')->delete();
        DB::table('standar_values')->where('purpose', 'role_label')->where('key', 'config.user.all')->delete();
        \App\Support\AccessCache::flush();   // cached permissions still contain it
    }
};
