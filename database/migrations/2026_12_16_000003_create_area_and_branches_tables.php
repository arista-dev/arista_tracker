<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master data per company: area and branches.
 * Also links trackings to branches: trackings.ars_branch_id -> branches.id (FK).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies');
            $table->string('code', 20);
            $table->string('area_name');
            $table->string('short_name', 50)->nullable();
            $table->boolean('deleted')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index('company_id');
        });
        // Area code is unique per company among non-deleted rows
        DB::statement('CREATE UNIQUE INDEX area_company_code_unique ON area (company_id, lower(code)) WHERE deleted = false');

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies');
            $table->string('short_name', 50);
            $table->string('branch_name');
            $table->text('address')->nullable();
            $table->boolean('is_ho')->default(false);
            $table->string('branch_type', 20)->default('internal'); // internal | external

            $table->index('company_id');
        });
        DB::statement("ALTER TABLE branches ADD CONSTRAINT branches_branch_type_check CHECK (branch_type IN ('internal', 'external'))");
        DB::statement('CREATE UNIQUE INDEX branches_company_short_name_unique ON branches (company_id, lower(short_name))');

        // trackings.ars_branch_id now points at branches (older rows pointing nowhere are cleared)
        DB::statement('UPDATE trackings SET ars_branch_id = NULL WHERE ars_branch_id IS NOT NULL AND ars_branch_id NOT IN (SELECT id FROM branches)');
        Schema::table('trackings', function (Blueprint $table) {
            $table->foreign('ars_branch_id')->references('id')->on('branches');
        });
    }

    public function down(): void
    {
        Schema::table('trackings', function (Blueprint $table) {
            $table->dropForeign(['ars_branch_id']);
        });

        Schema::dropIfExists('branches');
        Schema::dropIfExists('area');
    }
};
