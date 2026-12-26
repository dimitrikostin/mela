<?php

namespace App\Services;

use App\Mail\SimpleNotice;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Уведомление пользователя: запись в разделе «Уведомления» (значок в меню) и письмо.
 * Писем не больше slonj.chat.mail_per_minute в минуту на получателя; запись в кабинете создаётся всегда.
 */
class Notifier
{
    public function notify(User $user, string $kind, string $title, string $body, ?string $url = null, string $action = 'Открыть'): void
    {
        $url = \App\Support\PublicUrl::fix($url);

        // У компании один кабинет и одна лента уведомлений: события по услугам и заказам попадают туда же, где видны значки в меню
        if ($user->company) {
            app(NotificationService::class)->notify($user->company, in_array($kind, ['info', 'success', 'warning', 'danger'], true) ? $kind : 'info', $title, $body, $url);
        } else {
            UserNotification::create(['user_id' => $user->id, 'kind' => $kind, 'title' => $title, 'body' => $body, 'url' => $url]);
        }

        if (! $user->hasVerifiedEmail()) {
            return;
        }

        $key = 'notify-mail-rate:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('slonj.chat.mail_per_minute', 10))) {
            return;
        }
        RateLimiter::hit($key, 60);

        try {
            Mail::to($user->email)->queue(new SimpleNotice($title.' — мела.рф', $title, $body, $action, $url ?: route('me.notifications')));
        } catch (\Throwable $e) {
            report($e); // сбой почты не должен ломать действие пользователя
        }
    }

    public static function unread(?User $user): int
    {
        return $user ? UserNotification::where('user_id', $user->id)->whereNull('read_at')->count() : 0;
    }
}
