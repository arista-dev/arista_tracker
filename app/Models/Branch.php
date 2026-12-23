<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
    public const TYPE_INTERNAL = 'internal';
    public const TYPE_EXTERNAL = 'external';

    protected $table = 'branches';

    public $timestamps = false;

    protected $fillable = ['company_id', 'short_name', 'branch_name', 'address', 'is_ho', 'branch_type'];

    protected function casts(): array
    {
        return ['is_ho' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(Tracking::class);
    }

    public function scopeHeadOffice(Builder $query): Builder
    {
        return $query->where('is_ho', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('branch_type', $type);
    }

    public function isExternal(): bool
    {
        return $this->branch_type === self::TYPE_EXTERNAL;
    }

    /** Branches of one company for pick lists: head office first, then by name. */
    public static function getForCompany(int $companyId): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('company_id', $companyId)
            ->orderByDesc('is_ho')
            ->orderBy('branch_name')
            ->get();
    }
}
