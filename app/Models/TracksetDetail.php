<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One step of a track set. `action` is the step name (e.g. "PDI").
 * step_type: task | approval | system | final (see migration 2026_12_16_000005).
 */
class TracksetDetail extends Model
{
    use SoftDeletes;

    public const UPDATED_AT = null;

    public const TYPE_TASK = 'task';
    public const TYPE_APPROVAL = 'approval';
    public const TYPE_SYSTEM = 'system';
    public const TYPE_FINAL = 'final';

    protected $fillable = [
        'trackset_id', 'sequence', 'action', 'step_type', 'reject_to_detail_id',
        'requires_attachment', 'allowed_roles', 'created_by',
    ];

    protected $attributes = [
        'step_type' => self::TYPE_TASK,
        'requires_attachment' => false,
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'allowed_roles' => 'array',
            'requires_attachment' => 'boolean',
        ];
    }

    /** Approval steps: the step whose work is redone after a rejection. */
    public function rejectTo(): BelongsTo
    {
        return $this->belongsTo(TracksetDetail::class, 'reject_to_detail_id');
    }

    public function isApproval(): bool
    {
        return $this->step_type === self::TYPE_APPROVAL;
    }

    public function isSystem(): bool
    {
        return $this->step_type === self::TYPE_SYSTEM;
    }

    public function isFinal(): bool
    {
        return $this->step_type === self::TYPE_FINAL;
    }

    /** The step before this one in the same track set, or null. */
    public function previous(): ?self
    {
        return static::where('trackset_id', $this->trackset_id)
            ->where('sequence', '<', $this->sequence)
            ->orderByDesc('sequence')
            ->first();
    }

    public function trackset(): BelongsTo
    {
        return $this->belongsTo(Trackset::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Whether a role may move a tracking into this step (empty list = everyone). */
    public function allowsRole(?int $roleId): bool
    {
        return empty($this->allowed_roles) || in_array($roleId, $this->allowed_roles, true);
    }

    /** The step after this one in the same track set, or null. */
    public function next(): ?self
    {
        return static::where('trackset_id', $this->trackset_id)
            ->where('sequence', '>', $this->sequence)
            ->orderBy('sequence')
            ->first();
    }

    /** One step, only if its track set belongs to the company; 404 otherwise. */
    public static function findForCompany(int $companyId, int $id): self
    {
        return static::whereKey($id)
            ->whereHas('trackset', fn ($q) => $q->where('company_id', $companyId))
            ->with('trackset')
            ->firstOrFail();
    }

    /** One step of a track set shown on the dashboard (own or visible through trackings); 404 otherwise. */
    public static function findForDashboard(\App\Support\AppContext $context, int $id): self
    {
        $visible = Trackset::getVisibleFor($context)->pluck('id');

        return static::whereKey($id)->whereIn('trackset_id', $visible)->with('trackset')->firstOrFail();
    }

    public const TYPE_LABELS = [
        self::TYPE_TASK => 'Task',
        self::TYPE_APPROVAL => 'Approval',
        self::TYPE_SYSTEM => 'System',
        self::TYPE_FINAL => 'Final',
    ];

    /** Column values from the step form (reject target only for approval steps). */
    public static function valuesFromForm(array $data): array
    {
        $type = $data['step_type'];

        return [
            'action' => trim($data['action']),
            'step_type' => $type,
            'allowed_roles' => array_values(array_map('intval', array_unique($data['allowed_roles'] ?? []))),
            'requires_attachment' => $type !== self::TYPE_FINAL && (bool) ($data['requires_attachment'] ?? false),
            'reject_to_detail_id' => $type === self::TYPE_APPROVAL ? (int) $data['reject_to_detail_id'] : null,
        ];
    }
}
