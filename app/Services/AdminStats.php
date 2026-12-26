<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\PdIncident;
use App\Models\PublicationCredit;
use App\Models\SiteVisit;
use App\Models\Vacancy;
use App\Models\VacancyBoost;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Данные для графиков главной страницы админки и сводки по сущностям. */
class AdminStats
{
    /** Диапазон => [минут всего, минут в одной точке, подпись] */
    public const RANGES = [
        'hour' => [60, 2, 'Час'],
        '4h' => [240, 10, '4 часа'],
        '12h' => [720, 30, '12 часов'],
        'day' => [1440, 60, 'День'],
        'week' => [10080, 360, 'Неделя'],
        'month' => [43200, 1440, 'Месяц'],
        'year' => [525600, 10080, 'Год'],
    ];

    /** @return array{labels:string[], buckets:array<int,array{0:Carbon,1:Carbon}>} */
    private function buckets(string $range): array
    {
        [$total, $step] = self::RANGES[$range] ?? self::RANGES['day'];
        $end = now();
        $n = (int) ceil($total / $step);
        $buckets = [];
        $labels = [];

        for ($i = $n - 1; $i >= 0; $i--) {
            $to = $end->copy()->subMinutes($i * $step);
            $from = $to->copy()->subMinutes($step);
            $buckets[] = [$from, $to];
            $labels[] = $step >= 1440 ? $to->format('d.m') : ($total > 1440 ? $to->format('d.m H:i') : $to->format('H:i'));
        }

        return ['labels' => $labels, 'buckets' => $buckets];
    }

    /** Посетители: все, из них зарегистрированные, компании, исполнители, заказчики (по визитам). */
    public function visitors(string $range): array
    {
        $b = $this->buckets($range);
        $since = $b['buckets'][0][0];
        $rows = SiteVisit::people()->where('started_at', '>=', $since)
            ->leftJoin('users', 'users.id', '=', 'site_visits.user_id')
            ->get(['site_visits.started_at', 'site_visits.user_id', 'users.role']);

        $out = ['all' => [], 'registered' => [], 'company' => [], 'executor' => [], 'customer' => []];

        foreach ($b['buckets'] as [$from, $to]) {
            $in = $rows->filter(fn ($r) => $r->started_at->gte($from) && $r->started_at->lt($to));
            $out['all'][] = $in->count();
            $out['registered'][] = $in->whereNotNull('user_id')->count();
            $out['company'][] = $in->where('role', 'company')->count();
            $out['executor'][] = $in->where('role', 'executor')->count();
            $out['customer'][] = $in->where('role', 'customer')->count();
        }

        return ['labels' => $b['labels']] + $out;
    }

    /** Активные вакансии на конец каждой точки: всего, платные, продвигаемые. */
    public function listings(string $range): array
    {
        $b = $this->buckets($range);
        $since = $b['buckets'][0][0];

        $vacs = Vacancy::where('status', 'approved')->whereNotNull('published_at')->where('expires_at', '>', $since)
            ->get(['id', 'published_at', 'expires_at', 'paid_credit_id']);

        $paidIds = PublicationCredit::whereNotNull('payment_id')->whereIn('id', $vacs->pluck('paid_credit_id')->filter()->unique())->pluck('id')->flip();
        $boosts = VacancyBoost::where('ends_at', '>', $since)->get(['vacancy_id', 'starts_at', 'ends_at', 'stopped_at']);
        $out = ['total' => [], 'paid' => [], 'promoted' => []];

        foreach ($b['buckets'] as [, $at]) {
            $act = $vacs->filter(fn ($v) => $v->published_at->lte($at) && $v->expires_at->gt($at));
            $out['total'][] = $act->count();
            $out['paid'][] = $act->filter(fn ($v) => $v->paid_credit_id && isset($paidIds[$v->paid_credit_id]))->count();
            $ids = $boosts->filter(fn ($x) => $x->starts_at->lte($at) && $x->ends_at->gt($at) && (! $x->stopped_at || $x->stopped_at->gt($at)))->pluck('vacancy_id')->unique();
            $out['promoted'][] = $act->whereIn('id', $ids)->count();
        }

        return ['labels' => $b['labels']] + $out;
    }

