<?php

namespace App\Services;

use App\Models\ErrorReport;
use Illuminate\Support\Str;
use Throwable;

/** Записывает необработанные ошибки в базу, чтобы администратор видел их в админке. Сбой самого журнала никогда не ломает ответ. */
class ErrorLogger
{
    public static function record(Throwable $e): ?ErrorReport
    {
        // Ошибки консоли администратора (tinker/psysh, например без HOME) — не ошибки сайта
        if (app()->runningInConsole() && str_contains(str_replace('\\', '/', $e->getFile()), '/psy/psysh/')) {
            return null;
        }

        try {
            $request = request();
            $fingerprint = sha1(get_class($e).'|'.$e->getFile().'|'.$e->getLine());
            $path = '/'.ltrim((string) $request->path(), '/');
            $user = auth()->id();
            $now = now();

            $report = ErrorReport::where('fingerprint', $fingerprint)->first();

            if ($report) {
                $reopen = $report->status === 'resolved';
                $report->forceFill([
                    'occurrences' => $report->occurrences + 1,
                    'last_seen_at' => $now,
                    'method' => $request->method(),
                    'path' => mb_substr($path, 0, 500),
                    'user_id' => $user,
                    'message' => mb_substr((string) $e->getMessage(), 0, 2000),
                    'trace' => mb_substr($e->getTraceAsString(), 0, 20000),
                    'status' => $reopen ? 'new' : $report->status,
                    'resolved_at' => $reopen ? null : $report->resolved_at,
                ])->save();

                if ($reopen) {
                    self::notifyAdmins($report, true);
                }
            } else {
                $report = ErrorReport::create([
                    'fingerprint' => $fingerprint,
                    'public_token' => Str::random(32),
                    'exception' => mb_substr(get_class($e), 0, 255),
                    'message' => mb_substr((string) $e->getMessage(), 0, 2000),
                    'file' => mb_substr(str_replace(base_path().'/', '', $e->getFile()), 0, 500),
                    'line' => $e->getLine(),
                    'trace' => mb_substr($e->getTraceAsString(), 0, 20000),
                    'method' => $request->method(),
                    'path' => mb_substr($path, 0, 500),
                    'user_id' => $user,
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                ]);

                self::notifyAdmins($report, false);
            }

            // Страница ошибки возьмёт отсюда код обращения
            $request->attributes->set('error_report', $report);

            return $report;
        } catch (Throwable) {
            return null; // журнал недоступен (например, база): основная ошибка всё равно попадёт в laravel.log
        }
    }

    /**
     * Ошибка проверки формы, которую пользователь не может понять и исправить: в тексте имя поля латиницей
     * («work section»), то есть у поля нет русского названия или неверное правило. Обычные подсказки («Введите email»)
     * не пишем. Один и тот же сбой — одна запись; за 10 минут не чаще одной записи на ту же ошибку (без нагрузки на базу).
     *
     * @param  array<int,string>  $messages
     */
    public static function recordValidation(string $where, array $messages): void
    {
        try {
            $technical = array_values(array_filter($messages, fn ($m) => preg_match('/«[A-Za-z][A-Za-z0-9 _.\-*]*»/u', (string) $m)));

            if (! $technical) {
                return;
            }

            $fingerprint = sha1('validation|'.$where.'|'.implode('|', $technical));

            if (! \Illuminate\Support\Facades\Cache::add('errlog.val.'.$fingerprint, 1, 600)) {
                return;
            }

            $request = request();
            $now = now();
            $text = mb_substr(implode(' ', $technical), 0, 2000);
            $report = ErrorReport::where('fingerprint', $fingerprint)->first();

            if ($report) {
                $report->forceFill(['occurrences' => $report->occurrences + 1, 'last_seen_at' => $now, 'user_id' => auth()->id(),
                    'status' => $report->status === 'resolved' ? 'new' : $report->status])->save();
                return;
            }

            ErrorReport::create([
                'fingerprint' => $fingerprint,
                'public_token' => Str::random(32),
                'exception' => 'ValidationException',
                'message' => $text,
                'file' => mb_substr($where, 0, 500),
                'line' => 0,
                'trace' => 'Ошибка проверки формы (поле без понятного названия или неверное правило): '.$text,
                'method' => $request->method(),
                'path' => mb_substr('/'.ltrim((string) $request->path(), '/'), 0, 500),
                'user_id' => auth()->id(),
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]);
        } catch (Throwable) {
            // журнал не должен ломать страницу
        }
    }

    private static function notifyAdmins(ErrorReport $report, bool $again): void
    {
        try {
            app(AdminNotificationService::class)->notify(
                'danger',
                $again ? 'Ошибка на сайте повторилась' : 'Ошибка на сайте',
                $report->shortClass().': '.mb_substr((string) $report->message, 0, 160).' ('.$report->file.':'.$report->line.')',
                route('admin.errors', ['open' => $report->id], false),
            );
        } catch (Throwable) {
            // уведомление не критично
        }
    }
}
