<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Approval steps.
 *
 * trackset_details.step_type
 *   task      normal step: the allowed role does the work and moves on (default)
 *   approval  the allowed role approves (moves on) or rejects (goes back)
 *   system    reached only by an integration (e.g. data from ADMS Bengkel), no button
 *   final     closing step; reached automatically right after the step before it
 *
 * trackset_details.reject_to_detail_id (approval steps only)
 *   The step whose work must be redone after a rejection, e.g. Validasi Data -> Verifikasi.
 *   It stores the step's id (not its sequence) and must be an earlier step of the same
 *   track set, and not the first one.
 *
 * trackset_details.requires_attachment
 *   Completing this step needs an uploaded file.
 *
 * tracking_details.action gets 'approve' and 'reject'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trackset_details', function (Blueprint $table) {
            $table->string('step_type', 20)->default('task')->after('action');
            $table->foreignId('reject_to_detail_id')->nullable()->after('step_type')->constrained('trackset_details');
            $table->boolean('requires_attachment')->default(false)->after('reject_to_detail_id');
        });

        DB::statement("ALTER TABLE trackset_details ADD CONSTRAINT trackset_details_step_type_check
            CHECK (step_type IN ('task', 'approval', 'system', 'final'))");
        // An approval step must say where a rejection goes; other steps must not
        DB::statement("ALTER TABLE trackset_details ADD CONSTRAINT trackset_details_reject_to_check
            CHECK ((step_type = 'approval') = (reject_to_detail_id IS NOT NULL))");

        // Rules a CHECK can't express (they look at other rows)
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION trackset_details_reject_rules() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
    target record;
BEGIN
    IF NEW.reject_to_detail_id IS NOT NULL AND NEW.deleted_at IS NULL THEN
        SELECT * INTO target FROM trackset_details WHERE id = NEW.reject_to_detail_id;

        IF target.trackset_id <> NEW.trackset_id THEN
            RAISE EXCEPTION 'Reject target must be a step of the same track set.';
        END IF;
        IF target.deleted_at IS NOT NULL THEN
            RAISE EXCEPTION 'Reject target "%" is deleted.', target.action;
        END IF;
        IF target.sequence >= NEW.sequence THEN
            RAISE EXCEPTION 'Reject target "%" must come before "%".', target.action, NEW.action;
        END IF;
        IF NOT EXISTS (SELECT 1 FROM trackset_details d WHERE d.trackset_id = NEW.trackset_id
                AND d.deleted_at IS NULL AND d.sequence < target.sequence) THEN
            RAISE EXCEPTION 'Reject target can''t be the first step.';
        END IF;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        -- A step that approval steps point to can't be deleted or moved after them
        IF NEW.deleted_at IS NOT NULL AND OLD.deleted_at IS NULL AND EXISTS (
                SELECT 1 FROM trackset_details a WHERE a.reject_to_detail_id = NEW.id AND a.deleted_at IS NULL) THEN
            RAISE EXCEPTION 'Step "%" is the reject target of an approval step. Change that step first.', NEW.action;
        END IF;
        IF NEW.sequence <> OLD.sequence AND EXISTS (
                SELECT 1 FROM trackset_details a WHERE a.reject_to_detail_id = NEW.id
                AND a.deleted_at IS NULL AND a.sequence <= NEW.sequence) THEN
            RAISE EXCEPTION 'Step "%" would come after the approval step that rejects to it.', NEW.action;
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER trackset_details_reject_rules
    BEFORE INSERT OR UPDATE ON trackset_details
    FOR EACH ROW EXECUTE FUNCTION trackset_details_reject_rules();
SQL);

        DB::statement('ALTER TABLE tracking_details DROP CONSTRAINT tracking_details_action_check');
        DB::statement("ALTER TABLE tracking_details ADD CONSTRAINT tracking_details_action_check
            CHECK (action IN ('advance', 'reverse', 'skip', 'pending', 'unpending', 'approve', 'reject'))");

        // "Latest reject" lookups (revision badge), like the pending index
        DB::statement("CREATE INDEX tracking_details_reject_idx ON tracking_details (tracking_id, created_at DESC, id DESC)
            WHERE action = 'reject' AND deleted_at IS NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS tracking_details_reject_idx');
        DB::statement("DELETE FROM tracking_details WHERE action IN ('approve', 'reject')");
        DB::statement('ALTER TABLE tracking_details DROP CONSTRAINT tracking_details_action_check');
        DB::statement("ALTER TABLE tracking_details ADD CONSTRAINT tracking_details_action_check
            CHECK (action IN ('advance', 'reverse', 'skip', 'pending', 'unpending'))");

        DB::unprepared('DROP TRIGGER IF EXISTS trackset_details_reject_rules ON trackset_details;
            DROP FUNCTION IF EXISTS trackset_details_reject_rules();');
        DB::statement('ALTER TABLE trackset_details DROP CONSTRAINT IF EXISTS trackset_details_reject_to_check');
        DB::statement('ALTER TABLE trackset_details DROP CONSTRAINT IF EXISTS trackset_details_step_type_check');
        Schema::table('trackset_details', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reject_to_detail_id');
            $table->dropColumn(['step_type', 'requires_attachment']);
        });
    }
};
