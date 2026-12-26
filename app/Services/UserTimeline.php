<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Company;
use App\Models\CompanyNotification;
use App\Models\CompanyProfileChange;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ExecutorPayment;
use App\Models\ExecutorProfile;
use App\Models\ExecutorRefund;
use App\Models\ExecutorReview;
use App\Models\ExecutorService;
use App\Models\ExecutorWork;
use App\Models\ExecutorWorkPhoto;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\RequestResponse;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Vacancy;
use App\Models\VacancyBoost;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Лента действий пользователя для админки («Логи пользователей»): всё, что человек или компания делали на сайте,
 * собранное из разных таблиц в один список. Событие: at, cat (категория для фильтра и цвета), title, text, url (страница на сайте),
 * thumbs (мелкие изображения: [url, ссылка, удалено]).
 */
class UserTimeline
{
    /** Категории: ключ => [название, цвет]. Порядок — порядок чекбоксов. */
    public const CATS = [
        'auth' => ['Вход и аккаунт', '#5b7fa6'],
        'purchase' => ['Покупки', '#1a7f4b'],
        'refund' => ['Возвраты', '#e0801e'],
        'vacancy' => ['Вакансии', '#6a2f8f'],
        'service' => ['Услуги', '#2a9d8f'],
        'work' => ['Работы и фото', '#c2478a'],
        'request' => ['Заявки и заказы', '#2f6fd0'],
        'chat' => ['Чаты', '#7a7a99'],
        'review' => ['Отзывы', '#c27a00'],
        'complaint' => ['Жалобы', '#c0392b'],
        'profile' => ['Профиль и модерация', '#8a6d3b'],
        'notice' => ['Уведомления сайта', '#8c8c8c'],
        'admin' => ['Действия администратора', '#2b2b3a'],
    ];

    private array $out = [];

    private ?int $limit = null;

    /** @return Collection<int, array> события за период, новые сверху */
    public function for(User $user, ?CarbonInterface $from, ?CarbonInterface $to, array $cats, int $limit = 300): Collection
    {
        $this->out = [];
        $this->limit = $limit;
        $want = fn (string $c) => in_array($c, $cats, true);
        $between = function ($q, string $col = 'created_at') use ($from, $to) {
            return $q->when($from, fn ($q) => $q->where($col, '>=', $from))->when($to, fn ($q) => $q->where($col, '<=', $to));
        };

        $company = Company::withTrashed()->where('user_id', $user->id)->first();
        $profile = ExecutorProfile::withTrashed()->where('user_id', $user->id)->first();

        $take = fn ($q) => $q->limit($limit);

        if ($want('auth')) {
            $this->auth($user, $between, $take, $from, $to);
        }
        if ($want('purchase') || $want('refund')) {
            $this->money($user, $company, $between, $take, $want('purchase'), $want('refund'));
        }
        if ($want('vacancy') && $company) {
            $this->vacancies($company, $between, $take);
        }
        if ($want('service') && $profile) {
            $this->services($profile, $between, $take);
        }
        if ($want('work') && $profile) {
            $this->works($profile, $between, $take);
        }
        if ($want('request')) {
            $this->requests($user, $profile, $between, $take);
        }
        if ($want('chat')) {
            $this->chats($user, $between);
        }
        if ($want('review')) {
            $this->reviews($user, $profile, $between, $take);
        }
        if ($want('complaint')) {
            $this->complaints($user, $between, $take);
        }
        if ($want('profile')) {
            $this->profileEvents($user, $company, $profile, $between, $take);
        }
        if ($want('notice')) {
            $this->notices($user, $company, $between, $take);
        }
        if ($want('admin')) {
            $this->adminActions($company, $between, $take);
        }

        return collect($this->out)->sortByDesc(fn ($e) => $e['at']->getTimestamp())->values()->take($limit);
    }

    private function add(string $cat, $at, string $title, ?string $text = null, ?string $url = null, array $thumbs = [], ?string $badge = null): void
    {
        if (! $at) {
            return;
        }

        $this->out[] = ['at' => $at instanceof CarbonInterface ? $at : \Illuminate\Support\Carbon::parse($at), 'cat' => $cat, 'title' => $title, 'text' => $text, 'url' => $url, 'thumbs' => $thumbs, 'badge' => $badge];
    }

    private function auth(User $user, \Closure $between, \Closure $take, $from, $to): void
    {
        $this->add('auth', $user->created_at, 'Регистрация', $user->email);

        if ($user->email_verified_at && (! $from || $user->email_verified_at->gte($from)) && (! $to || $user->email_verified_at->lte($to))) {
            $this->add('auth', $user->email_verified_at, 'Почта подтверждена');
        }

        $skip = ['refund.self'];
        foreach ($take($between(AccessLog::where('user_id', $user->id)->where('event', 'not like', 'admin.%')->where('event', 'not like', 'vacancy.%')->whereNotIn('event', $skip)->latest('created_at')))->get() as $l) {
            $ip = $l->ip ? 'IP '.$l->ip : null;
            $this->add('auth', $l->created_at, AccessLog::EVENTS[$l->event] ?? $l->event, $ip);
        }
    }

