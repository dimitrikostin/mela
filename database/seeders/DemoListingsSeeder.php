<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Company;
use App\Models\GeoCity;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Тестовые объявления, чтобы посмотреть каталог. ТОЛЬКО для локальной разработки (APP_ENV=local):
 * на боевом сервере не запускается.
 *
 *   php artisan db:seed --class=DemoListingsSeeder
 *
 * Повторный запуск пересоздаёт тестовые данные. Пользователи — @demo.mela.local, пароль demo12345.
 */
class DemoListingsSeeder extends Seeder
{
    private const DOMAIN = 'demo.mela.local';

    private const PHOTO_DIR = 'listings/demo';

    /** подкатегория => [[заголовок, цена или null, картинка, состояние], ...] */
    private const ITEMS = [
        'telefony' => [['iPhone 13, 128 ГБ, синий', 38000, 'phone', 'used'], ['Samsung Galaxy A54, как новый', 21000, 'phone', 'used'], ['Xiaomi Redmi Note 13, новый в плёнке', 17500, 'phone', 'new']],
        'noutbuki' => [['Ноутбук Lenovo IdeaPad 5, 16 ГБ', 42000, 'laptop', 'used'], ['MacBook Air M1, 8/256', 55000, 'laptop', 'used'], ['Ноутбук для учёбы ASUS, 15,6"', 19000, 'laptop', 'used']],
        'tv-audio' => [['Телевизор LG 50", Smart TV', 26000, 'tv', 'used'], ['Телевизор Haier 43", гарантия', 24000, 'tv', 'new']],
        'avtomobili' => [['Kia Rio 2019, 68 000 км', 1290000, 'car', 'used'], ['Volkswagen Polo 2017, один владелец', 980000, 'car', 'used'], ['Lada Vesta 2021, комплектация Comfort', 1150000, 'car', 'used']],
        'zapchasti' => [['Зимние шины R16, комплект', 14000, 'car', 'used']],
        'mebel' => [['Диван раскладной, велюр', 18000, 'sofa', 'used'], ['Диван угловой, 2 года', 32000, 'sofa', 'used'], ['Кресло мягкое, новое', 9500, 'sofa', 'new']],
        'bytovaya-tehnika' => [['Холодильник Atlant, двухкамерный', 15000, 'fridge', 'used'], ['Холодильник Bosch, No Frost', 29000, 'fridge', 'used']],
        'stroyka' => [['Шуруповёрт Makita с двумя АКБ', 6500, 'drill', 'used'], ['Перфоратор Bosch, кейс', 7800, 'drill', 'used']],
        'rasteniya' => [['Монстера, высота 1 м', 2500, 'plant', null], ['Фикус в горшке', 1200, 'plant', null]],
        'zhenskaya' => [['Платье вечернее, размер 44', 3500, 'dress', 'used'], ['Платье летнее, новое с биркой', 2200, 'dress', 'new']],
        'obuv' => [['Кроссовки, размер 42', 3900, 'shoes', 'used'], ['Кеды новые, размер 38', 2500, 'shoes', 'new']],
        'kolyaski' => [['Коляска 2 в 1, после одного ребёнка', 12000, 'stroller', 'used'], ['Прогулочная коляска, лёгкая', 6500, 'stroller', 'used']],
        'igrushki' => [['Плюшевый медведь, 60 см', 900, 'bear', 'new'], ['Мягкие игрушки пакетом', 700, 'bear', 'used']],
        'sobaki' => [['Щенки корги, привиты', 45000, 'dog', null], ['Отдам щенка в добрые руки', 0, 'dog', null]],
        'koshki' => [['Котята британцы, 2 месяца', 8000, 'bear', null]],
        'velosipedy' => [['Велосипед горный, 21 скорость', 14500, 'bike', 'used'], ['Детский велосипед 20"', 5000, 'bike', 'used'], ['Городской велосипед с корзиной', 11000, 'bike', 'new']],
        'muzyka' => [['Акустическая гитара Yamaha F310', 9000, 'guitar', 'used'], ['Гитара для начинающих с чехлом', 5500, 'guitar', 'used']],
        'knigi' => [['Книги по программированию, 6 шт.', 3000, 'books', 'used'], ['Детские книги пакетом', 1000, 'books', 'used'], ['Собрание сочинений Чехова', 4500, 'books', 'used']],
        'remont' => [['Мелкий ремонт по дому, сборка мебели', null, 'drill', null], ['Укладка плитки и ламината', null, 'drill', null]],
        'perevozki' => [['Грузоперевозки по городу, Газель', null, 'car', null]],
    ];

