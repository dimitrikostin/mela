<?php

namespace App\LoadTest;

use App\Http\Controllers\Controller as Base;
use App\Models\Conversation;
use App\Models\ExecutorService;
use App\Models\GeoCity;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\ChatService;
use App\Services\RequestService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Эндпоинты для симулятора нагрузки (/_lt/*). Действуют только от имени тестовых пользователей и только через реальные сервисы сайта.
 * Бизнес-отказы (лимиты, «заявка закрыта») возвращаются как 422 {ok:false}: это штатное поведение, а не ошибка сервера.
 */
class Controller extends Base
{
    private function testUser(?User $u): User
    {
        abort_unless($u && str_ends_with((string) $u->email, '@'.config('loadtest.domain')), 403);

        return $u;
    }

    public function login(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->input('email')));
        $user = User::where('email', $email)->first();
        // причина отказа понятным текстом: симулятор показывает её в журнале
        if (! $user || ! str_ends_with((string) $user->email, '@'.config('loadtest.domain'))) {
            return response()->json(['ok' => false, 'error' => $user ? 'не тестовый пользователь' : 'нет такого пользователя: '.$email.' (файл логинов не от этого запуска loadtest:seed?)'], 403);
        }
        Auth::login($user);
        $request->session()->regenerate();
        // тестовому пользователю код из письма не нужен: иначе при включённой 2FA все действия получают 401
        app(\App\Services\TwoFactorService::class)->markPassed($user);

        return response()->json(['ok' => true, 'csrf' => csrf_token(), 'id' => $user->id]);
    }

    public function act(Request $request, string $action, RequestService $requests, ChatService $chat)
    {
        $user = $this->testUser($request->user());

        try {
            return response()->json(['ok' => true] + $this->{'do'.Str::studly(str_replace('.', '_', $action))}($user, $request, $requests, $chat));
        } catch (DomainException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException|\BadMethodCallException $e) {
            return response()->json(['ok' => false, 'error' => 'нет подходящих данных'], 422);
        }
    }

    private function doRequestCreate(User $u, Request $r, RequestService $svc, ChatService $chat): array
    {
        $cat = ServiceCategory::whereNotNull('parent_id')->where('is_active', true)->inRandomOrder()->firstOrFail();
        $req = $svc->create($u, [
            'category' => $cat->id, 'title' => (string) $r->input('title', 'Нужна помощь по задаче'), 'description' => (string) $r->input('text', 'Подробное описание задачи для нагрузочного теста сайта, подробности в чате.'),
            'budget' => random_int(5, 90) * 100000, 'city_id' => GeoCity::inRandomOrder()->value('id'), 'is_remote' => false,
        ]);

        return ['id' => $req->id];
    }

    private function doRequestRespond(User $u, Request $r, RequestService $svc, ChatService $chat): array
    {
        $req = ServiceRequest::onBoard()->where('customer_id', '!=', $u->id)->inRandomOrder()->firstOrFail();
        $resp = $svc->respond($u, $req, (string) $r->input('text', 'Здравствуйте! Готов взяться за вашу задачу, напишите детали.'), random_int(5, 80) * 100000);

        return ['id' => $resp->id];
    }

    private function doChatSend(User $u, Request $r, RequestService $svc, ChatService $chat): array
    {
        $text = (string) $r->input('text', 'Здравствуйте! Подскажите, когда сможете приступить?');

        // заказчик начинает новую беседу с исполнителем; иначе отвечает в существующей
        if ($u->isCustomer() && ! $u->executorProfile && random_int(0, 1)) {
            $service = ExecutorService::published()->inRandomOrder()->firstOrFail();
            $conv = $chat->start($u, $service);
        } else {
            $conv = Conversation::where(fn ($q) => $q->where('customer_id', $u->id)->orWhere('executor_user_id', $u->id))->inRandomOrder()->firstOrFail();
        }

        return ['id' => $chat->send($conv, $u, $text)->id];
    }

    private function doVacancyCreate(User $u, Request $r, RequestService $svc, ChatService $chat): array
    {
        $company = $u->company;
        abort_unless($company && $company->verification_status === 'approved', 422);
        $v = Vacancy::create([
            'company_id' => $company->id, 'job_category_id' => \App\Models\JobCategory::inRandomOrder()->value('id'),
            'title' => (string) $r->input('title', 'Тестовая вакансия').' '.Str::random(4), 'description' => 'Тестовая вакансия для нагрузочного теста, подробности у работодателя.',
            'salary_from' => 50000, 'salary_to' => 120000, 'employment_type' => 'full_time', 'work_format' => 'remote',
            'external_url' => 'https://example.com/v/'.Str::random(6), 'status' => 'approved', 'published_at' => now(), 'expires_at' => now()->addDays(21),
        ]);

        return ['id' => $v->id];
    }

    private function doServiceCreate(User $u, Request $r, RequestService $svc, ChatService $chat): array
    {
        $p = $u->executorProfile;
        abort_unless($p, 422);
        $s = ExecutorService::create([
            'executor_profile_id' => $p->id, 'service_category_id' => ServiceCategory::whereNotNull('parent_id')->inRandomOrder()->value('id'),
            'title' => (string) $r->input('title', 'Тестовая услуга').' '.Str::random(4), 'description' => 'Тестовая услуга для нагрузочного теста сайта.',
            'price_from_kopecks' => random_int(5, 80) * 10000, 'price_unit' => 'job',
        ]);
        $s->forceFill(['slug' => Str::slug($s->title).'-'.substr($s->id, -8), 'moderation_status' => 'approved', 'paid_until' => now()->addMonth(), 'first_published_at' => now(), 'top_at' => now(), 'listed_at' => now()])->save();

        return ['id' => $s->id];
    }

    /** Случайные реальные адреса страниц для просмотра: чтобы симулятор открывал существующие объявления. */
    public function targets()
    {
        return response()->json([
            'vacancies' => Vacancy::published()->inRandomOrder()->limit(30)->pluck('slug'),
            'services' => ExecutorService::published()->inRandomOrder()->limit(30)->pluck('slug'),
            'requests' => ServiceRequest::onBoard()->inRandomOrder()->limit(30)->pluck('id'),
            'executors' => \App\Models\ExecutorProfile::where('status', 'approved')->inRandomOrder()->limit(20)->pluck('id'),
            'cities' => GeoCity::inRandomOrder()->limit(20)->pluck('id'),
            'favorite_targets' => [
                'vacancy' => Vacancy::published()->inRandomOrder()->limit(20)->pluck('id'),
                'service' => ExecutorService::published()->inRandomOrder()->limit(20)->pluck('id'),
                'request' => ServiceRequest::onBoard()->inRandomOrder()->limit(20)->pluck('id'),
            ],
        ]);
    }

    /** Нагрузка на сервер сайта: процессор, память, диск, load average, соединения с базой. Только Linux; чего нет, то null. */
    public function metrics()
    {
        $cpu = null;
        $a = $this->cpuTimes();
        if ($a) {
            usleep(300000);
            $b = $this->cpuTimes();
            if ($b && $b[0] - $a[0] > 0) {
                $cpu = round(100 * (1 - ($b[1] - $a[1]) / ($b[0] - $a[0])), 1);
            }
        }

        $mem = null;
        if (is_readable('/proc/meminfo')) {
            $m = [];
            foreach (file('/proc/meminfo') as $line) {
                if (preg_match('/^(\w+):\s+(\d+)/', $line, $x)) {
                    $m[$x[1]] = (int) $x[2];
                }
            }
            if (! empty($m['MemTotal'])) {
                $avail = $m['MemAvailable'] ?? (($m['MemFree'] ?? 0) + ($m['Buffers'] ?? 0) + ($m['Cached'] ?? 0));
                $mem = ['total_mb' => round($m['MemTotal'] / 1024), 'used_mb' => round(($m['MemTotal'] - $avail) / 1024), 'pct' => round(100 * ($m['MemTotal'] - $avail) / $m['MemTotal'], 1)];
            }
        }

        $dt = @disk_total_space(base_path());
        $df = @disk_free_space(base_path());
        $disk = $dt ? ['total_gb' => round($dt / 1073741824, 1), 'used_gb' => round(($dt - $df) / 1073741824, 1), 'pct' => round(100 * ($dt - $df) / $dt, 1)] : null;

        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : null;

        $db = null;
        try {
            $db = (int) \Illuminate\Support\Facades\DB::selectOne('select count(*) as c from pg_stat_activity where datname = current_database()')->c;
        } catch (\Throwable) {
        }

        return response()->json(['cpu' => $cpu, 'cores' => (int) (is_readable('/proc/cpuinfo') ? preg_match_all('/^processor\s*:/m', (string) file_get_contents('/proc/cpuinfo')) : 0),
            'mem' => $mem, 'disk' => $disk, 'load' => $load ? array_map(fn ($v) => round($v, 2), $load) : null, 'db_connections' => $db, 'time' => now()->toIso8601String()]);
    }

    /** @return array{0:int,1:int}|null [всего, простой] */
    private function cpuTimes(): ?array
    {
        if (! is_readable('/proc/stat')) {
            return null;
        }
        $line = strtok((string) file_get_contents('/proc/stat'), "\n");
        $p = preg_split('/\s+/', trim((string) $line));
        if (($p[0] ?? '') !== 'cpu') {
            return null;
        }
        $v = array_map('intval', array_slice($p, 1));

        return [array_sum($v), ($v[3] ?? 0) + ($v[4] ?? 0)];
    }

    /** Исключения, которые сайт записал в журнал ошибок за время теста (после метки since). */
    public function errors(Request $request)
    {
        $since = \Illuminate\Support\Carbon::parse((string) $request->query('since', now()->subHour()->toIso8601String()));

        return response()->json(\App\Models\ErrorReport::where('last_seen_at', '>=', $since)->orderByDesc('last_seen_at')->limit(60)
            ->get(['exception', 'message', 'path', 'method', 'file', 'line', 'occurrences', 'last_seen_at'])
            ->map(fn ($e) => ['exception' => class_basename($e->exception), 'message' => \Illuminate\Support\Str::limit((string) $e->message, 300), 'path' => $e->path, 'method' => $e->method,
                'where' => basename((string) $e->file).':'.$e->line, 'n' => $e->occurrences, 'at' => $e->last_seen_at?->toIso8601String()]));
    }
}
