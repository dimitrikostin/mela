<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Listing>
 */
class ListingFactory extends Factory
{
    /** Подкатегория => [варианты заголовков, мин. цена, макс. цена] */
    private const SAMPLES = [
        'kvartiry' => [['2-к квартира, 54 м², 7/16 эт.', '1-к квартира в новостройке, 38 м²', 'Студия 26 м² у метро', '3-к квартира с ремонтом, 82 м²'], 4_500_000, 18_000_000],
        'arenda-kvartir' => [['Сдам 1-к квартиру на длительный срок', 'Студия посуточно в центре', '2-к квартира, долгосрочно, без посредников'], 18_000, 75_000],
        'doma-dachi' => [['Дом 120 м² на участке 8 сот.', 'Дача у реки, 6 соток', 'Коттедж с баней и гаражом'], 1_200_000, 25_000_000],
        'avtomobili' => [['Toyota Camry 2018, 2.5 AT', 'Kia Rio 2020, один владелец', 'Lada Vesta 2021, гарантия', 'Hyundai Solaris 2017, отличное состояние', 'Volkswagen Polo 2019'], 650_000, 3_200_000],
        'zapchasti' => [['Зимняя резина R16 Nokian, комплект', 'Литые диски R17 5x114.3', 'Аккумулятор Varta 60Ah'], 2_000, 45_000],
        'telefony' => [['iPhone 13 128 ГБ, отличное состояние', 'Samsung Galaxy S23, на гарантии', 'Xiaomi Redmi Note 12, новый', 'Google Pixel 7, полный комплект'], 7_000, 85_000],
        'noutbuki' => [['MacBook Air M1 8/256', 'Игровой ноутбук ASUS TUF RTX 3060', 'Lenovo ThinkPad T14 для работы'], 25_000, 140_000],
        'tv-audio' => [['Телевизор LG 55" 4K Smart TV', 'Колонка JBL Charge 5', 'Наушники Sony WH-1000XM4'], 4_000, 70_000],
        'vakansii' => [['Требуется продавец-консультант', 'Курьер на личном авто, свободный график', 'Бариста в кофейню, обучение'], 45_000, 120_000],
        'remont' => [['Ремонт квартир под ключ', 'Сантехник, быстрый выезд', 'Электрик — любые работы'], 1_500, 30_000],
        'obuchenie' => [['Репетитор по математике, ЕГЭ/ОГЭ', 'Английский язык онлайн', 'Уроки гитары для начинающих'], 1_000, 3_500],
        'mebel' => [['Диван угловой, раскладной', 'Шкаф-купе 2 м, белый', 'Обеденный стол + 4 стула'], 3_000, 60_000],
        'bytovaya-tehnika' => [['Стиральная машина Bosch 7 кг', 'Холодильник Samsung No Frost', 'Робот-пылесос Xiaomi'], 5_000, 55_000],
        'zhenskaya' => [['Пуховик женский, р. 44', 'Платье вечернее, новое', 'Пальто шерстяное, р. 46'], 800, 15_000],
        'obuv' => [['Кроссовки Nike Air Max, р. 42', 'Зимние ботинки Ecco, р. 39', 'Туфли кожаные, р. 37'], 1_000, 12_000],
        'kolyaski' => [['Коляска 2 в 1 Cybex', 'Прогулочная коляска Yoya', 'Автокресло 0-13 кг'], 3_000, 40_000],
        'igrushki' => [['LEGO Technic, полный набор', 'Детский электромобиль', 'Конструктор магнитный, 100 дет.'], 500, 18_000],
        'sobaki' => [['Щенки лабрадора, с документами', 'Отдам собаку в добрые руки', 'Щенок корги, привит'], 0, 60_000],
        'koshki' => [['Котята британские, 2 мес.', 'Отдам котёнка, лоток знает', 'Мейн-кун, девочка'], 0, 40_000],
        'velosipedy' => [['Горный велосипед Stels 27.5"', 'Шоссейный велосипед Merida', 'Детский велосипед 16"'], 3_000, 70_000],
        'sport' => [['Гантели разборные 2×20 кг', 'Беговая дорожка, складная', 'Сноуборд с креплениями'], 1_500, 45_000],
        'muzyka' => [['Акустическая гитара Yamaha F310', 'Цифровое пианино Casio', 'Синтезатор Yamaha PSR'], 6_000, 60_000],
    ];

    public function definition(): array
    {
        $slug = array_rand(self::SAMPLES);
        [$titles, $min, $max] = self::SAMPLES[$slug];

        $priceRoll = fake()->numberBetween(1, 100);
        $price = match (true) {
            $priceRoll <= 6 => null,                 // договорная
            $min === 0 && $priceRoll <= 20 => 0,     // даром
            default => round(fake()->numberBetween(max($min, 1), $max), -2),
        };

        $bumped = fake()->dateTimeBetween('-30 days');

        return [
            'user_id' => User::factory(),
            'category_id' => fn () => Category::where('slug', $slug)->value('id'),
            'city_id' => fn () => City::inRandomOrder()->value('id'),
            'title' => fake()->randomElement($titles),
            'description' => fake('ru_RU')->realText(fake()->numberBetween(160, 600)),
            'price' => $price,
            'currency' => 'RUB',
            'condition' => fake()->randomElement(['new', 'used', 'used', null]),
            'phone' => '+7 9'.fake()->numerify('## ###-##-##'),
            'delivery' => fake()->boolean(35),
            'status' => 'active',
            'views' => fake()->numberBetween(0, 900),
            'bumped_at' => $bumped,
            'created_at' => $bumped,
        ];
    }
}
