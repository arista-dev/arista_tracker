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
        'ars_branch_id',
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

    /** The (internal) branch doing the work: trackings.ars_branch_id. */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'ars_branch_id');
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

    /**
     * The step to do next, or null when finished. Normally the step after the current one;
     * after a reject back to the step the tracking is on (a reject to the first step) it is
     * that same step again. Same logic as save_tracking().
     */
    public function nextStep(): ?TracksetDetail
    {
        if ($this->finished_at) {
            return null;
        }
        $rejection = $this->openRejection();
        if ($rejection && $rejection->step?->reject_to_detail_id === $this->current_detail_id) {
            return $this->currentDetail;
        }

        // Detail page: the track set's steps are loaded, no query needed
        if ($this->currentDetail && $this->relationLoaded('trackset') && $this->trackset->relationLoaded('details')) {
            return $this->trackset->details
                ->filter(fn (TracksetDetail $s) => $s->sequence > $this->currentDetail->sequence)
                ->sortBy('sequence')->first();
        }

        return $this->currentDetail?->next();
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
    /**
     * Trackings this user may see in the selected company. Mirrors tracking_can_access()
     * in database/sql/tracking_access.sql (keep both the same).
     *
     * $scope: one row of tracking_scope(user, company): company_id, user_type,
     *         access_level (own | branch | company), branch_ids (int[]). Null = no membership.
     */
    public function scopeVisibleTo(Builder $query, int $userId, ?array $scope): Builder
    {
        if (! $scope) {
            return $query->whereRaw('false');
        }

        $companyId = (int) $scope['company_id'];
        $level = $scope['access_level'];
        $mine = function (Builder $q) use ($userId) {
            $q->where('trackings.assigned_to', $userId)->orWhere('trackings.created_by', $userId);
        };

        if ($scope['user_type'] === User::TYPE_EXTERNAL) {
            // External: trackings of their own company (the track set's company)
            return $query->where('trackings.company_id', $companyId)
                ->when($level === Role::ACCESS_OWN, fn ($q) => $q->where($mine));
        }

        $branchIds = array_map('intval', $scope['branch_ids'] ?? []);

        return $query->where(function (Builder $q) use ($level, $branchIds, $companyId, $mine) {
            // Branch / company level: trackings at the branches they reach
            if ($level !== Role::ACCESS_OWN && $branchIds) {
                $q->orWhereIn('trackings.ars_branch_id', $branchIds);
            }
            // Always: assigned to / created by me, inside this company
            $q->orWhere(function (Builder $w) use ($mine, $companyId) {
                $w->where($mine)->where(function (Builder $c) use ($companyId) {
                    $c->where('trackings.company_id', $companyId)
                        ->orWhereIn('trackings.ars_branch_id', fn ($b) => $b->select('id')->from('branches')->where('company_id', $companyId));
                });
            });
            // Old trackings without a branch: company level only
            if ($level === Role::ACCESS_COMPANY) {
                $q->orWhere(fn (Builder $w) => $w->whereNull('trackings.ars_branch_id')->where('trackings.company_id', $companyId));
            }
        });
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
        return static::query()->visibleTo($context->user()?->id ?? 0, $context->trackingScope());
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

    /**
     * One tracking by uuid with everything the detail page shows; 404 when not visible.
     *
     * Built for a remote database (each query = one network round trip): the tracking, its
     * branch, the companies, the track set with its steps, the history with attachments and
     * the users are loaded once (7–8 queries), and the other relations the page reads
     * (current step, each row's step and creator, reject targets, latest events) are filled
     * in from those, instead of ~19 queries with plain eager loading.
     */
    public static function getDetail(AppContext $context, string $uuid): self
    {
        /** @var self $tracking */
        $tracking = static::visibleFor($context)
            ->where('uuid', $uuid)
            ->with(['branch', 'trackset.details', 'details.attachments'])
            ->firstOrFail();

        // Companies: the tracking's and its branch's, one query
        $companies = Company::withTrashed()
            ->whereIn('id', array_filter([$tracking->company_id, $tracking->branch?->company_id]))
            ->get()->keyBy('id');
        $tracking->setRelation('company', $companies->get($tracking->company_id));
        $tracking->branch?->setRelation('company', $companies->get($tracking->branch->company_id));

        // Steps: the track set's (non-deleted) plus any deleted step still referenced
        $trackset = $tracking->trackset;
        $steps = $trackset->details->keyBy('id');
        $missing = collect([$tracking->current_detail_id])
            ->merge($tracking->details->pluck('trackset_detail_id'))
            ->merge($steps->pluck('reject_to_detail_id'))
            ->filter()->unique()->reject(fn ($id) => $steps->has($id));
        if ($missing->isNotEmpty()) {
            TracksetDetail::withTrashed()->whereIn('id', $missing->all())->get()
                ->each(fn (TracksetDetail $d) => $steps->put($d->id, $d));
        }
        foreach ($trackset->details as $step) {
            $step->setRelation('rejectTo', $step->reject_to_detail_id ? $steps->get($step->reject_to_detail_id) : null);
        }
        $tracking->setRelation('currentDetail', $steps->get($tracking->current_detail_id));

        // Users: assignee, creator and every history row's creator, one query
        $users = User::withTrashed()
            ->whereIn('id', collect([$tracking->assigned_to, $tracking->created_by])
                ->merge($tracking->details->pluck('created_by'))->filter()->unique()->all())
            ->get()->keyBy('id');
        $tracking->setRelation('assignee', $users->get($tracking->assigned_to));
        $tracking->setRelation('creator', $users->get($tracking->created_by));
        foreach ($tracking->details as $row) {
            $row->setRelation('step', $steps->get($row->trackset_detail_id));
            $row->setRelation('creator', $users->get($row->created_by));
        }

        // Latest pending / status events from the loaded history (same rule as the ofMany relations)
        $pendingActions = [TrackingDetail::ACTION_PENDING, TrackingDetail::ACTION_UNPENDING];
        $byTime = $tracking->details->sortBy(fn (TrackingDetail $d) => [$d->created_at, $d->id]);
        $tracking->setRelation('latestPendingEvent', $byTime->filter(fn ($d) => in_array($d->action, $pendingActions, true))->last());
        $tracking->setRelation('latestStatusEvent', $byTime->reject(fn ($d) => in_array($d->action, $pendingActions, true))->last());

        return $tracking;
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
    public static function createTracking(Trackset $trackset, int $userId, array $data, ?UploadedFile $file = null): self
    {
        // First-step document: stored first, recorded by save_tracking(), removed again if refused
        $stored = $file ? TrackingAttachment::storeFile('trackings/new/' . now()->format('Ym'), $file) : null;
        if ($stored) {
            $data['attachment'] = $stored;
        }

        try {
            $tracking = self::callFunction(
                'SELECT * FROM public.save_tracking(?, ?, ?, ?::jsonb, ?)',
                [0, $trackset->id, $userId, json_encode($data, JSON_UNESCAPED_UNICODE), self::SOURCE],
                'trackset_id',
            );
        } catch (\Throwable $e) {
            if ($stored) {
                TrackingAttachment::deleteFile($stored);
            }
            throw $e;
        }
        NotificationOutbox::processSafely($tracking->id);

        return $tracking;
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
        ?UploadedFile $file = null,
        ?int $actingCompanyId = null
    ): self {
        // acting_company_id: the navbar company, so its role is the one checked (same as the page)
        $data = ['action' => $action, 'notes' => $notes, 'target_step_id' => $targetStepId,
            'acting_company_id' => $actingCompanyId];

        $stored = $file ? TrackingAttachment::storeFile($this, $file) : null;
        if ($stored) {
            $data['attachment'] = $stored;
        }

        try {
            $tracking = self::callFunction(
                'SELECT * FROM public.save_tracking(?, ?, ?, ?::jsonb, ?)',
                [$this->id, $this->trackset_id, $userId, json_encode($data, JSON_UNESCAPED_UNICODE), self::SOURCE],
            );
        } catch (\Throwable $e) {
            if ($stored) {
                TrackingAttachment::deleteFile($stored);
            }
            throw $e;
        }

        NotificationOutbox::processSafely($tracking->id);

        return $tracking;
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

    /* -----------------------------------------------------------------
     | Notifications: who is told about a history row, and what it says.
     | Rule: "whose turn is it now?", and never someone who can't open the tracking.
     * ----------------------------------------------------------------- */

    /**
     * @return array{kind: string, title: string, body: string, icon: string, color: string, recipients: \Illuminate\Support\Collection<int, User>}
     */
    public function notificationPlan(TrackingDetail $event): array
    {
        $step = $event->step;
        $who = $event->creator?->name ?? 'Sistem';
        $trc = $this->trc_number;
        $notes = trim((string) $event->notes);
        $next = $step ? $this->stepAfter($step) : null;
        $recipients = collect();

        switch ($event->action) {
            case TrackingDetail::ACTION_ADVANCE:
            case TrackingDetail::ACTION_SKIP:
            case TrackingDetail::ACTION_APPROVE:
                if (! $next || $step?->isFinal()) {
                    $kind = 'completed';
                    $recipients = $this->usersByIds([$this->created_by, $this->assigned_to]);
                    break;
                }
                $isFirst = (int) TrackingDetail::where('tracking_id', $this->id)->min('id') === $event->id;
                $kind = $isFirst ? 'created' : ($event->action === TrackingDetail::ACTION_APPROVE ? 'approved' : 'waiting');
                // Work sent again after a rejection
                if ($kind === 'waiting' && TrackingDetail::where('tracking_id', $this->id)->where('id', '<', $event->id)
                        ->whereNotIn('action', [TrackingDetail::ACTION_PENDING, TrackingDetail::ACTION_UNPENDING])
                        ->orderByDesc('id')->value('action') === TrackingDetail::ACTION_REJECT) {
                    $kind = 'resubmitted';
                }
                // A final step closes on its own (its own row says "completed"); a system step has no person
                if (! $next->isFinal() && ! $next->isSystem()) {
                    $recipients = $this->actorsOf($next);
                }
                if ($kind === 'approved') {
                    $recipients = $recipients->merge($this->usersByIds([$this->submitterBefore($step, $event), $this->assigned_to]));
                }
                break;

            case TrackingDetail::ACTION_REJECT:
                $kind = 'rejected';
                $target = $step?->rejectTo;
                $recipients = ($target ? $this->actorsOf($target) : collect())
                    ->merge($this->usersByIds([$this->submitterBefore($step, $event), $this->assigned_to]));
                break;

            case TrackingDetail::ACTION_REVERSE:
                $kind = 'reversed';
                $recipients = ($next ? $this->actorsOf($next) : collect())->merge($this->usersByIds([$this->assigned_to]));
                break;

            default: // pending / unpending
                $kind = $event->action === TrackingDetail::ACTION_PENDING ? 'pending' : 'unpending';
                $recipients = $this->usersByIds([$this->assigned_to, $this->created_by]);
        }

        $stepName = $step?->action ?? '-';
        $nextName = $next?->action ?? '-';
        [$title, $body, $icon, $color] = match ($kind) {
            'created' => ["Tracking baru {$trc}", "Menunggu {$nextName} · oleh {$who}", 'route', 'blue'],
            'waiting' => ["{$trc}: {$stepName} selesai", "Menunggu {$nextName} · oleh {$who}", 'arrow-right', 'blue'],
            'resubmitted' => ["{$trc}: revisi {$stepName} dikirim", "Menunggu {$nextName} · oleh {$who}", 'send', 'orange'],
            'approved' => ["{$trc}: {$stepName} disetujui", "Lanjut ke {$nextName} · oleh {$who}", 'circle-check', 'green'],
            'rejected' => ["{$trc}: {$stepName} ditolak",
                ($notes !== '' ? "{$notes} · " : '') . 'Revisi ' . ($step?->rejectTo?->action ?? '-') . " · oleh {$who}", 'circle-x', 'red'],
            'reversed' => ["{$trc}: kembali ke {$stepName}", ($notes !== '' ? "{$notes} · " : '') . "oleh {$who}", 'arrow-back-up', 'orange'],
            'pending' => ["{$trc}: pending", ($notes !== '' ? "{$notes} · " : '') . "oleh {$who}", 'lock', 'red'],
            'unpending' => ["{$trc}: pending dibuka", "oleh {$who}", 'lock-open', 'green'],
            default => ["{$trc}: selesai", "{$this->plate_number} · oleh {$who}", 'flag', 'green'],
        };

        // Not the person who did it, only active users, and only those who can open the tracking
        $recipients = $recipients->filter()->unique('id')
            ->reject(fn (User $u) => $u->id === $event->created_by)
            ->filter(function (User $u) {
                // Remember where they can open it: opening the notification switches to that company
                $u->notify_company_id = $this->accessFor($u);

                return $u->notify_company_id !== null;
            })
            ->values();

        return compact('kind', 'title', 'body', 'icon', 'color', 'recipients');
    }

    /** The next non-deleted step after $step in this tracking's track set. */
    private function stepAfter(TracksetDetail $step): ?TracksetDetail
    {
        return TracksetDetail::where('trackset_id', $this->trackset_id)
            ->where('sequence', '>', $step->sequence)
            ->orderBy('sequence')->orderBy('id')
            ->first();
    }

    /**
     * Users whose role may do $step (none listed = just the assignee), from both companies of
     * the tracking: the branch's company (internal staff) and the track set's (external party).
     * Who of them may actually see the tracking is checked afterwards (accessFor).
     */
    private function actorsOf(TracksetDetail $step): \Illuminate\Support\Collection
    {
        $roles = $step->allowed_roles ?? [];
        if ($roles === []) {
            return $this->usersByIds([$this->assigned_to]);
        }
        $companies = array_values(array_filter([$this->company_id, $this->branch?->company_id]));

        return User::where('is_active', true)
            ->whereHas('details', fn ($q) => $q->whereIn('company_id', $companies)->whereIn('role_id', $roles))
            ->get();
    }

    /** Who submitted the work an approval step just judged (latest completion of the step before it). */
    private function submitterBefore(?TracksetDetail $approvalStep, TrackingDetail $event): ?int
    {
        if (! $approvalStep) {
            return null;
        }
        $previous = TracksetDetail::withTrashed()->where('trackset_id', $this->trackset_id)
            ->where('sequence', '<', $approvalStep->sequence)
            ->orderByDesc('sequence')->first();

        return $previous ? TrackingDetail::where('tracking_id', $this->id)
            ->where('trackset_detail_id', $previous->id)
            ->whereIn('action', [TrackingDetail::ACTION_ADVANCE, TrackingDetail::ACTION_SKIP, TrackingDetail::ACTION_APPROVE])
            ->where('id', '<', $event->id)
            ->orderByDesc('id')
            ->value('created_by') : null;
    }

    private function usersByIds(array $ids): \Illuminate\Support\Collection
    {
        $ids = array_values(array_unique(array_filter($ids)));

        return $ids ? User::where('is_active', true)->whereIn('id', $ids)->get() : collect();
    }

    /**
     * The company in which $user may open this tracking (the database rule, tracking_can_access),
     * or null. Their role there must also have tracking.view.
     */
    public function accessFor(User $user): ?int
    {
        $row = DB::selectOne('SELECT * FROM public.tracking_can_access(?, ?)', [$user->id, $this->id]);
        if (! $row || ! $row->allowed) {
            return null;
        }
        $canView = RolePermission::where('role_id', $row->role_id)->where('permission', 'tracking.view')->exists();

        return $canView ? (int) $row->company_id : null;
    }

    /** Soft delete, remembering who did it. */
    /** A completed tracking is a closed record: it can't be deleted. */
    public function canBeDeleted(): bool
    {
        return ! $this->isFinished();
    }

    /** Soft delete; refused for a completed tracking (the controller checks the tracking.delete permission). */
    public function deleteBy(int $userId): void
    {
        if (! $this->canBeDeleted()) {
            throw ValidationException::withMessages([
                'tracking' => "Tracking {$this->trc_number} sudah Completed dan tidak bisa dihapus.",
            ]);
        }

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
