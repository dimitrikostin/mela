<?php

namespace App\LoadTest;

use App\Models\Company;
use App\Models\CompanyType;
use App\Models\ExecutorProfile;
use App\Models\ExecutorService;
use App\Models\GeoCity;
use App\Models\Industry;
use App\Models\JobCategory;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Создаёт тестовых пользователей и данные. Всё помечено доменом из config('loadtest.domain'), удаляется командой loadtest:purge. */
class Seeder
{
    private array $firstNames = ['Алексей', 'Мария', 'Дмитрий', 'Анна', 'Сергей', 'Елена', 'Иван', 'Ольга', 'Андрей', 'Наталья', 'Павел', 'Татьяна'];
    private array $skills = ['Ремонт квартир', 'Сантехник', 'Электрик', 'Натяжные потолки', 'Покраска стен', 'Сборка мебели', 'Уборка помещений', 'Грузоперевозки', 'Дизайн интерьера', 'Репетитор', 'Фотограф', 'Веб-разработка', 'Бухгалтерские услуги', 'Маникюр', 'Клининг после ремонта'];
    private array $jobs = ['Менеджер по продажам', 'Бухгалтер', 'Курьер', 'Продавец-консультант', 'Разработчик', 'Администратор', 'Водитель', 'Маркетолог', 'Оператор call-центра', 'Кладовщик'];

    public function __construct(private string $password) {}

    public static function emailFor(string $kind, int $n): string
    {
        return sprintf('%s%04d@%s', $kind, $n, config('loadtest.domain'));
    }

    /** @return array<int,array{email:string,password:string,role:string}> */
    public function run(int $customers, int $executors, int $companies, ?callable $progress = null): array
    {
        $hash = Hash::make($this->password);
        $leafCats = ServiceCategory::whereNotNull('parent_id')->where('is_active', true)->pluck('id')->all();
        $cities = GeoCity::pluck('id')->all();
        $jobCats = JobCategory::pluck('id')->all();
        $ctype = CompanyType::value('id');
        $industry = Industry::value('id');
        abort_if(! $leafCats || ! $cities || ! $jobCats || ! $ctype || ! $industry, 1, 'Справочники пусты: выполните php artisan db:seed.');

        $startN = (int) DB::table('users')->where('email', 'like', '%@'.config('loadtest.domain'))->count() + 1;
        $rows = [];
        $pick = fn (array $a) => $a[array_rand($a)];
        $inn = fn (int $n, int $len) => '77'.str_pad((string) $n, $len - 2, '0', STR_PAD_LEFT);

        $mk = function (string $kind, int $n, string $role) use ($hash, &$rows, $cities, $pick) {
            $email = self::emailFor($kind, $n);
            $u = new User(['name' => $pick($this->firstNames).' Тестов'.$n, 'email' => $email, 'role' => $role,
                'email_verified_at' => now(), 'consent_at' => now(), 'consent_version' => config('slonj.consent_version')]);
            $u->forceFill(['password' => $hash, 'city_id' => $pick($cities)])->save();
            $rows[] = ['email' => $email, 'password' => $this->password, 'role' => $kind];

            return $u;
        };

        for ($i = 0; $i < $customers; $i++) {
            $n = $startN + $i;
            $u = $mk('c', $n, User::ROLE_CUSTOMER);

            for ($r = 0; $r < random_int(1, 2); $r++) {
                $title = $pick($this->skills).' — '.$pick(['срочно', 'недорого', 'на выходных', 'под ключ']);
                ServiceRequest::create([
                    'customer_id' => $u->id, 'service_category_id' => $pick($leafCats), 'title' => $title,
                    'description' => 'Нужно выполнить работу: '.mb_strtolower($title).'. Подробности обсудим в чате, объём небольшой, оплата по договорённости.',
                    'budget_kopecks' => random_int(10, 150) * 100000, 'city_id' => $pick($cities), 'is_remote' => false,
                    'status' => 'open', 'expires_at' => now()->addDays(random_int(5, 21)),
                ]);
            }
            $progress && $progress('c', $i + 1, $customers);
        }

        for ($i = 0; $i < $executors; $i++) {
            $n = $startN + $i;
            $u = $mk('e', $n, User::ROLE_CUSTOMER);
            $skill = $pick($this->skills);
            $p = ExecutorProfile::create([
                'user_id' => $u->id, 'legal_form' => 'selfemployed', 'display_name' => $skill.' '.$u->name, 'inn' => $inn($n, 12),
                'city_id' => $u->city_id, 'city' => GeoCity::find($u->city_id)?->name, 'about' => 'Тестовый исполнитель для нагрузочного теста.',
                'experience_years' => random_int(1, 20), 'status' => 'approved', 'moderated_at' => now(),
            ]);
            $p->forceFill(['slug' => Str::slug($skill).'-'.substr($p->id, -8)])->save();

            for ($s = 0; $s < random_int(1, 3); $s++) {
                $svc = ExecutorService::create([
                    'executor_profile_id' => $p->id, 'service_category_id' => $pick($leafCats), 'title' => $pick($this->skills).', тест '.$n.'-'.$s,
                    'description' => 'Выполняю работы качественно и в срок. Тестовая услуга для нагрузочного тестирования сайта.',
                    'price_from_kopecks' => random_int(5, 80) * 10000, 'price_unit' => 'job',
                ]);
                $svc->forceFill([
                    'slug' => Str::slug($svc->title).'-'.substr($svc->id, -8), 'moderation_status' => 'approved',
                    'paid_until' => now()->addMonths(2), 'first_published_at' => now(), 'top_at' => now(), 'listed_at' => now(),
                ])->save();
            }
            $progress && $progress('e', $i + 1, $executors);
        }

        for ($i = 0; $i < $companies; $i++) {
            $n = $startN + $i;
            $u = $mk('k', $n, User::ROLE_COMPANY);
            $co = Company::create([
                'user_id' => $u->id, 'company_type_id' => $ctype, 'industry_id' => $industry, 'name' => 'ООО «Тест '.$n.'»',
                'inn' => $inn($n + 500000, 10), 'contact_email' => $u->email, 'verification_status' => 'approved', 'verified_at' => now(),
            ]);

            for ($v = 0; $v < random_int(2, 5); $v++) {
                $t = $pick($this->jobs).' (тест '.$n.'-'.$v.')';
                Vacancy::create([
                    'company_id' => $co->id, 'job_category_id' => $pick($jobCats), 'title' => $t,
                    'description' => 'Тестовая вакансия для нагрузочного тестирования. Обязанности, требования и условия описаны на сайте работодателя.',
                    'salary_from' => random_int(40, 90) * 1000, 'salary_to' => random_int(100, 200) * 1000,
                    'employment_type' => 'full_time', 'work_format' => 'remote', 'external_url' => 'https://example.com/vacancy/'.$n.'-'.$v,
                    'status' => 'approved', 'published_at' => now(), 'expires_at' => now()->addDays(21),
                ]);
            }
            $progress && $progress('k', $i + 1, $companies);
        }

        return $rows;
    }

    /** Удаляет всех тестовых пользователей (и связанные данные по каскаду). Возвращает число удалённых. */
    public static function purge(): int
    {
        $n = 0;
        User::where('email', 'like', '%@'.config('loadtest.domain'))->orderBy('id')->chunkById(100, function ($users) use (&$n) {
            foreach ($users as $u) {
                $u->forceDelete();
                $n++;
            }
        });

        return $n;
    }
}
