<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * users_detail.branch_id: the branch a user works at in that company.
 * Separate migration because branches is created after users_detail (2026_12_16_000003).
 * Nullable: existing rows are filled with the company's head office (is_ho) when there is one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users_detail', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('company_id')->constrained('branches');
            $table->index('branch_id');
        });

        DB::statement('UPDATE users_detail ud SET branch_id = b.id
            FROM branches b
            WHERE ud.branch_id IS NULL AND b.company_id = ud.company_id AND b.is_ho = true');
    }

    public function down(): void
    {
        Schema::table('users_detail', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }
};
