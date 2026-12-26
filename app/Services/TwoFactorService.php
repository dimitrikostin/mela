<?php

namespace App\Services;

use App\Mail\LoginCodeMail;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Вход с кодом из письма. Доверенный браузер (30 дней) код не запрашивает. */
class TwoFactorService
{
    public const COOKIE = 'slj_td';
    public const TRUST_DAYS = 30;
    public const CODE_TTL_MIN = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;

    /** Включён, если не выключен в .env и почта реально отправляется (иначе все остались бы без входа). */
    public function enabled(): bool
    {
        if (\App\Support\TestMode::twoFactorOff()) {
            return false;
        }

        return config('slonj.two_factor', true) && ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    public function passed(Request $request, User $user): bool
    {
        return (string) $request->session()->get('2fa_ok') === (string) $user->id;
    }

    public function markPassed(User $user): void
    {
        session(['2fa_ok' => $user->id]);
    }

    public const REMEMBER_COOKIE = 'slj_rm';

    /**
     * Cookie доверенного браузера хранит записи для нескольких пользователей сразу («id|токен,id|токен»):
     * с одного браузера могут входить разные люди (семья, представитель компании со своим личным аккаунтом).
     *
     * @return array<string,string> id пользователя => токен
     */
    private function cookieEntries(Request $request): array
    {
        $raw = $request->cookie(self::COOKIE);
        $out = [];

        if (! is_string($raw)) {
            return $out;
        }

        foreach (explode(',', $raw) as $part) {
            if (str_contains($part, '|')) {
                [$uid, $token] = explode('|', $part, 2);
                if ($uid !== '' && strlen($token) >= 30) {
                    $out[$uid] = $token;
                }
            }
        }

        return $out;
    }

    /** Список пользователей, для которых в этом браузере ставили «Запомнить меня» (в cookie только id, не секрет). */
    public function rememberedIds(Request $request): array
    {
        $raw = $request->cookie(self::REMEMBER_COOKIE);

        return is_string($raw) ? array_values(array_filter(explode(',', $raw))) : [];
    }

    public function rememberUser(Request $request, User $user): void
    {
        $ids = array_values(array_unique(array_merge(array_diff($this->rememberedIds($request), [$user->id]), [$user->id])));
        Cookie::queue(Cookie::make(self::REMEMBER_COOKIE, implode(',', array_slice($ids, -10)), 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));
    }

    /** Проверка cookie доверенного браузера; продлевает отметку использования (если $touch). */
    public function trustedByCookie(Request $request, User $user, bool $touch = true): bool
    {
        $token = $this->cookieEntries($request)[(string) $user->id] ?? null;
        if (! $token) {
            return false;
        }

        $row = DB::table('trusted_devices')
            ->where('user_id', $user->id)->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
        if (! $row) {
            return false;
        }
        if ($touch) {
            DB::table('trusted_devices')->where('id', $row->id)->update(['last_used_at' => now()]);
        }

        return true;
    }

    public function trustDevice(Request $request, User $user): void
    {
        $token = Str::random(40);
        DB::table('trusted_devices')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'ip' => $request->ip(),
            'last_used_at' => now(),
            'expires_at' => now()->addDays(self::TRUST_DAYS),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        // Записи других пользователей этого браузера сохраняем; свою заменяем новой
        $entries = $this->cookieEntries($request);
        unset($entries[(string) $user->id]);
        $entries[(string) $user->id] = $token;
        $entries = array_slice($entries, -8, null, true);
        $value = implode(',', array_map(fn ($uid, $t) => $uid.'|'.$t, array_keys($entries), $entries));
        Cookie::queue(Cookie::make(self::COOKIE, $value, self::TRUST_DAYS * 24 * 60, '/', null, $request->isSecure(), true, false, 'lax'));
        AccessLog::record('2fa.trusted', $user->id);
    }

    /** Сброс всех доверенных браузеров (например, после смены пароля). */
    public function forgetDevices(User $user): void
    {
        DB::table('trusted_devices')->where('user_id', $user->id)->delete();
    }

    public function secondsToResend(User $user): int
    {
        $last = DB::table('login_codes')->where('user_id', $user->id)->latest('id')->value('sent_at');

        return $last ? max(0, self::RESEND_SECONDS - now()->diffInSeconds($last, true)) : 0;
    }

    /** Создаёт и отправляет новый код; прежние коды аннулируются. Письмо уходит сразу, без очереди. */
    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        DB::table('login_codes')->where('user_id', $user->id)->delete();
        DB::table('login_codes')->insert([
            'user_id' => $user->id,
            'code_hash' => $this->hash($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::CODE_TTL_MIN),
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Mail::to($user->email)->send(new LoginCodeMail($code, self::CODE_TTL_MIN));
        AccessLog::record('2fa.sent', $user->id);
    }

    /** true — код верный. Пять неверных попыток аннулируют код. */
    public function check(User $user, string $input): bool
    {
        $row = DB::table('login_codes')->where('user_id', $user->id)->latest('id')->first();
        if (! $row || now()->greaterThan($row->expires_at) || $row->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! hash_equals($row->code_hash, $this->hash(trim($input)))) {
            DB::table('login_codes')->where('id', $row->id)->increment('attempts');
            AccessLog::record('2fa.fail', $user->id);

            return false;
        }

        DB::table('login_codes')->where('user_id', $user->id)->delete();
        AccessLog::record('2fa.ok', $user->id);

        return true;
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