    private function money(User $user, ?Company $company, \Closure $between, \Closure $take, bool $purchase, bool $refund): void
    {
        $payments = $company ? Payment::where('company_id', $company->id)->get(['id', 'purpose', 'amount_kopecks', 'refunded_kopecks', 'status', 'paid_at', 'created_at', 'meta']) : collect();

        if ($purchase) {
            foreach ($take($between(Payment::where('company_id', $company?->id ?? '-')->latest('created_at')))->get() as $p) {
                $what = Payment::PURPOSES[$p->purpose] ?? $p->purpose;
                $qty = ((array) $p->meta)['qty'] ?? null;
                $label = $what.($qty ? ' ('.$qty.' '.trans_choice('вакансия|вакансии|вакансий', (int) $qty).')' : '');
                $paid = in_array($p->status, ['paid', 'partially_refunded', 'refunded'], true);
                $this->add('purchase', $paid && $p->paid_at ? $p->paid_at : $p->created_at, $paid ? 'Оплата: '.$label : 'Платёж создан: '.$label, Money::format($p->amount_kopecks), null, [], $paid ? null : (Payment::STATUSES[$p->status] ?? $p->status));
            }

            foreach ($take($between(ExecutorPayment::where('user_id', $user->id)->latest('created_at')))->get() as $p) {
                $paid = in_array($p->status, ['paid', 'partially_refunded', 'refunded'], true);
                $this->add('purchase', $paid && $p->paid_at ? $p->paid_at : $p->created_at, $paid ? 'Оплата: публикация услуг ('.$p->months.' мес.)' : 'Платёж создан: публикация услуг', Money::format($p->amount_kopecks), null, [], $paid ? null : ($p->status === 'failed' ? 'Отменён' : 'Ожидает оплаты'));
            }

            if ($company) {
                foreach ($take($between(VacancyBoost::whereIn('vacancy_id', Vacancy::withTrashed()->where('company_id', $company->id)->select('id'))->latest('created_at')))->get() as $b) {
                    $this->add('purchase', $b->created_at, 'Приоритет вакансии: '.$b->days.' '.trans_choice('сутки|суток|суток', (int) $b->days));
                }
            }
        }

        if ($refund) {
            if ($payments->isNotEmpty()) {
                foreach ($take($between(Refund::whereIn('payment_id', $payments->pluck('id'))->latest('created_at')))->get() as $r) {
                    $this->add('refund', $r->created_at, 'Возврат', Money::format($r->amount_kopecks).($r->reason ? ' · '.Str::limit($r->reason, 140) : ''), null, [], $r->admin_id ? 'решил администратор' : 'по кнопке');
                }
            }

            foreach ($take($between(ExecutorRefund::whereIn('executor_payment_id', ExecutorPayment::where('user_id', $user->id)->select('id'))->latest('created_at')))->get() as $r) {
                $this->add('refund', $r->created_at, 'Возврат за публикацию услуг', Money::format($r->amount_kopecks).($r->reason ? ' · '.Str::limit($r->reason, 140) : ''));
            }

            if ($company) {
                foreach ($take($between(RefundRequest::where('company_id', $company->id)->latest('created_at')))->get() as $r) {
                    $offer = $r->offer_calc;
                    $extra = $offer ? ' · к возврату по условиям '.Money::format((int) $r->offer_kopecks) : '';
                    $this->add('refund', $r->created_at, 'Заявка на возврат', ($r->reason ? Str::limit($r->reason, 140) : 'без комментария').$extra, null, [], RefundRequest::STATUSES[$r->status] ?? $r->status);

                    if ($r->decided_at) {
                        $this->add('refund', $r->decided_at, $r->status === 'approved' ? 'Заявка на возврат одобрена' : 'В заявке на возврат отказано', $r->admin_note);
                    }
                }
            }
        }
    }

