<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('trackings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();                 // used in URLs, never the numeric id
            $table->foreignId('company_id')->constrained('companies');
            $table->unsignedBigInteger('ars_branch_id')->nullable();
            $table->foreignId('trackset_id')->constrained('tracksets');
            $table->foreignId('current_detail_id')->constrained('trackset_details');
            $table->string('trc_number', 50);
            $table->string('vin', 50)->nullable();
            $table->string('plate_number', 20)->nullable();
            $table->string('engine_number', 50)->nullable();
            $table->string('reference_no', 50)->nullable();
            $table->string('brand', 50)->nullable();
            $table->string('unit_type', 100)->nullable();
            $table->string('unit_color', 50)->nullable();
            $table->string('customer_name')->nullable();
            $table->text('customer_address')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('est_finish_date')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'ars_branch_id']);
            $table->index('assigned_to');
            $table->index('vin');
            $table->index('trackset_id');
        });

        // trc_number is unique per company among non-deleted trackings
        DB::statement('CREATE UNIQUE INDEX trackings_company_trc_number_unique ON trackings (company_id, trc_number) WHERE deleted_at IS NULL');
        // Dashboard counts per status
        DB::statement('CREATE INDEX trackings_company_current_detail_index ON trackings (company_id, current_detail_id) WHERE deleted_at IS NULL');

        // History of a tracking: one row per action, never edited
        Schema::create('tracking_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracking_id')->constrained('trackings')->cascadeOnDelete();
            $table->foreignId('trackset_detail_id')->constrained('trackset_details');
            $table->string('action', 20);                   // advance | reverse | skip | pending | unpending
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();

            $table->index(['tracking_id', 'created_at']);
        });

        DB::statement("ALTER TABLE tracking_details ADD CONSTRAINT tracking_details_action_check CHECK (action IN ('advance', 'reverse', 'skip', 'pending', 'unpending'))");

        Schema::create('tracking_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracking_detail_id')->constrained('tracking_details')->cascadeOnDelete();
            $table->string('disk', 50)->default('local');
            $table->string('path', 500);
            $table->string('original_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index('tracking_detail_id');
        });

        // Fast "contains" search on VIN / plate / customer (needs the pg_trgm extension)
        if ($this->trigramAvailable()) {
            DB::statement('CREATE INDEX trackings_vin_trgm ON trackings USING gin (vin gin_trgm_ops)');
            DB::statement('CREATE INDEX trackings_plate_trgm ON trackings USING gin (plate_number gin_trgm_ops)');
            DB::statement('CREATE INDEX trackings_customer_trgm ON trackings USING gin (customer_name gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_attachments');
        Schema::dropIfExists('tracking_details');
        Schema::dropIfExists('trackings');
    }

    /**
     * Use pg_trgm if it is installed or can be installed. Creating an extension
     * needs extra rights, so a missing extension only skips the search indexes.
     */
    private function trigramAvailable(): bool
    {
        if (DB::selectOne("SELECT 1 AS ok FROM pg_extension WHERE extname = 'pg_trgm'")) {
            return true;
        }

        // Migrations run inside a transaction on PostgreSQL, so guard the attempt
        // with a savepoint: a failed CREATE EXTENSION must not abort the migration.
        $inTransaction = DB::transactionLevel() > 0;

        try {
            if ($inTransaction) {
                DB::statement('SAVEPOINT trgm');
            }
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            if ($inTransaction) {
                DB::statement('RELEASE SAVEPOINT trgm');
            }

            return true;
        } catch (\Throwable $e) {
            if ($inTransaction) {
                DB::statement('ROLLBACK TO SAVEPOINT trgm');
            }

            return false;
        }
    }
};
