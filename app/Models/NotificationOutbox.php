<?php

namespace App\Models;

use App\Notifications\TrackingActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * One row per tracking history row (filled by a trigger on tracking_details).
 * processPending() turns unprocessed rows into in-app notifications.
 */
class NotificationOutbox extends Model
{
    protected $table = 'notification_outbox';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function tracking(): BelongsTo
    {
        return $this->belongsTo(Tracking::class)->withTrashed();
    }

    public function detail(): BelongsTo
    {
        return $this->belongsTo(TrackingDetail::class, 'tracking_detail_id');
    }

    /**
     * Process unprocessed rows, oldest first. Each row in its own transaction, locked with
     * SKIP LOCKED, so two runs never handle the same row and one failure doesn't block the rest.
     * A row that keeps failing is given up after 5 runs (attempts, last_error show why).
     * Returns the number of rows handled.
     */
    public static function processPending(?int $trackingId = null, int $limit = 100): int
    {
        $done = 0;
        $tried = []; // one attempt per row per run; a failed row is retried on a later run

        for ($i = 0; $i < $limit; $i++) {
            $handled = DB::transaction(function () use ($trackingId, &$tried) {
                $row = static::whereNull('processed_at')
                    ->when($trackingId, fn ($q) => $q->where('tracking_id', $trackingId))
                    ->when($tried, fn ($q) => $q->whereNotIn('id', $tried))
                    ->where('attempts', '<', 5)
                    ->orderBy('id')
                    ->lock('for update skip locked')
                    ->first();

                if (! $row) {
                    return false;
                }
                $tried[] = $row->id;

                try {
                    // Nested transaction = savepoint: a failed send rolls back only itself,
                    // so the failure can still be recorded on the row below
                    DB::transaction(fn () => $row->send());
                    $row->forceFill(['processed_at' => now(), 'last_error' => null])->save();
                } catch (\Throwable $e) {
                    $row->forceFill([
                        'attempts' => $row->attempts + 1,
                        'last_error' => mb_substr($e->getMessage(), 0, 2000),
                    ])->save();
                    Log::warning('Notification outbox row failed', ['outbox_id' => $row->id, 'error' => $e->getMessage()]);
                }

                return true;
            });

            if (! $handled) {
                break;
            }
            $done++;
        }

        return $done;
    }

    /** Never let a notification problem break the user's action. */
    public static function processSafely(int $trackingId): void
    {
        try {
            static::processPending($trackingId, 20);
        } catch (\Throwable $e) {
            Log::warning('Notification processing failed', ['tracking_id' => $trackingId, 'error' => $e->getMessage()]);
        }
    }

    /** Mark everything as handled without notifying (e.g. after seeding demo history). */
    public static function markAllProcessed(): int
    {
        return static::whereNull('processed_at')->update(['processed_at' => now()]);
    }

    /** Deterministic UUID-shaped id from (outbox row, user). */
    private static function stableId(int $outboxId, int $userId): string
    {
        $h = md5("tracking-notification:{$outboxId}:{$userId}");

        return substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-' . substr($h, 12, 4) . '-'
            . substr($h, 16, 4) . '-' . substr($h, 20, 12);
    }

    /** Notify every recipient of this history row. */
    private function send(): void
    {
        $tracking = $this->tracking;
        $detail = $this->detail()->with(['step', 'creator'])->first();
        if (! $tracking || $tracking->trashed() || ! $detail) {
            return; // deleted in the meantime: nothing to tell
        }

        $plan = $tracking->notificationPlan($detail);

        foreach ($plan['recipients'] as $user) {
            // Same outbox row + user -> same id, so a retry never notifies twice
            $id = self::stableId($this->id, $user->id);
            if (DB::table('notifications')->where('id', $id)->exists()) {
                continue;
            }

            $notification = new TrackingActivity($tracking, $detail, $plan, $user->notify_company_id);
            $notification->id = $id;
            $user->notify($notification);
        }
    }
}
