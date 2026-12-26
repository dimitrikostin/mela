<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyNotification;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Vacancy;
use App\Support\Money;

class NotificationService
{
    public function notify(Company $company, string $type, string $title, ?string $body = null, ?string $url = null): CompanyNotification
    {
        return CompanyNotification::create([
            'company_id' => $company->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]);
    }

    public function companyApproved(Company $company, bool $firstTime = true, int $resumed = 0): void
    {
        $n = (int) config('slonj.free_vacancies', 2);

        $body = $firstTime
            ? "Проверка пройдена. Теперь вы можете отправлять вакансии на модерацию. Бесплатных публикаций: {$n}. Они действуют ".(int) config('slonj.free_expire_months', 12).' мес. и не пополняются: дальше вакансии размещаются пакетами.'
            : 'Повторная проверка пройдена. Вы снова можете отправлять вакансии на модерацию.';

        if ($resumed > 0) {
            $body .= " Возобновлено вакансий: {$resumed} — срок публикации продолжается с того места, где был остановлен.";
        }

        $this->notify($company, 'success', $firstTime ? 'Компания подтверждена' : 'Компания подтверждена повторно', $body,
            \App\Support\LegacyRoute::url('cabinet.vacancies.create', [], false));
    }

    public function companySubmitted(Company $company): void
    {
        $this->notify($company, 'info', 'Компания отправлена на проверку',
            'Мы получили данные и проверим их. Обычно это занимает немного времени; результат придёт сюда и на почту. Пока можно готовить вакансии в черновиках.',
            route('cabinet.dashboard', [], false));
    }

    public function vacancyExpiring(Vacancy $vacancy, int $days): void
    {
        $word = $days === 1 ? 'день' : ($days < 5 ? 'дня' : 'дней');
        $until = $vacancy->expires_at?->format('d.m.Y');

        $this->notify($vacancy->company, 'warning', "Вакансия истекает через {$days} {$word}",
            "«{$vacancy->title}» будет снята с публикации".($until ? " {$until}" : '').'. Чтобы продолжить размещение, опубликуйте её повторно после окончания срока.',
            \App\Support\LegacyRoute::url('cabinet.vacancies', ['tab' => 'active'], false));
    }

    public function boostEnded(Vacancy $vacancy): void
    {
        $this->notify($vacancy->company, 'info', 'Приоритетное размещение закончилось',
            "Срок приоритета для вакансии «{$vacancy->title}» истёк. Вы можете продлить его в разделе «Тарифы».",
            \App\Support\LegacyRoute::url('cabinet.billing', ['boost' => $vacancy->id], false).'#boost');
    }

    public function priorityCanceledByAdmin(Vacancy $vacancy, int $days): void
    {
        $word = trans_choice('день|дня|дней', $days);
        $this->notify($vacancy->company, 'info', 'Приоритет вакансии снят администратором',
            "С вакансии «{$vacancy->title}» снято приоритетное размещение. Неиспользованные дни ({$days} {$word}) возвращены в ваш пакет, их можно применить к любой вакансии в разделе «Тарифы».",
            \App\Support\LegacyRoute::url('cabinet.billing', ['boost' => $vacancy->id], false).'#boost');
    }

    /** Администратор принял правки данных компании (поля — ключи из CompanyProfileChange::LABELS). */
    public function profileChangesAccepted(Company $company, array $fields): void
    {
        $labels = collect($fields)->map(fn ($f) => \App\Models\CompanyProfileChange::LABELS[$f] ?? $f)->implode(', ');
        $this->notify($company, 'success', 'Правки данных компании приняты',
            $labels !== '' ? 'Администратор проверил и принял изменения: '.$labels.'.' : 'Администратор проверил и принял изменения данных компании.',
            route('cabinet.company', [], false));
    }

    public function companyRejected(Company $company, string $note): void
    {
        $this->notify($company, 'danger', 'Компания не прошла проверку',
            'Причина: '.$note,
            route('cabinet.company', [], false));
    }

    public function logoRemoved(Company $company, string $note): void
    {
        $this->notify($company, 'warning', 'Логотип компании удалён модератором',
            'Причина: '.$note.' Вы можете загрузить другой логотип.',
            route('cabinet.company', [], false));
    }

    public function vacancyApproved(Vacancy $vacancy): void
    {
        $until = $vacancy->expires_at?->format('d.m.Y');

        $this->notify($vacancy->company, 'success', 'Вакансия одобрена и размещена',
            "«{$vacancy->title}» опубликована".($until ? " до {$until}." : '.'),
            \App\Support\LegacyRoute::url('vacancies.show', $vacancy->slug, false));
    }

    public function vacancyRejected(Vacancy $vacancy, string $note): void
    {
        $this->notify($vacancy->company, 'danger', 'Вакансия отклонена',
            "«{$vacancy->title}». Причина: {$note}",
            \App\Support\LegacyRoute::url('cabinet.vacancies.edit', $vacancy->id, false));
    }

    public function vacancyExpired(Vacancy $vacancy): void
    {
        $this->notify($vacancy->company, 'warning', 'Срок размещения вакансии закончился',
            "«{$vacancy->title}» снята с публикации. Вы можете опубликовать её повторно.",
            \App\Support\LegacyRoute::url('cabinet.vacancies', ['tab' => 'past'], false));
    }

