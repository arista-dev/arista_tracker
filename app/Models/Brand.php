<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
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
        // Master data: cached, renewed when a brand / type / colour is saved (AccessCache)
        // (plain arrays: the cache doesn't restore objects such as nested Collections)
        return \App\Support\AccessCache::remember('unit_tree', fn () => json_decode(json_encode(static::buildUnitTree()), true));
    }

    private static function buildUnitTree(): array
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
        // Read from the cached tree: no queries (same case-insensitive match as before)
        $same = fn ($a, $b) => mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
        $b = collect(static::getUnitTree())->first(fn ($x) => $same($x['name'], $brand));
        $u = $b ? collect($b['unit_types'])->first(fn ($x) => $same($x['name'], $unitType)) : null;
        $c = $u ? collect($u['colors'])->first(fn ($x) => $same($x['name'], $color)) : null;

        return ['brand_id' => $b['id'] ?? null, 'unit_type_id' => $u['id'] ?? null, 'color_id' => $c['id'] ?? null];
    }
}