    /** Посетители на сайте: сколько визитов было активно в течение точки. */
    public function online(string $range): array
    {
        $b = $this->buckets($range);
        $since = $b['buckets'][0][0];
        $rows = SiteVisit::people()->where('last_seen_at', '>=', $since)->get(['started_at', 'last_seen_at']);
        $out = ['online' => []];

        foreach ($b['buckets'] as [$from, $to]) {
            $out['online'][] = $rows->filter(fn ($r) => $r->started_at->lt($to) && $r->last_seen_at->gte($from))->count();
        }

        return ['labels' => $b['labels']] + $out;
    }

    /** Жалобы и инциденты ПДн вместе. */
    public function problems(string $range): array
    {
        $b = $this->buckets($range);
        $since = $b['buckets'][0][0];
        $c = Complaint::where('created_at', '>=', $since)->pluck('created_at');
        $i = PdIncident::where('detected_at', '>=', $since)->pluck('detected_at');
        $out = ['total' => [], 'complaints' => [], 'incidents' => []];

        foreach ($b['buckets'] as [$from, $to]) {
            $cc = $c->filter(fn ($d) => $d->gte($from) && $d->lt($to))->count();
            $ii = $i->filter(fn ($d) => $d->gte($from) && $d->lt($to))->count();
            $out['complaints'][] = $cc;
            $out['incidents'][] = $ii;
            $out['total'][] = $cc + $ii;
        }

        return ['labels' => $b['labels']] + $out;
    }

