<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Configuration > "User Management" becomes "Master User" (add / edit / activate users). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')->where('route_name', 'configuration.user')->update(['title' => 'Master User']);
        \App\Models\Menu::clearCache();
    }

    public function down(): void
    {
        DB::table('menus')->where('route_name', 'configuration.user')->update(['title' => 'User Management']);
        \App\Models\Menu::clearCache();
    }
};
