<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A file stored on a private disk. Serve it through a controller that checks
 * access to the tracking; never build the path from user input.
 */
class TrackingAttachment extends Model
{
    public $timestamps = false;

    protected $fillable = ['tracking_detail_id', 'disk', 'path', 'original_name', 'mime', 'size', 'uploaded_by'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function trackingDetail(): BelongsTo
    {
        return $this->belongsTo(TrackingDetail::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Store an uploaded file on the private disk (random name). The row is written by the
     * database function save_tracking() from what this returns.
     */
    public static function storeFile(Tracking|string $where, UploadedFile $file): array
    {
        // An existing tracking gets its own folder; a new one (no uuid yet) goes by month
        $folder = $where instanceof Tracking ? 'trackings/' . $where->uuid : $where;

        return [
            'disk' => 'local',
            'path' => $file->store($folder, 'local'),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];
    }

    /** Remove a stored file again (the database refused the change it belonged to). */
    public static function deleteFile(array $stored): void
    {
        Storage::disk($stored['disk'] ?? 'local')->delete($stored['path']);
    }

    /** Download response; 404 if the file is missing on disk. */
    public function download(): StreamedResponse
    {
        $disk = Storage::disk($this->disk);
        abort_unless($disk->exists($this->path), 404);

        return $disk->download($this->path, $this->original_name);
    }
}