    /** Сводка по сущностям: группы => [[подпись, значение, ссылка|null]]. */
    public function summary(): array
    {
        $n = function (callable $f) {
            try {
                return (int) $f();
            } catch (\Throwable) {
                return 0;
            }
        };
        $t = fn (string $table, ?callable $q = null) => $n(fn () => ($q ? $q(DB::table($table)) : DB::table($table))->count());
        $now = now();
        $money = fn (int $k) => \App\Support\Money::format($k);
        $paidStatuses = ['paid', 'partially_refunded', 'refunded'];

        return [
            'Пользователи' => [
                ['Всего (без администраторов)', $t('users', fn ($q) => $q->where('role', '!=', 'admin')), null],
                ['Компании (аккаунты)', $t('users', fn ($q) => $q->where('role', 'company')), null],
                // Исполнитель — аккаунт с профилем исполнителя (регистрируются все как заказчики)
                ['Исполнители', $t('users', fn ($q) => $q->where('role', '!=', 'admin')->where(fn ($w) => $w->where('role', 'executor')
                    ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('executor_profiles')->whereColumn('executor_profiles.user_id', 'users.id')))), null],
                ['Только заказчики', $t('users', fn ($q) => $q->where('role', 'customer')
                    ->whereNotExists(fn ($e) => $e->selectRaw('1')->from('executor_profiles')->whereColumn('executor_profiles.user_id', 'users.id'))), null],
                ['Email не подтверждён', $t('users', fn ($q) => $q->where('role', '!=', 'admin')->whereNull('email_verified_at')), null],
                ['Администраторы', $t('users', fn ($q) => $q->where('role', 'admin')), null],
                ['Зарегистрировались за 7 дней', $t('users', fn ($q) => $q->where('created_at', '>=', $now->copy()->subDays(7))->where('role', '!=', 'admin')), null],
            ],
            'Компании и вакансии' => [
                ['Компаний всего', $t('companies'), route('admin.companies', ['status' => 'all'])],
                ['Компаний ждут проверки', $t('companies', fn ($q) => $q->where('verification_status', 'pending')), route('admin.companies', ['status' => 'pending'])],
                ['Компаний одобрено', $t('companies', fn ($q) => $q->where('verification_status', 'approved')), null],
                ['Вакансий опубликовано сейчас', $n(fn () => Vacancy::published()->count()), \App\Support\LegacyRoute::url('admin.vacancies')],
                ['Вакансий на модерации', $t('vacancies', fn ($q) => $q->where('status', 'pending')->whereNull('deleted_at')), \App\Support\LegacyRoute::url('admin.vacancies', ['status' => 'pending'])],
                ['Вакансий с приоритетом сейчас', $t('vacancies', fn ($q) => $q->where('priority_until', '>', $now)->whereNull('deleted_at')), null],
                ['Вакансий в корзине', $t('vacancies', fn ($q) => $q->whereNotNull('deleted_at')), route('admin.trash')],
                ['Всего вакансий за всё время', $t('vacancies', fn ($q) => $q->whereNull('deleted_at')), null],
            ],
            'Исполнители и услуги' => [
                ['Исполнителей (профилей) всего', $t('executor_profiles'), \App\Support\LegacyRoute::url('admin.executors')],
                ['Профилей одобрено', $t('executor_profiles', fn ($q) => $q->where('status', 'approved')), null],
                ['Услуг в каталоге сейчас', $n(fn () => \App\Models\ExecutorService::published()->count()), \App\Support\LegacyRoute::url('admin.services')],
                ['Услуг всего', $t('executor_services'), null],
                ['Услуг ждут модерации', $t('executor_services', fn ($q) => $q->where('moderation_status', 'pending')), null],
                ['Работ в портфолио', $t('executor_works'), \App\Support\LegacyRoute::url('admin.works')],
                ['Отзывов', $t('executor_reviews'), \App\Support\LegacyRoute::url('admin.reviews')],
            ],
            'Заявки и заказы' => [
                ['Заявок на доске сейчас', $n(fn () => \App\Models\ServiceRequest::onBoard()->count()), \App\Support\LegacyRoute::url('admin.requests')],
                ['Заявок всего', $t('service_requests'), null],
                ['Заявок выполнено', $t('service_requests', fn ($q) => $q->where('status', 'closed')), null],
                ['Откликов на заявки', $t('request_responses'), null],
                ['Заказов всего', $t('service_orders'), null],
                ['Заказов в работе', $t('service_orders', fn ($q) => $q->whereIn('status', ['proposed', 'in_progress', 'review'])), null],
            ],
            'Деньги и тарифы' => [
                ['Оплат за вакансии', $t('payments', fn ($q) => $q->whereIn('status', $paidStatuses)), route('admin.finance')],
                ['Оплат за услуги исполнителей', $t('executor_payments', fn ($q) => $q->whereIn('status', $paidStatuses)), route('admin.finance')],
                ['Подписок действует сейчас', $t('subscriptions', fn ($q) => $q->where('status', 'active')), null],
                ['Пакетов вакансий куплено', $t('payments', fn ($q) => $q->whereIn('status', $paidStatuses)->where('purpose', 'plan')), null],
                ['Покупок приоритета', $t('payments', fn ($q) => $q->whereIn('status', $paidStatuses)->where('purpose', 'boost')), null],
                ['Получено всего', $money($n(fn () => DB::table('payments')->whereIn('status', $paidStatuses)->sum('amount_kopecks') + DB::table('executor_payments')->whereIn('status', $paidStatuses)->sum('amount_kopecks'))), route('admin.finance')],
                ['Промокодов действует', $t('promo_codes', fn ($q) => $q->where('is_active', true)), route('admin.promo')],
                ['Промокодов применено', $t('promo_redemptions'), null],
            ],
            'Общение и поддержка' => [
                ['Бесед в чатах', $t('conversations'), null],
                ['Сообщений', $t('conversation_messages'), null],
                ['Обращений в поддержку', $t('support_threads'), route('admin.support')],
                ['В избранном (всего)', $t('favorites'), null],
            ],
            'Безопасность' => [
                ['Жалоб новых', $t('complaints', fn ($q) => $q->where('status', 'new')), route('admin.complaints')],
                ['Жалоб всего', $t('complaints'), null],
                ['Инцидентов ПДн', $t('pd_incidents'), route('admin.journals')],
                ['Ошибок сайта в журнале', $t('error_reports'), route('admin.errors')],
            ],
            'Посещаемость' => [
                ['Визитов сегодня', $t('site_visits', fn ($q) => $q->where('started_at', '>=', $now->copy()->startOfDay())), route('admin.analytics')],
                ['Визитов за 7 дней', $t('site_visits', fn ($q) => $q->where('started_at', '>=', $now->copy()->subDays(7))), null],
                ['Сейчас на сайте', $t('site_visits', fn ($q) => $q->where('last_seen_at', '>=', $now->copy()->subMinutes(5))), null],
            ],
        ];
    }
}
