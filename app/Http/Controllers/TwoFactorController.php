<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $tf)
    {
    }

    public function show(Request $request)
    {
        $user = $request->user();

        if ($this->tf->passed($request, $user) || ! $this->tf->enabled()) {
            return redirect()->intended($user->homeUrl());
        }

        // Первый заход на страницу в этом входе: отправляем код
        if (! $request->session()->get('2fa_sent')) {
            $this->dispatchCode($request);
        }

        return view('auth.two-factor', [
            'email' => $this->mask($user->email),
            'wait' => $this->tf->secondsToResend($user),
            'trust' => (bool) $request->session()->get('2fa_trust', false),
        ]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:4']], [
            'code.required' => 'Введите код из письма.',
            'code.digits' => 'Код состоит из 4 цифр.',
        ]);

        $user = $request->user();
        $key = '2fa:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['code' => 'Слишком много попыток. Подождите '.RateLimiter::availableIn($key).' сек.']);
        }

        if (! $this->tf->check($user, (string) $request->input('code'))) {
            RateLimiter::hit($key, 600);

            return back()->withErrors(['code' => 'Неверный или просроченный код. Можно запросить новый.']);
        }

        RateLimiter::clear($key);
        $this->tf->markPassed($user);

        if ($request->boolean('trust')) {
            $this->tf->trustDevice($request, $user);
        }
        $request->session()->forget(['2fa_sent', '2fa_trust']);

        return redirect()->intended($user->homeUrl());
    }

    public function resend(Request $request)
    {
        $user = $request->user();

        if ($this->tf->secondsToResend($user) > 0) {
            return back()->withErrors(['code' => 'Новый код можно запросить через минуту после предыдущего.']);
        }

        if ($request->has('trust')) {
            $request->session()->put('2fa_trust', $request->boolean('trust'));
        }

        return $this->dispatchCode($request) ?? back()->with('status', 'Новый код отправлен.');
    }

    private function dispatchCode(Request $request)
    {
        try {
            $this->tf->send($request->user());
            $request->session()->put('2fa_sent', true);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['code' => 'Не удалось отправить письмо. Попробуйте ещё раз чуть позже.']);
        }

        return null;
    }

    private function mask(string $email): string
    {
        [$name, $domain] = explode('@', $email) + [1 => ''];

        return mb_substr($name, 0, 2).'***@'.$domain;
    }
}