    private array $photos = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'development'])) {
            $this->command?->error('Тестовые объявления создаются только при APP_ENV=local. На боевом сервере вымышленные объявления не размещаем.');

            return;
        }

        mt_srand(2026);
        $this->cleanup();
        $this->copyPhotos();

        $cities = GeoCity::whereIn('name', ['Владимир', 'Ковров', 'Муром', 'Москва', 'Иваново'])->get()->values();
        if ($cities->isEmpty()) {
            $this->command?->error('В справочнике нет городов. Сначала: php artisan db:seed --class=GeoSeeder');

            return;
        }
        $cats = Category::whereNotNull('parent_id')->get()->keyBy('slug');
        if ($cats->isEmpty()) {
            $this->command?->error('Нет категорий. Сначала: php artisan db:seed --class=CategorySeeder');

            return;
        }

        $owners = collect(['Анна Смирнова', 'Игорь Петров', 'Ольга Кузнецова', 'Сергей Волков', 'Марина Соколова', 'Дмитрий Новиков', 'Елена Морозова'])
            ->map(fn ($name, $i) => $this->user($name, 'user'.($i + 1), User::ROLE_CUSTOMER));
        $shop = $this->shop();

        $n = 0;
        foreach (self::ITEMS as $slug => $items) {
            $cat = $cats->get($slug);
            if (! $cat) {
                continue;
            }
            foreach ($items as $i => [$title, $price, $pic, $cond]) {
                $isShop = $cond === 'new' && $n % 2 === 0;
                $user = $isShop ? $shop->user : $owners[$n % $owners->count()];
                $l = Listing::create([
                    'user_id' => $user->id,
                    'company_id' => $isShop ? $shop->id : null,
                    'category_id' => $cat->id,
                    'geo_city_id' => $cities[$n % $cities->count()]->id,
                    'title' => $title,
                    'description' => $this->text($title, $cond, $price === null),
                    'price' => $price,
                    'old_price' => $price && $n % 6 === 0 ? (int) (round($price * 1.15 / 100) * 100) : null,
                    'condition' => $cond,
                    'delivery' => $n % 3 === 0,
                    'status' => 'published',
                    'is_free' => true,
                    'published_at' => now()->subHours(mt_rand(1, 24 * 20)),
                    'expires_at' => now()->addDays(30),
                    'views' => mt_rand(2, 380),
                ]);
                foreach (array_unique([$pic.'-1', $pic.'-'.mt_rand(1, 2)]) as $k => $name) {
                    if (isset($this->photos[$name])) {
                        $l->photos()->create(['path' => $this->photos[$name][0], 'thumb_path' => $this->photos[$name][1], 'sort' => $k]);
                    }
                }
                $n++;
            }
        }

        $this->command?->info("Создано тестовых объявлений: {$n}. Вход: user1@".self::DOMAIN.' / demo12345 (магазин: shop1@'.self::DOMAIN.').');
    }

    private function cleanup(): void
    {
        $ids = User::withTrashed()->where('email', 'like', '%@'.self::DOMAIN)->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }
        Listing::withTrashed()->whereIn('user_id', $ids)->forceDelete();
        Company::withTrashed()->whereIn('user_id', $ids)->forceDelete();
        DB::table('favorites')->whereIn('user_id', $ids)->delete();
        User::withTrashed()->whereIn('id', $ids)->forceDelete();
    }

    private function copyPhotos(): void
    {
        $disk = Storage::disk(config('slonj.media.disk'));
        foreach (glob(database_path('data/demo-photos/*-t.jpg')) as $thumb) {
            $name = basename($thumb, '-t.jpg');
            $to = self::PHOTO_DIR.'/'.$name.'.jpg';
            $toThumb = self::PHOTO_DIR.'/'.$name.'-t.jpg';
            if (! $disk->exists($to)) {
                $disk->put($to, file_get_contents(dirname($thumb).'/'.$name.'.jpg'));
            }
            if (! $disk->exists($toThumb)) {
                $disk->put($toThumb, file_get_contents($thumb));
            }
            $this->photos[$name] = [$to, $toThumb];
        }
    }

    private function user(string $name, string $login, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $login.'@'.self::DOMAIN,
            'password' => Hash::make('demo12345'),
            'role' => $role,
            'email_verified_at' => now(),
            'consent_at' => now(),
            'consent_version' => (string) config('slonj.consent_version', '1'),
        ]);
    }

    private function shop(): Company
    {
        $u = $this->user('Менеджер магазина «Всё для дома»', 'shop1', User::ROLE_COMPANY);

        return Company::create([
            'user_id' => $u->id,
            'company_type_id' => DB::table('company_types')->where('code', 'ip')->value('id'),
            'industry_id' => DB::table('industries')->orderByDesc('sort')->value('id'),
            'name' => 'Всё для дома',
            'inn' => '332800012345', // 12 цифр, вымышленный
            'city' => 'Владимир',
            'description' => 'Новые товары для дома, техника и детские вещи. Доставка по городу.',
            'contact_email' => $u->email,
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);
    }

    private function text(string $title, ?string $cond, bool $service): string
    {
        if ($service) {
            return "{$title}. Работаю аккуратно, свой инструмент. Выезд в день обращения, оплата по факту.\n\nНапишите в чате, что нужно сделать, — отвечу и назову цену.";
        }
        $a = $cond === 'new' ? 'Новое, не пользовались. Есть упаковка и документы.' : 'В хорошем состоянии, всё работает. Небольшие следы использования, видно на фото.';
        $b = ['Самовывоз или встреча в центре.', 'Могу отправить доставкой, упакую аккуратно.', 'Торг уместен при осмотре.'][mt_rand(0, 2)];

        return "{$title}. {$a}\n\n{$b} Пишите в чате на сайте.";
    }
}
