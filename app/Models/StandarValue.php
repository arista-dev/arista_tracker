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

    /** The value for one key, or null. */
    public static function valueFor(string $purpose, ?string $key): ?string
    {
        if ($key === null) {
            return null;
        }

        return static::active()->purpose($purpose)->where('key', $key)->value('value');
    }
}
