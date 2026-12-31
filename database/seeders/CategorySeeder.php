<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Разделы и подкатегории мена.рф. Недвижимость и работа — на квартье.рф и slonj.ru, здесь их нет. */
class CategorySeeder extends Seeder
{
    public const TREE = [
        'transport' => ['Транспорт', 'car', [
            'avtomobili' => 'Автомобили', 'mototsikly' => 'Мотоциклы', 'zapchasti' => 'Запчасти и шины', 'vodnyy-transport' => 'Водный транспорт',
        ]],
        'elektronika' => ['Электроника', 'phone', [
            'telefony' => 'Телефоны', 'noutbuki' => 'Ноутбуки', 'kompyutery' => 'Компьютеры', 'tv-audio' => 'ТВ и аудио', 'foto' => 'Фото и видео',
        ]],
        'dlya-doma' => ['Для дома и дачи', 'sofa', [
            'mebel' => 'Мебель', 'bytovaya-tehnika' => 'Бытовая техника', 'stroyka' => 'Стройматериалы', 'rasteniya' => 'Растения',
        ]],
        'odezhda' => ['Одежда и обувь', 'shirt', [
            'zhenskaya' => 'Женская одежда', 'muzhskaya' => 'Мужская одежда', 'obuv' => 'Обувь', 'aksessuary' => 'Аксессуары',
        ]],
        'detskie' => ['Детские товары', 'toy', [
            'kolyaski' => 'Коляски', 'igrushki' => 'Игрушки', 'detskaya-odezhda' => 'Детская одежда',
        ]],
        'zhivotnye' => ['Животные', 'paw', [
            'sobaki' => 'Собаки', 'koshki' => 'Кошки', 'tovary-dlya-zhivotnyh' => 'Товары для животных',
        ]],
        'hobbi' => ['Хобби и отдых', 'ball', [
            'sport' => 'Спорт и фитнес', 'velosipedy' => 'Велосипеды', 'muzyka' => 'Музыкальные инструменты', 'knigi' => 'Книги и журналы',
        ]],
        'uslugi' => ['Услуги', 'tools', [
            'remont' => 'Ремонт и отделка', 'obuchenie' => 'Обучение', 'krasota' => 'Красота', 'perevozki' => 'Перевозки',
        ]],
    ];

    public function run(): void
    {
        $s = 0;
        foreach (self::TREE as $slug => [$name, $icon, $children]) {
            $id = $this->upsert($slug, ['name' => $name, 'icon' => $icon, 'sort' => $s += 10, 'parent_id' => null]);
            $i = 0;
            foreach ($children as $cSlug => $cName) {
                $this->upsert($cSlug, ['name' => $cName, 'parent_id' => $id, 'sort' => $i += 10]);
            }
        }
    }

    private function upsert(string $slug, array $data): string
    {
        $id = DB::table('categories')->where('slug', $slug)->value('id');
        if ($id) {
            DB::table('categories')->where('id', $id)->update($data + ['updated_at' => now()]);

            return $id;
        }
        $id = strtolower((string) Str::ulid());
        DB::table('categories')->insert($data + ['id' => $id, 'slug' => $slug, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }
}
