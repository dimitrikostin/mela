<?php

namespace Database\Seeders;

use App\Models\GeoCity;
use App\Models\GeoRegion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Регионы и города из database/data/geo.php. Повторный запуск ничего не дублирует. */
class GeoSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/geo.php');

        foreach ($data['regions'] as $regionName => $cities) {
            $zone = $data['zones'][$regionName] ?? Str::slug($regionName);
            $region = GeoRegion::updateOrCreate(['name' => $regionName], ['zone' => $zone]);

            foreach (array_values($cities) as $i => $city) {
                GeoCity::updateOrCreate(
                    ['geo_region_id' => $region->id, 'name' => $city],
                    ['is_center' => $i === 0, 'sort' => $i],
                );
            }
        }
    }
}
