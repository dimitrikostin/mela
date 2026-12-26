<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Предпросмотр писем для администратора: шаблон письма, с тестовыми данными. */
class MailPreviewController extends Controller
{
    public const TEMPLATES = [
        'verify' => 'Подтверждение почты',
        'code' => 'Код для входа',
        'reset' => 'Восстановление пароля',
        'notice' => 'Уведомление',
        'receipt' => 'Оплата получена (счёт-квитанция во вложении)',
    ];

    public function __invoke(Request $request)
    {
        return response(self::html((string) $request->query('t', 'verify')))->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** HTML письма с тестовыми данными — для страницы предпросмотра и для srcdoc в админке. */
    public static function html(string $t): string
    {
        $url = rtrim(config('app.url'), '/').'/example-link';
        [$view, $data] = match ($t) {
            'code' => ['emails.login-code', ['code' => '4827', 'minutes' => 10]],
            'reset' => ['emails.reset-password', ['url' => $url, 'email' => 'user@example.ru', 'minutes' => 60]],
            'notice' => ['emails.notice', ['heading' => 'Вакансия опубликована', 'text' => 'Вакансия «Повар горячего цеха» прошла проверку и опубликована на сайте.', 'actionText' => 'Открыть вакансию', 'actionUrl' => $url]],
            'receipt' => ['emails.payment-receipt', ['number' => 'SL-2026-E000004', 'amount' => '590 ₽', 'item' => 'Размещение услуги исполнителя в каталоге сайта мела.рф, срок 30 дней', 'url' => $url]],
            default => ['emails.verify-email', ['url' => $url, 'name' => 'Дмитрий', 'hours' => 48]],
        };

        return view($view, $data)->render();
    }
}