    private function vacancies(Company $company, \Closure $between, \Closure $take): void
    {
        foreach ($take($between(Vacancy::withTrashed()->where('company_id', $company->id)->latest('created_at')))->get(['id', 'title', 'slug', 'status', 'created_at', 'published_at', 'deleted_at']) as $v) {
            $url = $v->deleted_at || ! $v->slug || $v->status !== 'approved' ? null : \App\Support\LegacyRoute::url('vacancies.show', $v->slug);
            $status = $v->deleted_at ? 'удалена' : (Vacancy::STATUSES[$v->status] ?? $v->status);
            $this->add('vacancy', $v->created_at, 'Добавлена вакансия «'.Str::limit($v->title, 80).'»', null, $url, [], $status);

            if ($v->published_at && $v->published_at->gt($v->created_at)) {
                $this->add('vacancy', $v->published_at, 'Вакансия опубликована «'.Str::limit($v->title, 80).'»', null, $url);
            }
        }

        // Действия компании с вакансиями: отправка на модерацию, снятие, возврат в публикацию
        foreach ($take($between(AccessLog::where('user_id', $company->user_id)->where('event', 'like', 'vacancy.%')->latest('created_at')))->get() as $l) {
            $d = (array) $l->details;
            $title = AccessLog::EVENTS[$l->event] ?? $l->event;
            if (! empty($d['title'])) {
                $title .= ' «'.Str::limit($d['title'], 80).'»';
            }
            $text = match ($l->event) {
                'vacancy.withdraw' => ! empty($d['free']) ? 'снята в течение часа: публикация вернулась на баланс' : 'снята после часа: публикация списана и не возвращается',
                'vacancy.restore' => 'снятие отменено, вакансия снова опубликована',
                default => null,
            };
            $this->add('vacancy', $l->created_at, $title, $text);
        }
    }

    private function services(ExecutorProfile $profile, \Closure $between, \Closure $take): void
    {
        foreach ($take($between(ExecutorService::where('executor_profile_id', $profile->id)->latest('created_at')))->get() as $s) {
            $this->add('service', $s->created_at, 'Добавлена услуга «'.Str::limit($s->title, 80).'»', null, $s->slug && $s->moderation_status === 'approved' ? \App\Support\LegacyRoute::url('services.show', $s->slug) : null, [], $s->moderation_status ?? null);
        }
    }

    private function works(ExecutorProfile $profile, \Closure $between, \Closure $take): void
    {
        $disk = Storage::disk(config('slonj.media.disk'));
        $pub = \App\Support\LegacyRoute::url('executors.show', $profile->id);

        foreach ($take($between(ExecutorWork::where('executor_profile_id', $profile->id)->latest('created_at')))->get() as $w) {
            $photos = ExecutorWorkPhoto::where('executor_work_id', $w->id)->orderBy('sort')->limit(8)->get();
            $thumbs = $photos->map(fn ($p) => [
                'src' => $p->thumb_path ? $disk->url($p->thumb_path) : null,
                'href' => $p->moderation_status === 'approved' && ! $w->is_hidden ? $pub : null,
                'removed' => $p->moderation_status === 'rejected' || $w->is_hidden,
            ])->all();
            $this->add('work', $w->created_at, 'Добавлена работа «'.Str::limit($w->title, 80).'»', $photos->count().' '.trans_choice('фото|фото|фото', $photos->count()), $w->is_hidden ? null : $pub, $thumbs, $w->is_hidden ? 'скрыта' : null);
        }
    }

    private function requests(User $user, ?ExecutorProfile $profile, \Closure $between, \Closure $take): void
    {
        foreach ($take($between(ServiceRequest::where('customer_id', $user->id)->latest('created_at')))->get() as $r) {
            $this->add('request', $r->created_at, 'Создана заявка «'.Str::limit($r->title, 80).'»', $r->budget_kopecks ? 'бюджет '.Money::format($r->budget_kopecks) : null, \App\Support\LegacyRoute::url('requests.show', $r->id), [], $r->status);
        }

        if ($profile) {
            foreach ($take($between(RequestResponse::where('executor_profile_id', $profile->id)->latest('created_at')))->get() as $r) {
                $this->add('request', $r->created_at, 'Отклик на заявку', $r->price_kopecks ? 'предложил '.Money::format($r->price_kopecks) : null, \App\Support\LegacyRoute::url('requests.show', $r->service_request_id));
            }
        }

        foreach ($take($between(ServiceOrder::where(fn ($q) => $q->where('customer_id', $user->id)->orWhere('executor_user_id', $user->id))->latest('created_at')))->get() as $o) {
            $role = $o->customer_id === $user->id ? 'заказчик' : 'исполнитель';
            $this->add('request', $o->created_at, 'Заказ «'.Str::limit($o->title, 80).'» ('.$role.')', $o->price_kopecks ? Money::format($o->price_kopecks) : null, null, [], $o->status);

            if ($o->completed_at) {
                $this->add('request', $o->completed_at, 'Заказ завершён «'.Str::limit($o->title, 80).'»');
            }
        }
    }

