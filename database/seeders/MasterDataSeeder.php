<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\StandarValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starting master data: fuel types, brands, unit types and colours.
 * Safe to run again: existing rows are reused, not duplicated.
 */
class MasterDataSeeder extends Seeder
{
    /** purpose "car fuel": key => value */
    private const FUEL = ['1' => 'EV', '2' => 'PHEV', '3' => 'HEV', '4' => 'ICE'];

    /** brand => [unit type => [fuel key, colours]] */
    private const UNITS = [
        'BYD' => [
            'Atto 3' => ['1', ['Ski White', 'Surf Blue', 'Boulder Grey', 'Parkour Red']],
            'Dolphin' => ['1', ['Ski White', 'Coral Pink', 'Urban Grey', 'Surf Blue']],
            'Seal' => ['1', ['Arctic Blue', 'Atlantis Grey', 'Aurora White', 'Cosmos Black']],
            'M6' => ['1', ['Quartz Blue', 'Harbour Grey', 'Crystal White', 'Cosmos Black']],
            'Sealion 7' => ['1', ['Atlantis Grey', 'Shark Grey', 'Aurora White', 'Cosmos Black']],
        ],
        'Denza' => [
            'D9' => ['1', ['Ice White', 'Obsidian Black', 'Galaxy Grey']],
        ],
        'Wuling' => [
            'Air ev' => ['1', ['Galaxy White', 'Avocado Green', 'Lemon Yellow']],
            'BinguoEV' => ['1', ['Pristine White', 'Mint Green', 'Starry Black']],
        ],
        'Chery' => [
            'Omoda E5' => ['1', ['Polar White', 'Phantom Black', 'Steel Grey']],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::FUEL as $key => $value) {
                StandarValue::firstOrCreate(
                    ['purpose' => StandarValue::PURPOSE_CAR_FUEL, 'key' => (string) $key, 'deleted' => false],
                    ['value' => $value],
                );
            }

            foreach (self::UNITS as $brandName => $units) {
                $brand = Brand::firstOrCreate(['name' => $brandName, 'deleted' => false]);

                foreach ($units as $unitName => [$fuel, $colors]) {
                    $unit = $brand->unitTypes()->firstOrCreate(
                        ['name' => $unitName, 'deleted' => false],
                        ['type_sv' => $fuel],
                    );

                    foreach ($colors as $color) {
                        $unit->colors()->firstOrCreate(['name' => $color, 'deleted' => false]);
                    }
                }
            }
        });
    }
}
