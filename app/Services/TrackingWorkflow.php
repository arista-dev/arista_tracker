<?php

namespace App\Services;

use App\Models\Tracking;
use App\Models\Trackset;
use Illuminate\Http\UploadedFile;

/**
 * @deprecated Use App\Models\Tracking (createTracking, updateTracking, applyAction), which call
 *             the database functions save_tracking() / update_tracking().
 *             Nothing uses this class any more; it is safe to delete app/Services.
 */
class TrackingWorkflow
{
    public function create(Trackset $trackset, int $userId, array $data): Tracking
    {
        return Tracking::createTracking($trackset, $userId, $data);
    }

    public function update(Tracking $tracking, int $userId, array $data): Tracking
    {
        return $tracking->updateTracking($userId, $data);
    }

    public function apply(
        Tracking $tracking,
        string $action,
        int $userId,
        ?string $notes = null,
        ?int $targetStepId = null,
        ?UploadedFile $file = null
    ): Tracking {
        return $tracking->applyAction($action, $userId, $notes, $targetStepId, $file);
    }
}
