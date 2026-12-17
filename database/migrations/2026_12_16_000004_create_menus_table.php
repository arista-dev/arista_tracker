<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sidebar menu. Two levels: a top-level item is either a link or a dropdown
 * parent (route_name null) whose children are links.
 *
 * permissions: jsonb array of role_permission keys, e.g. ["config.user"].
 *              The item shows when the user has ANY of them; null = every
 *              logged-in user. Leave it null on dropdown parents: a parent
 *              shows when at least one child is visible.
 * company_id:  null = every company.
 * deleted:     true hides the item (row is kept).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('menus');
            $table->string('title', 100);
            $table->string('icon', 50)->nullable();              // Tabler icon, e.g. ti-route
            $table->string('route_name', 150)->nullable();       // null = dropdown parent
            $table->string('active_routes', 255)->nullable();    // comma-separated routeIs() patterns
            $table->jsonb('permissions')->nullable();
            $table->foreignId('company_id')->nullable()->constrained('companies');
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('deleted')->default(false);
            $table->timestamps();

            $table->index(['parent_id', 'sort_order']);
        });

        // One title per level (case-insensitive) among non-deleted rows
        DB::statement('CREATE UNIQUE INDEX menus_parent_title_unique ON menus (COALESCE(parent_id, 0), lower(title)) WHERE deleted = false');
        DB::statement("ALTER TABLE menus ADD CONSTRAINT menus_permissions_is_array CHECK (permissions IS NULL OR jsonb_typeof(permissions) = 'array')");
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
