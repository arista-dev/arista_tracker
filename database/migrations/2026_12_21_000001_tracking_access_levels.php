<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tracking visibility by role level + branch, and reject back to the first step.
 *
 * roles.tracking_access    own     trackings assigned to / created by me
 *                          branch  every tracking at my branch (users_detail.branch_id)
 *                          company every tracking whose ars_branch belongs to my company
 *   Replaces the "tracking.all_access" permission key (roles with it become "company").
 *   External users: own = their trackings, branch/company = all trackings of their company.
 *   The rule itself is in database/sql/tracking_access.sql (tracking_scope, tracking_can_access).
 *
 * trackings.branch_id is (again) trackings.ars_branch_id, for databases that ran the old rename.
 *
 * Approval steps may now reject back to the FIRST step (e.g. "Validasi Dokumen" -> supplier
 * uploads again). The tracking then stays on that step until it is resubmitted.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('trackings', 'branch_id') && ! Schema::hasColumn('trackings', 'ars_branch_id')) {
            Schema::table('trackings', function (Blueprint $table) {
                $table->renameColumn('branch_id', 'ars_branch_id');
            });
        }
        // Lists filtered by branch, newest first
        DB::statement('CREATE INDEX IF NOT EXISTS trackings_branch_latest_idx ON trackings (ars_branch_id, created_at DESC, id DESC) WHERE deleted_at IS NULL');

        Schema::table('roles', function (Blueprint $table) {
            $table->string('tracking_access', 10)->default('own')->after('name');
        });
        DB::statement("ALTER TABLE roles ADD CONSTRAINT roles_tracking_access_check CHECK (tracking_access IN ('own', 'branch', 'company'))");
        DB::statement("UPDATE roles SET tracking_access = 'company'
            WHERE id IN (SELECT role_id FROM role_permission WHERE permission = 'tracking.all_access')");
        DB::statement("DELETE FROM role_permission WHERE permission = 'tracking.all_access'");

        // Same rules as before, minus "can't be the first step"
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
    END IF;

    IF TG_OP = 'UPDATE' THEN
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
SQL);
    }

    public function down(): void
    {
        DB::statement("INSERT INTO role_permission (role_id, permission)
            SELECT id, 'tracking.all_access' FROM roles WHERE tracking_access = 'company'
            ON CONFLICT DO NOTHING");
        DB::statement('ALTER TABLE roles DROP CONSTRAINT IF EXISTS roles_tracking_access_check');
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('tracking_access');
        });
        DB::statement('DROP INDEX IF EXISTS trackings_branch_latest_idx');
        // The first-step rule of the trigger and the column name are left as they are.
    }
};
