<?php

namespace App\Support;

use App\Models\Tracking;
use App\Models\TrackingDetail;
use App\Models\TracksetDetail;
use Illuminate\Support\Collection;

/**
 * Display helpers for trackings: step colours, milestones and masking.
 */
class TrackingPresenter
{
    /** Tabler colour per step, by position. The last step is always green. */
    private const PALETTE = ['secondary', 'blue', 'azure', 'cyan', 'orange', 'purple', 'pink', 'teal', 'indigo', 'lime'];

    public static function stepColor(TracksetDetail $step, ?int $lastSequence = null): string
    {
        if ($lastSequence !== null && $step->sequence >= $lastSequence) {
            return 'green';
        }

        return self::PALETTE[($step->sequence - 1) % count(self::PALETTE)];
    }

    /** Colour of a tracking's current status badge. */
    public static function statusColor(Tracking $tracking): string
    {
        if ($tracking->finished_at) {
            return 'green';
        }

        return $tracking->currentDetail ? self::stepColor($tracking->currentDetail) : 'secondary';
    }

    /**
     * Every step of the track set with its state, who did it and when.
     *
     * @param  Collection<int, TracksetDetail>  $steps  ordered by sequence
     * @return array<int, array{ord:int,label:string,state:string,by:?string,at:?string,notes:?string}>
     */
    public static function milestones(Tracking $tracking, Collection $steps): array
    {
        $current = $tracking->currentDetail?->sequence ?? 0;
        $finished = $tracking->finished_at !== null;

        // Latest advance/skip/reverse event per step
        $events = $tracking->details
            ->whereIn('action', [TrackingDetail::ACTION_ADVANCE, TrackingDetail::ACTION_SKIP, TrackingDetail::ACTION_REVERSE])
            ->sortBy([['created_at', 'asc'], ['id', 'asc']])
            ->keyBy('trackset_detail_id');

        return $steps->map(function (TracksetDetail $step) use ($current, $finished, $events) {
            $state = $step->sequence < $current || ($finished && $step->sequence === $current)
                ? 'done'
                : ($step->sequence === $current ? 'current' : 'waiting');

            $event = $state === 'waiting' ? null : $events->get($step->id);

            return [
                'ord' => $step->sequence,
                'label' => $step->action,
                'state' => $state,
                'by' => $event?->creator?->username,
                'at' => $event?->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                'notes' => $event?->notes,
            ];
        })->values()->all();
    }

    /** 081234567890 -> 0812****7890 */
    public static function maskPhone(?string $phone): string
    {
        $phone = (string) $phone;
        if ($phone === '' || str_contains($phone, '*')) {
            return $phone ?: '-';
        }
        $len = strlen($phone);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($phone, 0, 4) . str_repeat('*', max(4, $len - 8)) . substr($phone, -4);
    }

    /** Timestamp shown in Jakarta time. */
    public static function time($value, string $format = 'Y-m-d H:i'): string
    {
        return $value ? $value->copy()->timezone('Asia/Jakarta')->format($format) : '-';
    }
}
