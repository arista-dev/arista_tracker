<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master data per company: area and branches.
 * Also links trackings to branches: ars_branch_id -> branch_id (FK branches.id).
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

        // trackings.ars_branch_id -> branch_id, now pointing at branches
        if (Schema::hasColumn('trackings', 'ars_branch_id')) {
            Schema::table('trackings', function (Blueprint $table) {
                $table->renameColumn('ars_branch_id', 'branch_id');
            });
            DB::statement('ALTER INDEX IF EXISTS trackings_company_id_ars_branch_id_index RENAME TO trackings_company_id_branch_id_index');
        }

        // Old values that don't match a branch would break the foreign key
        DB::statement('UPDATE trackings SET branch_id = NULL WHERE branch_id IS NOT NULL AND branch_id NOT IN (SELECT id FROM branches)');

        Schema::table('trackings', function (Blueprint $table) {
            $table->foreign('branch_id')->references('id')->on('branches');
        });
    }

    public function down(): void
    {
        Schema::table('trackings', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
        });

        if (Schema::hasColumn('trackings', 'branch_id')) {
            Schema::table('trackings', function (Blueprint $table) {
                $table->renameColumn('branch_id', 'ars_branch_id');
            });
            DB::statement('ALTER INDEX IF EXISTS trackings_company_id_branch_id_index RENAME TO trackings_company_id_ars_branch_id_index');
        }

        Schema::dropIfExists('branches');
        Schema::dropIfExists('area');
    }
};
