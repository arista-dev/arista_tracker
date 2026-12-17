<?php

namespace App\Models;

use App\Support\AppContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Tracking extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'trackset_id',
        'current_detail_id',
        'trc_number',
        'vin',
        'plate_number',
        'engine_number',
        'reference_no',
        'brand',
        'unit_type',
        'unit_color',
        'customer_name',
        'customer_address',
        'customer_phone',
        'assigned_to',
        'est_finish_date',
        'finished_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'est_finish_date' => 'date',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * trc_number is filled by a database trigger when left empty
     * (TRC/{company code}/{YYMMDD}/{0001}). Read it back after insert so the
     * model has it right away.
     */
    protected static function booted(): void
    {
        static::created(function (Tracking $tracking) {
            if (empty($tracking->trc_number)) {
                $tracking->trc_number = static::withTrashed()->whereKey($tracking->getKey())->value('trc_number');
                $tracking->syncOriginalAttribute('trc_number');
            }
        });
    }

    /** Only `uuid` is generated; the primary key stays a bigint. */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** Route model binding and URLs use the uuid, never the numeric id. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function trackset(): BelongsTo
    {
        return $this->belongsTo(Trackset::class);
    }

    public function currentDetail(): BelongsTo
    {
        // withTrashed: a step deleted from the track set still names where old trackings are
        return $this->belongsTo(TracksetDetail::class, 'current_detail_id')->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Full history, oldest first. */
    public function details(): HasMany
    {
        return $this->hasMany(TrackingDetail::class)->orderBy('created_at')->orderBy('id');
    }

    /** Latest pending / unpending event; pending when its action is "pending". */
    public function latestPendingEvent(): HasOne
    {
        return $this->hasOne(TrackingDetail::class)
            ->ofMany(['created_at' => 'max', 'id' => 'max'], function (Builder $q) {
                $q->whereIn('action', [TrackingDetail::ACTION_PENDING, TrackingDetail::ACTION_UNPENDING]);
            });
    }

    /** Latest status event (pending/unpending ignored): tells whether a rejection is open. */
    public function latestStatusEvent(): HasOne
    {
        return $this->hasOne(TrackingDetail::class)
            ->ofMany(['created_at' => 'max', 'id' => 'max'], function (Builder $q) {
                $q->whereNotIn('action', [TrackingDetail::ACTION_PENDING, TrackingDetail::ACTION_UNPENDING]);
            });
    }

    /**
     * The rejection still waiting for a revision, or null.
     * The latest status event (pending/unpending ignored) must be a reject.
     * Uses the loaded history when there is one (detail page), else one query.
     */
    public function openRejection(): ?TrackingDetail
    {
        $ignore = [TrackingDetail::ACTION_PENDING, TrackingDetail::ACTION_UNPENDING];

        $latest = $this->relationLoaded('latestStatusEvent') ? $this->latestStatusEvent : null;
        $latest ??= $this->relationLoaded('details')
            ? $this->details->reject(fn(TrackingDetail $d) => in_array($d->action, $ignore, true))
                ->sortBy(fn(TrackingDetail $d) => [$d->created_at, $d->id])->last()
            : $this->details()->whereNotIn('action', $ignore)->reorder()
                ->orderByDesc('created_at')->orderByDesc('id')->first();

        return $latest?->action === TrackingDetail::ACTION_REJECT ? $latest : null;
    }

    /** The latest history row that completed the current step (what an approver is looking at). */
    public function latestSubmission(): ?TrackingDetail
    {
        $done = [TrackingDetail::ACTION_ADVANCE, TrackingDetail::ACTION_SKIP, TrackingDetail::ACTION_APPROVE];

        return $this->details
            ->filter(fn(TrackingDetail $d) => $d->trackset_detail_id === $this->current_detail_id
                && in_array($d->action, $done, true))
            ->sortBy(fn(TrackingDetail $d) => [$d->created_at, $d->id])
            ->last();
    }

    public function isAwaitingRevision(): bool
    {
        return $this->openRejection() !== null;
    }

    public function isPending(): bool
    {
        return $this->latestPendingEvent?->action === TrackingDetail::ACTION_PENDING;
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    /** Not finished yet. */
    public function scopeUnfinished(Builder $query): Builder
    {
        return $query->whereNull('finished_at');
    }

    /**
     * Access rule: trackings of one company; without all-access only the ones
     * assigned to or created by the user. Every tracking query must use this.
     */
    public function scopeVisibleTo(Builder $query, int $userId, int $companyId, bool $allAccess): Builder
    {
        $query->where('trackings.company_id', $companyId);

        if (!$allAccess) {
            $query->where(function (Builder $q) use ($userId) {
                $q->where('trackings.assigned_to', $userId)
                    ->orWhere('trackings.created_by', $userId);
            });
        }

        return $query;
    }

    /** Currently pending: the latest pending/unpending event is "pending". */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereRaw('trackings.id in (' . self::PENDING_IDS_SQL . ')');
    }

    public function scopeNotPending(Builder $query): Builder
    {
        return $query->whereRaw('trackings.id not in (' . self::PENDING_IDS_SQL . ')');
    }

    /**
     * Ids of trackings whose latest pending/unpending event is "pending".
     * Built once per query from the (small) set of pending events, instead of
     * a subquery per tracking row, so it stays fast with many trackings.
     */
    private const PENDING_IDS_SQL = "select p.tracking_id from (
            select distinct on (d.tracking_id) d.tracking_id, d.action
            from tracking_details d
            where d.action in ('pending', 'unpending') and d.deleted_at is null
            order by d.tracking_id, d.created_at desc, d.id desc
        ) p where p.action = 'pending'";

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    /** Contains-search on VIN, plate, trc number or customer (uses trigram indexes). */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('vin', 'ilike', $like)
                ->orWhere('plate_number', 'ilike', $like)
                ->orWhere('trc_number', 'ilike', $like)
                ->orWhere('customer_name', 'ilike', $like);
        });
    }

    /* -----------------------------------------------------------------
     | Data access. Controllers call these; every read starts from
     | visibleFor() so the company / access rules are always applied.
     * ----------------------------------------------------------------- */

    /** Source code passed to save_tracking() / generate_trc_number(). */
    public const SOURCE = 'ARS';

    /** Trackings the current user may see in the current company. */
    public static function visibleFor(AppContext $context): Builder
    {
        return static::query()->visibleTo(
            $context->user()?->id ?? 0,
            $context->companyId() ?? 0,
            $context->can('tracking.all_access'),
        );
    }

    /**
     * Tracking list page.
     * $filters: search, trackset_id, status (wip | pending | finish)
     */
    public static function getListTracking(AppContext $context, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return static::visibleFor($context)
            ->with(['currentDetail', 'trackset', 'assignee', 'latestPendingEvent', 'latestStatusEvent.step', 'latestStatusEvent.creator'])
            ->search($filters['search'] ?? null)
            ->when((int) ($filters['trackset_id'] ?? 0), fn($q, $id) => $q->where('trackset_id', $id))
            ->when($filters['status'] ?? null, function ($q, $status) {
                match ($status) {
                    'wip' => $q->unfinished()->notPending(),
                    'pending' => $q->unfinished()->pending(),
                    'finish' => $q->whereNotNull('finished_at'),
                    default => null,
                };
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** One tracking by uuid with everything the detail page shows; 404 when not visible. */
    public static function getDetail(AppContext $context, string $uuid): self
    {
        return static::visibleFor($context)
            ->where('uuid', $uuid)
            ->with([
                'company',
                'branch.company',
                'currentDetail',
                'assignee',
                'creator',
                'latestPendingEvent',
                'latestStatusEvent.step',
                'latestStatusEvent.creator',
                'trackset.details.rejectTo',
                'trackset.details',
                'details.step',
                'details.creator',
                'details.attachments',
            ])
            ->firstOrFail();
    }

    /** One tracking by uuid, without relations; 404 when not visible. */
    public static function findVisible(AppContext $context, string $uuid): self
    {
        return static::visibleFor($context)->where('uuid', $uuid)->firstOrFail();
    }

    /** Dashboard: number of trackings per current step (trackset_detail id => total). */
    public static function getStatusCounts(AppContext $context, int $tracksetId): Collection
    {
        return static::visibleFor($context)
            ->where('trackset_id', $tracksetId)
            ->selectRaw('current_detail_id, count(*) as total')
            ->groupBy('current_detail_id')
            ->pluck('total', 'current_detail_id');
    }

    public static function countFinished(AppContext $context, int $tracksetId): int
    {
        return static::visibleFor($context)->where('trackset_id', $tracksetId)->whereNotNull('finished_at')->count();
    }

    /** Dashboard: unfinished trackings of one track set, with history for the milestone panel. */
    public static function getUnfinishedList(AppContext $context, int $tracksetId, int $perPage = 10): LengthAwarePaginator
    {
        return static::visibleFor($context)
            ->where('trackset_id', $tracksetId)
            ->unfinished()
            ->with(['currentDetail', 'trackset', 'assignee', 'latestPendingEvent', 'latestStatusEvent', 'details.creator'])
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Dashboard card drill-down: trackings currently in one step. */
    public static function getListByStep(AppContext $context, int $stepId, bool $pendingOnly = false, int $perPage = 20): LengthAwarePaginator
    {
        return static::visibleFor($context)
            ->where('current_detail_id', $stepId)
            ->when($pendingOnly, fn($q) => $q->pending())
            ->with(['assignee', 'latestPendingEvent', 'latestStatusEvent'])
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** An attachment of this tracking; 404 when it belongs to another one. */
    public function findAttachment(int $attachmentId): TrackingAttachment
    {
        return TrackingAttachment::whereKey($attachmentId)
            ->whereHas('trackingDetail', fn($q) => $q->where('tracking_id', $this->id))
            ->firstOrFail();
    }

    /* -----------------------------------------------------------------
     | Writes
     * ----------------------------------------------------------------- */

    /**
     * New tracking: database function save_tracking() with tracking id 0.
     * It picks the first step, makes the TRC number and writes the first history row.
     */
    public static function createTracking(Trackset $trackset, int $userId, array $data): self
    {
        return self::callFunction(
            'SELECT * FROM public.save_tracking(?, ?, ?, ?::jsonb, ?)',
            [0, $trackset->id, $userId, json_encode($data, JSON_UNESCAPED_UNICODE), self::SOURCE],
            'trackset_id',
        );
    }

    /**
     * Edit tracking data: database function update_tracking().
     * The track set can't change; a null field keeps its current value.
     */
    public function updateTracking(int $userId, array $data): self
    {
        return self::callFunction(
            'SELECT * FROM public.update_tracking(?, ?, ?::jsonb)',
            [$this->id, $userId, json_encode($data, JSON_UNESCAPED_UNICODE)],
        );
    }

    /**
     * Status change: database function save_tracking() with this tracking's id.
     * All workflow rules (role, pending, approval, reject target, attachment, auto close)
     * live in the function. The uploaded file is stored here first and removed again
     * when the function refuses the change.
     *
     * $action: advance | skip | approve | reject | reverse | pending | unpending
     */
    public function applyAction(
        string $action,
        int $userId,
        ?string $notes = null,
        ?int $targetStepId = null,
        ?UploadedFile $file = null
    ): self {
        $data = ['action' => $action, 'notes' => $notes, 'target_step_id' => $targetStepId];

        $stored = $file ? TrackingAttachment::storeFile($this, $file) : null;
        if ($stored) {
            $data['attachment'] = $stored;
        }

        try {
            return self::callFunction(
                'SELECT * FROM public.save_tracking(?, ?, ?, ?::jsonb, ?)',
                [$this->id, $this->trackset_id, $userId, json_encode($data, JSON_UNESCAPED_UNICODE), self::SOURCE],
            );
        } catch (\Throwable $e) {
            if ($stored) {
                TrackingAttachment::deleteFile($stored);
            }
            throw $e;
        }
    }

    /**
     * Run a tracking function and return the row it gives back.
     * RAISE EXCEPTION (SQLSTATE P0001) becomes a form error on the field named by its HINT.
     */
    private static function callFunction(string $sql, array $bindings, string $defaultField = 'action'): self
    {
        try {
            $row = DB::transaction(fn() => DB::selectOne($sql, $bindings));
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === 'P0001') {
                [$message, $field] = self::raisedMessage($e);
                self::fail($message, $field ?? $defaultField);
            }
            throw $e;
        }

        if (!$row || !isset($row->id)) {
            self::fail('The database did not return a tracking.', $defaultField);
        }

        return (new static())->newFromBuilder((array) $row);
    }

    /** Soft delete, remembering who did it. */
    public function deleteBy(int $userId): void
    {
        $this->forceFill(['updated_by' => $userId])->save();
        $this->delete();
    }

    /**
     * "ERROR:  Track set not found.\nHINT:  trackset_id\nCONTEXT: ..."
     *   -> ['Track set not found.', 'trackset_id']
     */
    private static function raisedMessage(QueryException $e): array
    {
        $msg = $e->errorInfo[2] ?? $e->getMessage();
        $text = preg_match('/ERROR:\s*(.+?)(\n|$)/', $msg, $m) ? trim($m[1]) : trim(strtok($msg, "\n"));
        $field = preg_match('/HINT:\s*([a-z_]+)/', $msg, $h) ? $h[1] : null;

        return [$text, $field];
    }

    private static function fail(string $message, string $field = 'action'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
