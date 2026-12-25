<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /** slug => [название, иконка, [slug => название подкатегории]] */
    public const CATEGORIES = [
        'nedvizhimost' => ['Недвижимость', '🏠', [
            'kvartiry' => 'Квартиры', 'arenda-kvartir' => 'Аренда квартир', 'doma-dachi' => 'Дома и дачи',
            'komnaty' => 'Комнаты', 'kommercheskaya' => 'Коммерческая',
        ]],
        'transport' => ['Транспорт', '🚗', [
            'avtomobili' => 'Автомобили', 'mototsikly' => 'Мотоциклы', 'zapchasti' => 'Запчасти и шины',
            'vodnyy-transport' => 'Водный транспорт',
        ]],
        'elektronika' => ['Электроника', '📱', [
            'telefony' => 'Телефоны', 'noutbuki' => 'Ноутбуки', 'kompyutery' => 'Компьютеры',
            'tv-audio' => 'ТВ и аудио', 'foto' => 'Фото и видео',
        ]],
        'rabota' => ['Работа', '💼', ['vakansii' => 'Вакансии', 'rezyume' => 'Резюме']],
        'uslugi' => ['Услуги', '🛠️', [
            'remont' => 'Ремонт и отделка', 'obuchenie' => 'Обучение', 'krasota' => 'Красота',
            'perevozki' => 'Перевозки',
        ]],
        'dlya-doma' => ['Для дома и дачи', '🛋️', [
            'mebel' => 'Мебель', 'bytovaya-tehnika' => 'Бытовая техника', 'stroyka' => 'Стройматериалы',
            'rasteniya' => 'Растения',
        ]],
        'odezhda' => ['Одежда и обувь', '👗', [
            'zhenskaya' => 'Женская одежда', 'muzhskaya' => 'Мужская одежда', 'obuv' => 'Обувь',
            'aksessuary' => 'Аксессуары',
        ]],
        'detskie' => ['Детские товары', '🧸', [
            'kolyaski' => 'Коляски', 'igrushki' => 'Игрушки', 'detskaya-odezhda' => 'Детская одежда',
        ]],
        'zhivotnye' => ['Животные', '🐾', [
            'sobaki' => 'Собаки', 'koshki' => 'Кошки', 'tovary-dlya-zhivotnyh' => 'Товары для животных',
        ]],
        'hobbi' => ['Хобби и отдых', '⚽', [
            'sport' => 'Спорт и фитнес', 'velosipedy' => 'Велосипеды', 'muzyka' => 'Музыкальные инструменты',
            'knigi' => 'Книги и журналы',
        ]],
    ];

    /** Популярные города (fias_id и регион DaData допишет сама при первом совпадении) */
    public const CITIES = [
        'moskva' => 'Москва', 'sankt-peterburg' => 'Санкт-Петербург', 'krasnodar' => 'Краснодар',
        'novosibirsk' => 'Новосибирск', 'ekaterinburg' => 'Екатеринбург', 'kazan' => 'Казань',
        'nizhniy-novgorod' => 'Нижний Новгород', 'sochi' => 'Сочи', 'rostov-na-donu' => 'Ростов-на-Дону',
        'samara' => 'Самара', 'chelyabinsk' => 'Челябинск', 'ufa' => 'Уфа', 'krasnoyarsk' => 'Красноярск',
        'perm' => 'Пермь', 'voronezh' => 'Воронеж', 'volgograd' => 'Волгоград', 'kaliningrad' => 'Калининград',
        'vladivostok' => 'Владивосток',
    ];

    public function run(): void
    {
        $sort = 10;
        foreach (self::CITIES as $slug => $name) {
            City::updateOrCreate(['slug' => $slug], ['name' => $name, 'is_popular' => true, 'sort' => $sort += 10]);
        }

        // Краснодар из примера в задаче — с известным ФИАС
        City::where('slug', 'krasnodar')->update([
            'fias_id' => '7dfa745e-aa19-4688-b121-b655c11e482f',
            'kladr_id' => '2300000100000',
            'region' => 'Краснодарский край',
        ]);

        $sort = 0;
        foreach (self::CATEGORIES as $slug => [$name, $icon, $children]) {
            $root = Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'icon' => $icon, 'sort' => $sort += 10, 'parent_id' => null]);
            $i = 0;
            foreach ($children as $cSlug => $cName) {
                Category::updateOrCreate(['slug' => $cSlug], ['name' => $cName, 'parent_id' => $root->id, 'sort' => $i += 10]);
            }
        }
    }
}
