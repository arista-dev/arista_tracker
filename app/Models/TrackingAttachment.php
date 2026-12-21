<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * A file on a private disk (S3 by default, see config/arista.php "attachments").
 * Serve it only through a controller that checks access to the tracking; never build
 * the path from user input. Each row stores its own disk.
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

    /** Disk for new uploads. */
    public static function uploadDisk(): string
    {
        return (string) config('arista.attachments.disk', 's3');
    }

    /**
     * Store an uploaded file on the attachment disk (random name, private). The row is written
     * by the database function save_tracking() from what this returns. A failed upload becomes
     * a form error on "attachment", so nothing is written to the database.
     */
    public static function storeFile(Tracking|string $where, UploadedFile $file): array
    {
        // An existing tracking gets its own folder; a new one (no uuid yet) goes by month
        $folder = $where instanceof Tracking ? 'trackings/' . $where->uuid : $where;
        $prefix = (string) config('arista.attachments.prefix', '');
        if ($prefix !== '') {
            $folder = $prefix . '/' . $folder;
        }
        $disk = self::uploadDisk();

        try {
            $path = $file->store($folder, $disk);
        } catch (\Throwable $e) {
            $path = false;
            Log::error('Attachment upload failed', ['disk' => $disk] + self::describeError($e));
        }
        if (! $path) {
            throw ValidationException::withMessages([
                'attachment' => 'Gagal mengunggah dokumen ke penyimpanan. Coba lagi.',
            ]);
        }

        return [
            'disk' => $disk,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];
    }

    /** Remove a stored file again (the database refused the change it belonged to). */
    public static function deleteFile(array $stored): void
    {
        try {
            Storage::disk($stored['disk'] ?? self::uploadDisk())->delete($stored['path']);
        } catch (\Throwable $e) {
            Log::warning('Attachment cleanup failed', ['path' => $stored['path'] ?? null, 'error' => $e->getMessage()]);
        }
    }

    /** Image types that are shown as a thumbnail (only these are ever served inline). */
    private const PREVIEW_MIMES = ['image/jpeg', 'image/png'];

    public function isImage(): bool
    {
        return in_array(strtolower((string) $this->mime), self::PREVIEW_MIMES, true);
    }

    /**
     * Show an image inline (thumbnail / full view), after the controller has checked access.
     * Only JPG/PNG; anything else is 404, so this can't be used to serve other files inline.
     * S3: redirect to a short-lived private link; the browser may reuse it while it is valid.
     */
    public function preview(): Response
    {
        abort_unless($this->isImage(), 404);
        $disk = Storage::disk($this->disk);
        abort_unless($disk->exists($this->path), 404);

        if (config("filesystems.disks.{$this->disk}.driver") === 's3') {
            $minutes = max(1, (int) config('arista.attachments.url_minutes', 5));

            return redirect()->away($disk->temporaryUrl($this->path, now()->addMinutes($minutes), [
                'ResponseContentDisposition' => 'inline',
                'ResponseContentType' => $this->mime,
            ]))->setPrivate()->setMaxAge(max(0, $minutes * 60 - 60));
        }

        return $disk->response($this->path, $this->original_name, [
            'Content-Type' => $this->mime,
            'Cache-Control' => 'private, max-age=300',
        ], 'inline');
    }

    /**
     * Download, after the controller has checked access.
     * S3: redirect to a private link valid for a few minutes (the file doesn't pass through PHP).
     * Local disk: stream it. 404 when the file is gone.
     */
    public function download(): Response
    {
        $disk = Storage::disk($this->disk);
        abort_unless($disk->exists($this->path), 404);

        if (config("filesystems.disks.{$this->disk}.driver") === 's3') {
            $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $this->original_name) ?: 'attachment';

            return redirect()->away($disk->temporaryUrl(
                $this->path,
                now()->addMinutes(max(1, (int) config('arista.attachments.url_minutes', 5))),
                [
                    'ResponseContentDisposition' => HeaderUtils::makeDisposition('attachment', $this->original_name, $fallback),
                    'ResponseContentType' => $this->mime ?: 'application/octet-stream',
                ],
            ));
        }

        return $disk->download($this->path, $this->original_name);
    }

    /**
     * Copy attachments stored on another disk (e.g. the local disk from before S3) to $target
     * and point their rows at it. The path stays the same. Returns [moved, missing, failed].
     */
    public static function moveToDisk(string $target, bool $deleteSource = false, bool $dryRun = false, ?callable $progress = null): array
    {
        $moved = $missing = $failed = 0;
        $to = Storage::disk($target);

        static::where('disk', '!=', $target)->orderBy('id')->chunkById(200, function ($rows) use (
            $to, $target, $deleteSource, $dryRun, $progress, &$moved, &$missing, &$failed
        ) {
            foreach ($rows as $row) {
                $from = Storage::disk($row->disk);
                if (! $from->exists($row->path)) {
                    $missing++;
                    $progress && $progress("missing  #{$row->id} {$row->disk}:{$row->path}");
                    continue;
                }
                if ($dryRun) {
                    $moved++;
                    $progress && $progress("would move #{$row->id} {$row->path}");
                    continue;
                }
                try {
                    $stream = $from->readStream($row->path);
                    $to->writeStream($row->path, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                    $old = $row->disk;
                    $row->forceFill(['disk' => $target])->save();
                    if ($deleteSource) {
                        Storage::disk($old)->delete($row->path);
                    }
                    $moved++;
                } catch (\Throwable $e) {
                    $failed++;
                    $progress && $progress("FAILED   #{$row->id} {$row->path}: {$e->getMessage()}");
                }
            }
        });

        return [$moved, $missing, $failed];
    }

    /**
     * The real reason behind a storage error. Flysystem only says "Unable to write file at
     * location"; the AWS cause (no credentials, AccessDenied, wrong region, ...) is the
     * previous exception. Returns error, aws_code, cause.
     */
    public static function describeError(\Throwable $e): array
    {
        $out = ['error' => $e->getMessage()];
        $causes = [];
        for ($x = $e->getPrevious(); $x; $x = $x->getPrevious()) {
            if (! isset($out['aws_code']) && method_exists($x, 'getAwsErrorCode') && $x->getAwsErrorCode()) {
                $out['aws_code'] = $x->getAwsErrorCode();
            }
            $causes[] = mb_substr(preg_replace('/\s+/', ' ', $x->getMessage()), 0, 400);
        }
        if ($causes) {
            $out['cause'] = implode(' | ', $causes);
        }

        return $out;
    }

    /**
     * Write, read and delete a small test object on the attachment disk.
     * Returns [step => 'ok' | error array]; stops at the first failure.
     */
    public static function checkDisk(): array
    {
        $disk = Storage::disk(self::uploadDisk());
        $prefix = (string) config('arista.attachments.prefix', '');
        $path = ($prefix !== '' ? $prefix . '/' : '') . 'healthcheck/' . now()->format('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.txt';
        $result = [];

        foreach ([
            'write' => fn () => $disk->put($path, 'arista tracker storage check') ?: throw new \RuntimeException('put() returned false'),
            'read' => fn () => $disk->get($path) === 'arista tracker storage check' ?: throw new \RuntimeException('content differs'),
            'link' => fn () => config('filesystems.disks.' . self::uploadDisk() . '.driver') !== 's3' || $disk->temporaryUrl($path, now()->addMinute()),
            'delete' => fn () => $disk->delete($path) ?: throw new \RuntimeException('delete() returned false'),
        ] as $step => $run) {
            try {
                $run();
                $result[$step] = 'ok';
            } catch (\Throwable $e) {
                $result[$step] = self::describeError($e);
                break;
            }
        }

        return $result;
    }
}
