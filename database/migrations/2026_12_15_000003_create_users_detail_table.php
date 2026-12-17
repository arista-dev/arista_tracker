<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per user per company: the role the user has in that company.
     * Drives the navbar company switcher.
     */
    public function up(): void
    {
        Schema::create('users_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies');
            $table->foreignId('role_id')->constrained('roles');
            $table->timestamps();
            $table->softDeletes();

            $table->index('company_id');
        });

        // A user can only be active once per company (soft-deleted rows don't count)
        DB::statement('CREATE UNIQUE INDEX users_detail_user_company_unique ON users_detail (user_id, company_id) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('users_detail');
    }
};
