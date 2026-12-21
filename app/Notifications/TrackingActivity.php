<?php

namespace App\Notifications;

use App\Models\Tracking;
use App\Models\TrackingDetail;
use Illuminate\Notifications\Notification;

/**
 * In-app notification about a tracking change (database channel only).
 * Sent synchronously: the database channel is a single insert.
 */
class TrackingActivity extends Notification
{
    /**
     * @param  array{kind: string, title: string, body: string, icon: string, color: string}  $plan
     */
    public function __construct(
        private Tracking $tracking,
        private TrackingDetail $detail,
        private array $plan,
        private ?int $companyId = null,   // where the recipient can open it (branch's or track set's company)
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->plan['kind'],
            'title' => $this->plan['title'],
            'body' => $this->plan['body'],
            'icon' => $this->plan['icon'],
            'color' => $this->plan['color'],
            'tracking_uuid' => $this->tracking->uuid,
            'company_id' => $this->companyId ?? $this->tracking->company_id,
            'trc_number' => $this->tracking->trc_number,
            'plate_number' => $this->tracking->plate_number,
            'actor' => $this->detail->creator?->name,
            'tracking_detail_id' => $this->detail->id,
        ];
    }
}