    public function vacancyEditedByAdmin(Vacancy $vacancy): void
    {
        $this->notify($vacancy->company, 'info', 'Администратор отредактировал вакансию',
            "«{$vacancy->title}» сохранена в ваших черновиках. Что изменилось, видно на странице вакансии: проверьте текст и отправьте её на модерацию.",
            \App\Support\LegacyRoute::url('cabinet.vacancies.edit', $vacancy->id, false));
    }

    public function vacancyEditedAndApproved(Vacancy $vacancy): void
    {
        $this->notify($vacancy->company, 'info', 'Администратор внёс правки в вакансию',
            "«{$vacancy->title}» опубликована с правками администратора. Что изменилось, видно на странице вакансии.",
            \App\Support\LegacyRoute::url('cabinet.vacancies.edit', $vacancy->id, false));
    }

    public function companyBlocked(Company $company, string $note): void
    {
        $this->notify($company, 'danger', 'Компания заблокирована',
            'Причина: '.$note.'. Если вы не согласны, напишите в поддержку.',
            route('cabinet.support', [], false));
    }

    /** @param  \Illuminate\Support\Collection<int, \App\Models\Vacancy>  $vacancies */
    public function vacanciesSuspended(Company $company, $vacancies): void
    {
        $titles = $vacancies->take(5)->map(fn ($v) => '«'.$v->title.'»')->implode(', ');
        $more = $vacancies->count() > 5 ? ' и ещё '.($vacancies->count() - 5) : '';

        $this->notify($company, 'warning', 'Опубликованные вакансии приостановлены',
            "Из-за блокировки компании приостановлены вакансии: {$titles}{$more}. Срок их публикации не идёт и продолжится после снятия блокировки.",
            \App\Support\LegacyRoute::url('cabinet.vacancies', ['tab' => 'active'], false));
    }

    public function companyUnblocked(Company $company, int $resumed): void
    {
        $body = 'Компания снова активна, вы можете отправлять вакансии на модерацию.';
        if ($resumed > 0) {
            $body .= " Возобновлено вакансий: {$resumed} — срок публикации продолжается с того места, где был остановлен.";
        }

        $this->notify($company, 'success', 'Блокировка снята', $body, route('cabinet.dashboard', [], false));
    }

    public function vacancyRepublished(Vacancy $vacancy): void
    {
        $until = $vacancy->expires_at?->format('d.m.Y');

        $this->notify($vacancy->company, 'success', 'Вакансия переопубликована',
            "«{$vacancy->title}» опубликована заново администратором: срок размещения обновлён".($until ? " до {$until}" : '').', вакансия поднята в начало списка.',
            \App\Support\LegacyRoute::url('vacancies.show', $vacancy->slug, false));
    }

    public function supportReply(Company $company): void
    {
        $this->notify($company, 'info', 'Новый ответ поддержки',
            'Мы ответили на ваше обращение.',
            route('cabinet.support', [], false));
    }

    public function paymentPaid(Company $company, Payment $payment): void
    {
        $what = Payment::PURPOSES[$payment->purpose] ?? 'Оплата';

        $this->notify($company, 'success', 'Оплата получена',
            $what.' — '.Money::format($payment->amount_kopecks).'.',
            \App\Support\LegacyRoute::url('cabinet.billing', [], false));
    }

    public function paymentRefunded(Company $company, Payment $payment, int $kopecks, bool $revoked): void
    {
        $what = Payment::PURPOSES[$payment->purpose] ?? 'Оплата';
        $body = "По операции «{$what}» ".Money::format($payment->amount_kopecks).' оформлен возврат '.Money::format($kopecks).'.';

        if ($revoked) {
            $body .= ' Оплаченные услуги по этому платежу отозваны.';
        }

        $this->notify($company, 'info', 'Возврат средств', $body, \App\Support\LegacyRoute::url('cabinet.billing', [], false));
    }

    public function refundRequestDecided(Company $company, \App\Models\Payment $payment, bool $approved, ?string $note): void
    {
        $this->notify($company, $approved ? 'info' : 'warning', $approved ? 'Возврат одобрен' : 'В возврате отказано',
            $approved ? 'Возврат оформлен, деньги поступят тем же способом оплаты (как правило, до 7 рабочих дней). Чек аннулирован.'.($note ? " {$note}" : '')
                : 'Заявка на возврат отклонена.'.($note ? " Причина: {$note}" : '').' Если вы не согласны, напишите нам в поддержку.',
            \App\Support\LegacyRoute::url('cabinet.billing', [], false));
    }

    public function subscriptionCarried(Subscription $sub, int $count, \Carbon\CarbonInterface $until): void
    {
        $this->notify($sub->company, 'info', 'Публикации перенесены',
            'За оплаченный месяц подписки «'.($sub->plan?->name ?? '').'» не размещено ни одной вакансии, поэтому '.$count.' '.trans_choice('публикация|публикации|публикаций', $count).' перенесены: ими можно воспользоваться до '.$until->format('d.m.Y').'. Перенос действует один раз.',
            \App\Support\LegacyRoute::url('cabinet.billing', [], false));
    }

    public function subscriptionEnded(Subscription $sub): void
    {
        $this->notify($sub->company, 'warning', 'Подписка завершена',
            'Подписка «'.($sub->plan?->name ?? '').'» закончилась. Неиспользованные публикации сохраняются до конца их срока.',
            \App\Support\LegacyRoute::url('cabinet.billing', [], false));
    }
}
