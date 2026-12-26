<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(\App\Support\Geo::class, fn ($app) => new \App\Support\Geo($app['request']));
        //
    }

    public function boot(): void
    {
        // Без Tailwind стандартные страницы Laravel рисуют стрелки на весь экран — используем свой шаблон
        \Illuminate\Pagination\Paginator::defaultView('pagination.links');
        \Illuminate\Pagination\Paginator::defaultSimpleView('pagination.links');

        // Сроки вакансий и услуг, заданные в админке
        \App\Support\SiteSettings::applyTerms();

        // Карта сайта и счётчики страниц городов: сбрасываем при любом изменении объявлений и профилей
        // (публикация, снятие, блокировка, пауза), чтобы скрытое не висело в sitemap до истечения кэша
        foreach ([\App\Models\Vacancy::class, \App\Models\ExecutorService::class, \App\Models\ExecutorProfile::class, \App\Models\ServiceRequest::class] as $__m) {
            $__m::saved(fn () => \App\Support\Sitemap::flush());
            $__m::deleted(fn () => \App\Support\Sitemap::flush());
        }

        // Платёжного шлюза ещё нет: на боевом сервере без тестового режима «оплата» не должна проходить бесплатно
        if ($this->app->isProduction() && config('services.payments.driver') === 'fake' && ! config('services.payments.allow_fake_in_production')) {
            config(['services.payments.driver' => 'disabled']);
        }

        // Robokassa включена в админке и пароли для выбранного режима заданы в .env.
        // «Оплата без Robokassa» в тестовом режиме по-прежнему важнее (её включает TestModeAccess).
        try {
            if (\App\Payments\Robokassa::enabled()) {
                config(['services.payments.driver' => 'robokassa']);
            }
        } catch (\Throwable) {
            // База ещё не готова (первая установка, миграции)
        }

        // Непонятные пользователю ошибки проверки форм (имя поля латиницей) попадают в журнал ошибок
        \Livewire\on('dehydrate', function ($component) {
            $bag = $component->getErrorBag();

            if ($bag->isNotEmpty()) {
                \App\Services\ErrorLogger::recordValidation($component::class, $bag->all());
            }
        });

        // Если при действии пользователя часть слов закрыта цензурой, показываем ему уведомление (событие «censored» в браузере)
        \Livewire\on('call', function ($component) {
            return function () use ($component) {
                if (\App\Support\Profanity::consume()) {
                    $component->dispatch('censored');
                }
            };
        });

        // Администратор с правом «только чтение» на раздел: можно смотреть, открывать карточки и листать,
        // любое другое действие компонента (одобрить, вернуть, сохранить, удалить) не выполняется.
        \Livewire\on('call', function ($component, $method, $params, $context, $returnEarly) {
            $user = auth()->user();
            $perm = \App\Support\AdminPermissions::forClass($component::class);

            if (! $user || ! $user->adminReadOnly($perm)) {
                return;
            }

            if (preg_match('/^(open|close|cancel|start|goto|next|previous|set(Page|Range)|reset|preset|select|edit|clearUploadErrors)/i', $method)) {
                return;
            }

            $msg = 'Недостаточно прав: в этом разделе у вас доступ только для чтения.';

            if (property_exists($component, 'flash')) {
                $component->flash = $msg;
                $component->flashType = 'danger';
                $returnEarly(null);
                return;
            }

            abort(403, $msg);
        });

        // Тестовый режим: письма не уходят наружу, а пишутся в журнал (работает и в очереди)
        // Заказчик или исполнитель подтвердил email — в ленту уведомлений админки (о компаниях пишет companyEmailVerified)
        // Последний вход (вход по паролю и по «Запомнить меня») — для списка «Пользователи» в админке
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            if ($e->user instanceof \App\Models\User) {
                $e->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Verified::class, function ($e) {
            $u = $e->user;
            if ($u instanceof \App\Models\User && $u->role === \App\Models\User::ROLE_CUSTOMER) {
                rescue(fn () => app(\App\Services\AdminNotificationService::class)->userEmailVerified($u), report: false);
            }
        });

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, function ($e) {
            if (\App\Support\TestMode::mailToLog()) {
                \Illuminate\Support\Facades\Log::info('Тестовый режим: письмо не отправлено', [
                    'to' => collect($e->message->getTo())->map->getAddress()->all(),
                    'subject' => $e->message->getSubject(),
                ]);

                return false;
            }
        });
    }
}
