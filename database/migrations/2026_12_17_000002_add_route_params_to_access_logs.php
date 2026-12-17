<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * access_logs.route_params: the route's parameters (e.g. {"uuid": "...", "attachment": 12}),
 * so "who opened tracking X" is one indexed query instead of a search through URLs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_logs', function (Blueprint $table) {
            $table->jsonb('route_params')->nullable()->after('route_name');
        });

        DB::statement("CREATE INDEX access_logs_uuid_idx ON access_logs ((route_params->>'uuid'), created_at DESC)
            WHERE route_params->>'uuid' IS NOT NULL");
        DB::statement('CREATE INDEX access_logs_status_idx ON access_logs (status_code, created_at DESC)
            WHERE status_code IN (401, 403, 404, 419, 429)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS access_logs_status_idx');
        DB::statement('DROP INDEX IF EXISTS access_logs_uuid_idx');
        Schema::table('access_logs', function (Blueprint $table) {
            $table->dropColumn('route_params');
        });
    }
};