    private function chats(User $user, \Closure $between): void
    {
        // Содержимое переписки не показываем: только сколько сообщений отправлено за день в каждом диалоге
        $rows = $between(ConversationMessage::where('sender_id', $user->id)->where('kind', 'text'))
            ->selectRaw("conversation_id, date(created_at) as d, count(*) as n, max(created_at) as last_at")->groupBy('conversation_id', 'd')->orderByDesc('d')->limit(300)->get();

        foreach ($rows as $r) {
            $this->add('chat', \Illuminate\Support\Carbon::parse($r->last_at), 'Сообщений в чате: '.$r->n, null, route('admin.chats'));
        }

        foreach ($between(Conversation::where(fn ($q) => $q->where('customer_id', $user->id)->orWhere('executor_user_id', $user->id)))->latest('created_at')->limit(200)->get(['id', 'customer_id', 'created_at']) as $c) {
            $this->add('chat', $c->created_at, $c->customer_id === $user->id ? 'Начал диалог с исполнителем' : 'С вами начали диалог');
        }
    }

    private function reviews(User $user, ?ExecutorProfile $profile, \Closure $between, \Closure $take): void
    {
        foreach ($take($between(ExecutorReview::where('customer_id', $user->id)->latest('created_at')))->get() as $r) {
            $this->add('review', $r->created_at, 'Оставил отзыв, оценка '.$r->rating, $r->comment ? Str::limit($r->comment, 160) : null);
        }

        if ($profile) {
            foreach ($take($between(ExecutorReview::where('executor_profile_id', $profile->id)->latest('created_at')))->get() as $r) {
                $this->add('review', $r->created_at, 'Получен отзыв, оценка '.$r->rating, $r->comment ? Str::limit($r->comment, 160) : null, null, [], $r->is_hidden ? 'скрыт' : null);
            }
        }
    }

    private function complaints(User $user, \Closure $between, \Closure $take): void
    {
        foreach ($take($between(Complaint::where('reporter_id', $user->id)->latest('created_at')))->get() as $c) {
            $this->add('complaint', $c->created_at, 'Подана жалоба', ($c->reason ?: '').($c->comment ? ' · '.Str::limit($c->comment, 140) : ''), route('admin.complaints'), [], $c->status);
        }

        foreach ($take($between(Complaint::where('against_user_id', $user->id)->latest('created_at')))->get() as $c) {
            $this->add('complaint', $c->created_at, 'Жалоба на этого пользователя', ($c->reason ?: '').($c->comment ? ' · '.Str::limit($c->comment, 140) : ''), route('admin.complaints'), [], $c->status);
        }
    }

    private function profileEvents(User $user, ?Company $company, ?ExecutorProfile $profile, \Closure $between, \Closure $take): void
    {
        if ($company) {
            $this->add('profile', $company->created_at, 'Создан профиль компании «'.Str::limit($company->name, 80).'»', null, null, [], Company::STATUSES[$company->verification_status] ?? $company->verification_status);

            $logo = $company->logo_path ? Storage::disk(config('slonj.media.disk'))->url($company->logo_path) : null;
            foreach ($take($between(CompanyProfileChange::where('company_id', $company->id)->latest('created_at')))->get() as $c) {
                $this->add('profile', $c->created_at, 'Правка данных компании', implode(', ', array_keys((array) $c->changes)), null, [], $c->reviewed_at ? 'проверена' : 'на проверке');
            }

            if ($logo && $company->logo_pending) {
                $this->add('profile', $company->updated_at, 'Логотип на проверке', null, null, [['src' => $logo, 'href' => null, 'removed' => false]]);
            }
        }

        if ($profile) {
            $this->add('profile', $profile->created_at, 'Создан профиль исполнителя', null, \App\Support\LegacyRoute::url('executors.show', $profile->id), [], ExecutorProfile::STATUSES[$profile->status] ?? $profile->status);
        }
    }

    private function notices(User $user, ?Company $company, \Closure $between, \Closure $take): void
    {
        foreach ($take($between(UserNotification::where('user_id', $user->id)->latest('created_at')))->get() as $n) {
            $this->add('notice', $n->created_at, $n->title, Str::limit((string) $n->body, 160));
        }

        if ($company) {
            foreach ($take($between(CompanyNotification::where('company_id', $company->id)->latest('created_at')))->get() as $n) {
                $this->add('notice', $n->created_at, $n->title, Str::limit((string) $n->body, 160));
            }
        }
    }

    private function adminActions(?Company $company, \Closure $between, \Closure $take): void
    {
        if (! $company) {
            return;
        }

        try {
            $ids = Payment::where('company_id', $company->id)->pluck('id')->push($company->id)->map(fn ($v) => (string) $v)->all();
            $q = \App\Models\AdminAuditLog::whereIn('subject_type', ['company', 'payment'])->whereIn('subject_id', $ids)->latest('created_at');

            foreach ($take($between($q))->get() as $a) {
                $this->add('admin', $a->created_at, 'Администратор: '.$a->action, $a->details ? Str::limit(json_encode($a->details, JSON_UNESCAPED_UNICODE), 200) : null);
            }
        } catch (\Throwable) {
            // тип идентификатора в журнале мог не совпасть: действия администратора в ленте не показываем
        }
    }
}
