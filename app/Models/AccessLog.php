<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Журнал доступа к ИСПДн: вход, выход, одноразовые коды, просмотр персональных данных администратором, выгрузки, согласия. */
class AccessLog extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    public const EVENTS = [
        'login.ok' => 'Вход',
        'login.fail' => 'Неудачный вход',
        'logout' => 'Выход',
        '2fa.sent' => 'Код отправлен',
        '2fa.ok' => 'Код подтверждён',
        '2fa.fail' => 'Неверный код',
        '2fa.trusted' => 'Браузер сохранён',
        'admin.page' => 'Страница админки',
        'admin.chat' => 'Просмотр переписки',
        'admin.export' => 'Выгрузка',
        'admin.delete' => 'Удаление данных',
        'consent.given' => 'Согласие получено',
        'password.reset.sent' => 'Запрошено восстановление пароля',
        'password.reset' => 'Пароль изменён по ссылке',
        'admin.journal' => 'Правка журнала',
        'admin.finance' => 'Финансовое решение',
        'refund.self' => 'Возврат по кнопке в кабинете',
        'admin.user' => 'Администраторы',
        'city.ip' => 'Город по IP',
        'admin.settings' => 'Изменение настроек',
        'vacancy.submit' => 'Вакансия отправлена на модерацию',
        'vacancy.withdraw' => 'Вакансия снята с публикации',
        'vacancy.restore' => 'Вакансия возвращена в публикацию',
        'security.probe' => 'Подозрительный запрос',
    ];

    /** Никогда не роняет основной сценарий: сбой журнала не должен ломать вход или админку. */
    public static function record(string $event, ?string $userId = null, ?string $subjectType = null, ?string $subjectId = null, array $details = []): void
    {
        try {
            $req = request();
            static::create([
                'event' => $event,
                'user_id' => $userId ?? auth()->id(),
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'ip' => $req?->ip(),
                'user_agent' => Str::limit((string) $req?->userAgent(), 250, ''),
                'details' => $details ?: null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Хэш текущих текстов согласий: доказательство, какую редакцию видел пользователь. */
    public static function consentHash(): string
    {
        $text = '';
        foreach (['consent.txt', 'distribution.txt', 'privacy.txt'] as $f) {
            $path = base_path('docs/legal/'.$f);
            $text .= is_file($path) ? file_get_contents($path) : '';
        }

        return substr(hash('sha256', $text), 0, 16);
    }

    /** Хэш текста согласия на рассылку. */
    public static function mailingHash(): string
    {
        $path = base_path('docs/legal/mailing.txt');

        return substr(hash('sha256', is_file($path) ? file_get_contents($path) : ''), 0, 16);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
