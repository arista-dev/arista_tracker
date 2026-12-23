<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Lookup lists: (purpose, key) => value, e.g. ("car fuel", "1") => "EV".
 */
class StandarValue extends Model
{
    use HasDeletedFlag;

    public const PURPOSE_CAR_FUEL = 'car fuel';
    public const PURPOSE_ROLE_LABEL = 'role_label';   // permission key => label (Role Management)

    protected $table = 'standar_values';

    public $timestamps = false;

    protected $fillable = ['purpose', 'key', 'value', 'deleted'];

    public function scopePurpose(Builder $query, string $purpose): Builder
    {
        return $query->where('purpose', $purpose);
    }

    /** key => value for one purpose, e.g. StandarValue::options('car fuel') => ['1' => 'EV', ...] */
    public static function options(string $purpose): Collection
    {
        return static::active()->purpose($purpose)->orderBy('key')->pluck('value', 'key');
    }

    /** key => value for one purpose in insertion order (id), e.g. the permission labels. */
    public static function labels(string $purpose): array
    {
        return static::active()->purpose($purpose)->orderBy('id')->pluck('value', 'key')->all();
    }

    /** The value for one key, or null. */
    public static function valueFor(string $purpose, ?string $key): ?string
    {
        if ($key === null) {
            return null;
        }

        return static::active()->purpose($purpose)->where('key', $key)->value('value');
    }
}
