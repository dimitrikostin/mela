<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Загружает список категорий из database/data/service_categories.php. Повторный запуск ничего не дублирует и не затирает правки админа. */
class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/service_categories.php');

        foreach (array_keys($data) as $i => $name) {
            $parent = ServiceCategory::firstOrCreate(
                ['parent_id' => null, 'name' => $name],
                ['slug' => $this->slug($name), 'sort' => ($i + 1) * 10]
            );

            foreach (array_values($data[$name]) as $j => $sub) {
                ServiceCategory::firstOrCreate(
                    ['parent_id' => $parent->id, 'name' => $sub],
                    ['slug' => $this->slug($sub, $parent->slug), 'sort' => ($j + 1) * 10]
                );
            }
        }
    }

    private function slug(string $name, ?string $parentSlug = null): string
    {
        $slug = Str::slug($name) ?: 'cat';

        if (ServiceCategory::where('slug', $slug)->exists()) {
            $slug = ($parentSlug ? $parentSlug.'-' : '').$slug;
        }

        $base = $slug;
        $n = 2;
        while (ServiceCategory::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
