<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * In-app notifications.
 *
 * notifications        Laravel's standard table (database channel), read by the bell in the header.
 * notification_outbox  One row per tracking history row, written by a trigger on tracking_details,
 *                      so every status change is captured, including ones made by integrations
 *                      calling save_tracking() directly. Laravel turns unprocessed rows into
 *                      notifications (App\Models\NotificationOutbox::processPending).
 *
 * Existing history is not backfilled: only changes after this migration notify.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        // Bell: newest first per user
        DB::statement('CREATE INDEX notifications_notifiable_latest_idx ON notifications (notifiable_type, notifiable_id, created_at DESC)');

        Schema::create('notification_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracking_id')->constrained('trackings');
            $table->foreignId('tracking_detail_id')->unique()->constrained('tracking_details');
            $table->string('action', 20);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->smallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
        });
        DB::statement('CREATE INDEX notification_outbox_pending_idx ON notification_outbox (tracking_id, id) WHERE processed_at IS NULL');

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION tracking_details_to_outbox() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    INSERT INTO notification_outbox (tracking_id, tracking_detail_id, action, created_at)
    VALUES (NEW.tracking_id, NEW.id, NEW.action, NOW());
    RETURN NEW;
END;
$$;

CREATE TRIGGER tracking_details_to_outbox
    AFTER INSERT ON tracking_details
    FOR EACH ROW EXECUTE FUNCTION tracking_details_to_outbox();
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS tracking_details_to_outbox ON tracking_details;
            DROP FUNCTION IF EXISTS tracking_details_to_outbox();');
        Schema::dropIfExists('notification_outbox');
        Schema::dropIfExists('notifications');
    }
};
