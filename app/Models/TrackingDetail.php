<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One event in a tracking's history. Rows are added, never edited.
 */
class TrackingDetail extends Model
{
    use SoftDeletes;

    public const UPDATED_AT = null;

    public const ACTION_ADVANCE = 'advance';
    public const ACTION_REVERSE = 'reverse';
    public const ACTION_SKIP = 'skip';
    public const ACTION_PENDING = 'pending';
    public const ACTION_UNPENDING = 'unpending';
    public const ACTION_APPROVE = 'approve';
    public const ACTION_REJECT = 'reject';

    public const ACTIONS = [
        self::ACTION_ADVANCE, self::ACTION_REVERSE, self::ACTION_SKIP,
        self::ACTION_PENDING, self::ACTION_UNPENDING,
        self::ACTION_APPROVE, self::ACTION_REJECT,
    ];

    protected $fillable = ['tracking_id', 'trackset_detail_id', 'action', 'notes', 'created_by', 'created_at'];

    public function tracking(): BelongsTo
    {
        return $this->belongsTo(Tracking::class);
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(TracksetDetail::class, 'trackset_detail_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TrackingAttachment::class);
    }
}
