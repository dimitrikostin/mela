<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Vacancy;
use App\Support\Money;

/** Лента важных событий для администраторов. Мелочи (истёк срок, правки черновиков) сюда не попадают. */
class AdminNotificationService
{
    public function notify(string $type, string $title, ?string $body = null, ?string $url = null): AdminNotification
    {
        return AdminNotification::create(compact('type', 'title', 'body', 'url'));
    }

    /** Ссылка на ленту действий пользователя (Логи пользователей) с нужным фильтром: purchase, refund, vacancy и т. д. */
    private function logUrl(?string $userId, string $filter = 'all'): string
    {
        return $userId ? route('admin.logs.user', ['user' => $userId, 'f' => $filter], false) : route('admin.finance', [], false);
    }

    /* ---------- Исполнители и заявки ---------- */

    public function executorProfileSubmitted(\App\Models\ExecutorProfile $p, bool $withContent = false): void
    {
        $p->loadMissing('user');
        $this->notify('info', 'Исполнитель отправил профиль на проверку',
            ($p->user?->name ?? 'Исполнитель').', '.($p->user?->email ?? '').($withContent ? ' — вместе с услугой или работой' : '').'.',
            \App\Support\LegacyRoute::url('admin.executors', ['status' => 'pending'], false));
    }

    public function executorServiceSubmitted(\App\Models\ExecutorService $s, bool $again): void
    {
        $s->loadMissing('profile.user');
        $this->notify('info', $again ? 'Исполнитель изменил услугу — повторная проверка' : 'Исполнитель отправил услугу на проверку',
            "«{$s->title}» — ".($s->profile?->user?->name ?? 'исполнитель').'.',
            \App\Support\LegacyRoute::url('admin.services', [], false));
    }

    public function executorWorkSubmitted(\App\Models\ExecutorWork $w): void
    {
        $this->notify('info', 'Исполнитель добавил работу на проверку', "«{$w->title}».", \App\Support\LegacyRoute::url('admin.works', [], false));
    }

    /** Услуга вышла в каталог: бесплатный период или оплата. */
    public function executorServicePublished(\App\Models\ExecutorService $s, string $how): void
    {
        $s->loadMissing('profile.user');
        $this->notify('success', 'Исполнитель опубликовал услугу',
            "«{$s->title}» — ".($s->profile?->user?->name ?? 'исполнитель')." ({$how}), до ".optional($s->paid_until)->format('d.m.Y').'.',
            $s->slug ? \App\Support\LegacyRoute::url('services.show', $s->slug, false) : \App\Support\LegacyRoute::url('admin.services', [], false));
    }

    public function executorPaymentPaid(\App\Models\ExecutorPayment $p): void
    {
        $p->loadMissing('user', 'service');
        $this->notify('success', 'Новая оплата: размещение услуги',
            Money::format($p->amount_kopecks).' — '.($p->user?->name ?? 'исполнитель').($p->service ? ", «{$p->service->title}»" : '').'.',
            $this->logUrl($p->user_id, 'purchase'));
    }

    public function requestPublished(\App\Models\ServiceRequest $r): void
    {
        $r->loadMissing('customer');
        $this->notify('info', 'Заявка на проверку',
            "«{$r->title}» — ".($r->customer?->name ?? 'заказчик').'. Одобрите или верните на доработку.',
            \App\Support\LegacyRoute::url('admin.requests', [], false));
    }

    /** Зарегистрировался заказчик (исполнителем он становится, заполнив профиль). */
    public function userRegistered(\App\Models\User $user, bool $wantsServices = false): void
    {
        $this->notify('info', 'Пользователь зарегистрировался',
            "{$user->name}, {$user->email}".($wantsServices ? ' — хочет размещать услуги (исполнитель)' : ' — заказчик').'. Email ещё не подтверждён.',
            $this->logUrl($user->id));
    }

    public function userEmailVerified(\App\Models\User $user): void
    {
        $this->notify('success', 'Пользователь подтвердил email', "{$user->name}, {$user->email}.", $this->logUrl($user->id));
    }

    public function companyRegistered(Company $company): void
    {
        $company->loadMissing('type');

        $this->notify('info', 'Новая компания зарегистрировалась',
            "«{$company->name}» ({$company->typeLabel()}), ИНН {$company->inn}. Сейчас заполняет профиль; на проверку ещё не отправлена, уведомление придёт отдельно.",
            route('admin.companies', ['status' => 'draft'], false));
    }

    /** Компания заполнила профиль и отправила его на проверку (или отправила повторно после отказа). */
    public function companySubmitted(Company $company, bool $again = false): void
    {
        $this->notify('success', $again ? 'Компания отправила профиль на повторную проверку' : 'Компания отправила профиль на проверку',
            "«{$company->name}» (ИНН {$company->inn}) заполнила данные и ждёт проверки.",
            route('admin.companies', ['status' => 'pending'], false));
    }

    public function companyLogoAdded(Company $company): void
    {
        $this->notify('info', 'Компания добавила логотип',
            "«{$company->name}» (ИНН {$company->inn}) загрузила логотип. Он не показывается на сайте, пока вы его не примете.",
            route('admin.companies', ['status' => 'approved', 'search' => $company->name], false));
    }

    public function companyEmailVerified(Company $company): void
    {
        $this->notify('success', 'Компания подтвердила email',
            "«{$company->name}» (ИНН {$company->inn}) готова к проверке.",
            route('admin.companies', ['status' => 'pending'], false));
    }

