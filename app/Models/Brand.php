<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasDeletedFlag;

    protected $table = 'brand';

    protected $fillable = ['name', 'deleted'];

    public function unitTypes(): HasMany
    {
        return $this->hasMany(UnitType::class);
    }

    /**
     * Active brand -> unit type -> colour tree for the linked dropdowns:
     * [{id, name, unit_types: [{id, name, colors: [{id, name}]}]}]
     */
    public static function getUnitTree(): array
    {
        return static::active()
            ->with([
                'unitTypes' => fn ($q) => $q->active()->orderBy('name'),
                'unitTypes.colors' => fn ($q) => $q->active()->orderBy('name'),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'unit_types' => $b->unitTypes->map(fn (UnitType $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'colors' => $u->colors->map(fn (Color $c) => ['id' => $c->id, 'name' => $c->name])->values(),
                ])->values(),
            ])
            ->values()
            ->all();
    }

    /** Ids -> names stored on a tracking: ['brand' => ..., 'unit_type' => ..., 'unit_color' => ...] */
    public static function resolveNames(int $brandId, int $unitTypeId, ?int $colorId): array
    {
        return [
            'brand' => static::findOrFail($brandId)->name,
            'unit_type' => UnitType::findOrFail($unitTypeId)->name,
            'unit_color' => $colorId ? Color::findOrFail($colorId)->name : null,
        ];
    }

    /** Names stored on a tracking -> master ids, to pre-select the dropdowns (nulls when not found). */
    public static function idsForNames(?string $brand, ?string $unitType, ?string $color): array
    {
        $b = static::active()->whereRaw('lower(name) = lower(?)', [(string) $brand])->first();
        $u = $b ? UnitType::active()->where('brand_id', $b->id)
            ->whereRaw('lower(name) = lower(?)', [(string) $unitType])->first() : null;
        $c = $u ? Color::active()->where('unit_type_id', $u->id)
            ->whereRaw('lower(name) = lower(?)', [(string) $color])->first() : null;

        return ['brand_id' => $b?->id, 'unit_type_id' => $u?->id, 'color_id' => $c?->id];
    }
}
