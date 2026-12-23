<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitType extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
    use HasDeletedFlag;

    protected $table = 'unit_type';

    protected $fillable = ['brand_id', 'name', 'type_sv', 'deleted'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function colors(): HasMany
    {
        return $this->hasMany(Color::class);
    }

    /** Fuel type text from standar_values ("car fuel"), e.g. "EV". */
    public function fuelType(): ?string
    {
        return StandarValue::valueFor(StandarValue::PURPOSE_CAR_FUEL, $this->type_sv);
    }
}
