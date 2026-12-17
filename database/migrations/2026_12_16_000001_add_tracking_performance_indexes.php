<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Indexes for the tracking list at scale (measured on 300k trackings / 1.5M history rows):
 * - list sorted by newest:          ~48 ms -> ~0.1 ms
 * - search incl. trc_number:       ~266 ms -> ~70 ms
 * - pending / WIP status filters:  ~960 ms -> ~100 ms (with the rewritten scopes in Tracking)
 */
return new class extends Migration
{
    public function up(): void
    {
        // Newest-first list per company, without sorting the whole table
        DB::statement('CREATE INDEX IF NOT EXISTS trackings_company_created_index
            ON trackings (company_id, created_at DESC, id DESC) WHERE deleted_at IS NULL');

        // Latest pending/unpending event per tracking
        DB::statement("CREATE INDEX IF NOT EXISTS tracking_details_pending_events_index
            ON tracking_details (tracking_id, created_at DESC, id DESC)
            WHERE action IN ('pending', 'unpending') AND deleted_at IS NULL");

        // The search box ORs four columns; PostgreSQL only uses the trigram
        // indexes when every one of them has one, so add the missing trc_number
        if (DB::selectOne("SELECT 1 AS ok FROM pg_extension WHERE extname = 'pg_trgm'")) {
            DB::statement('CREATE INDEX IF NOT EXISTS trackings_trc_number_trgm
                ON trackings USING gin (trc_number gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS trackings_trc_number_trgm');
        DB::statement('DROP INDEX IF EXISTS tracking_details_pending_events_index');
        DB::statement('DROP INDEX IF EXISTS trackings_company_created_index');
    }
};
