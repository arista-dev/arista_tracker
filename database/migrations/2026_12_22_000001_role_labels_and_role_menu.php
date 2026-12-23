<?php

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Role Management reads permission labels from standar_values (purpose role_label).
 * Adds the labels that are missing (existing rows are kept as they are) and keeps the
 * Role Management menu highlighted on its add / edit pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Role::DEFAULT_PERMISSIONS as $key => $label) {
            DB::statement(
                "INSERT INTO standar_values (purpose, key, value, deleted) VALUES ('role_label', ?, ?, false)
                 ON CONFLICT (purpose, key) WHERE deleted = false DO NOTHING",
                [$key, $label]
            );
        }

        DB::table('menus')->where('route_name', 'configuration.role')->update(['active_routes' => 'configuration.role*']);
        Menu::clearCache();
    }

    public function down(): void
    {
        DB::table('menus')->where('route_name', 'configuration.role')->update(['active_routes' => null]);
        Menu::clearCache();
        // The labels stay: they may have been edited by hand.
    }
};