    /** @param  string[]  $fieldLabels */
    public function companyProfileChanged(Company $company, array $fieldLabels, int $pausedVacancies = 0, bool $reverification = false): void
    {
        $body = "«{$company->name}» изменила: ".implode(', ', $fieldLabels).'.';

        if ($reverification) {
            $body .= ' Компания направлена на повторную проверку';
            $body .= $pausedVacancies ? ", вакансий поставлено на паузу: {$pausedVacancies}." : '.';
        }

        $this->notify($reverification ? 'warning' : 'info', 'Компания изменила профиль', $body,
            route('admin.companies', ['status' => 'changes', 'search' => $company->inn], false));
    }

    /** Компания включила услуги исполнителя: профиль создан из её проверенных данных. */
    public function companyBecameExecutor(Company $company): void
    {
        $this->notify('info', 'Компания стала ещё и исполнителем',
            "«{$company->name}» (ИНН {$company->inn}) предлагает услуги. Профиль исполнителя заполнен данными компании (логотип, город, описание), на проверку идут только услуги.",
            \App\Support\LegacyRoute::url('admin.executors', [], false));
    }

    /** Компания поменяла в профиле исполнителя данные, общие с основным профилем компании. */
    public function executorChangedCompanyData(Company $company, array $fieldLabels): void
    {
        $this->notify('info', 'Данные компании изменены через профиль исполнителя',
            "«{$company->name}»: изменено и в основном профиле компании — ".implode(', ', $fieldLabels).'.',
            route('admin.companies', ['status' => 'all', 'search' => $company->inn], false));
    }

    /** Исполнитель изменил одобренный профиль: разделы ждут просмотра («Исполнители» → «Правки на просмотр»). */
    public function executorProfileChanged(\App\Models\ExecutorProfile $profile, array $sectionLabels): void
    {
        $this->notify('info', 'Исполнитель изменил профиль',
            "«{$profile->display_name}»: ".implode(', ', $sectionLabels).'.',
            \App\Support\LegacyRoute::url('admin.executors', ['status' => 'review'], false));
    }

    public function vacancySubmitted(Vacancy $vacancy, ?string $previousStatus): void
    {
        $again = $previousStatus !== null && $previousStatus !== 'draft';

        $this->notify('info', $again ? 'Вакансия отправлена на повторную модерацию' : 'Новая вакансия на модерации',
            "«{$vacancy->title}» — {$vacancy->company->name}.",
            \App\Support\LegacyRoute::url('admin.vacancies', ['status' => 'pending'], false));
    }

    public function vacancyWithdrawn(Vacancy $vacancy, bool $free): void
    {
        $this->notify('info', 'Вакансия снята с публикации',
            "«{$vacancy->title}» — {$vacancy->company->name}. ".($free
                ? 'Снята в течение часа: публикация вернулась компании, вакансия в черновиках.'
                : 'Снята позже часа: публикация списана, вакансия в «Завершённых».'),
            $this->logUrl($vacancy->company->user_id, 'vacancy'));
    }

    public function vacancyRestored(Vacancy $vacancy): void
    {
        $this->notify('info', 'Вакансия снова опубликована компанией',
            "«{$vacancy->title}» — {$vacancy->company->name}. Снятие отменено, содержание не менялось, модерация не требовалась.",
            $this->logUrl($vacancy->company->user_id, 'vacancy'));
    }

    public function paymentPaid(Payment $payment): void
    {
        $what = Payment::PURPOSES[$payment->purpose] ?? 'Оплата';

        $this->notify('success', 'Новая оплата',
            "{$what}: ".Money::format($payment->amount_kopecks).' — '.$payment->company->name.'.',
            $this->logUrl($payment->company->user_id, 'purchase'));
    }

    public function refundedBySelf(Company $company, \App\Models\Payment $payment, bool $manualTransfer, ?int $kopecks = null): void
    {
        $what = match ($payment->purpose) {
            'plan' => 'неиспользованные публикации пакета (неиспользованные сняты)',
            'boost' => 'неиспользованные дни продвижения (неиспользованные сняты)',
            default => 'неиспользованную подписку (подписка завершена, автопродление отключено)',
        };
        $body = "«{$company->name}» вернула {$what} по кнопке в кабинете: ".\App\Support\Money::format($kopecks ?? $payment->amount_kopecks).'.';

        if ($manualTransfer) {
            $body .= ' Деньги нужно вернуть клиенту в личном кабинете платёжной системы и аннулировать чек в «Мой налог».';
        }

        $this->notify('warning', 'Возврат по кнопке в кабинете', $body, $this->logUrl($company->user_id, 'refund'));
    }

    public function refundRequested(Company $company, \App\Models\Payment $payment, \App\Models\RefundRequest $request): void
    {
        $offer = $request->offer_calc;
        $sum = $offer
            ? 'Возможная сумма возврата: '.\App\Support\Money::format((int) $offer['amount']).' (оплачено '.\App\Support\Money::format((int) $offer['paid']).', использовано вакансий: '.$offer['used'].' ('.implode(' + ', $offer['parts'] ?? []).') = '.\App\Support\Money::format((int) $offer['deduct']).')'
            : 'Просит вернуть '.\App\Support\Money::format($payment->refundable());

        $this->notify('warning', 'Заявка на возврат', "«{$company->name}»: {$sum}".($request->reason ? ". Причина: {$request->reason}" : '').'. Срок ответа — 10 дней.', $this->logUrl($company->user_id, 'refund'));
    }

    public function subscriptionCanceled(Company $company, Subscription $sub): void
    {
        $this->notify('warning', 'Подписка отменена',
            "«{$company->name}» отключила автопродление подписки «{$sub->plan?->name}». Действует до {$sub->current_period_end->format('d.m.Y')}.",
            route('admin.finance', [], false));
    }
}
