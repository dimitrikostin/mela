<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Восстановление пароля по ссылке из письма. */
class PasswordResetController extends Controller
{
    private const COOLDOWN = 120;   // секунд до повторной отправки
    private const PER_HOUR = 5;     // запросов в час на пару «адрес + IP»

    private function keys(Request $request, string $email): array
    {
        $k = sha1($email.'|'.$request->ip());

        return ['pwreset-cd:'.$k, 'pwreset-hr:'.$k];
    }

    public function forgot(Request $request)
    {
        $sent = session('pwreset');

        // После отправки показываем не форму, а подтверждение с обратным отсчётом; ?again=1 возвращает форму
        if ($sent && time() - (int) ($sent['at'] ?? 0) < 900 && ! $request->boolean('again')) {
            [$cd, $hr] = $this->keys($request, $sent['email']);

            return view('auth.forgot-password', [
                'sentEmail' => $sent['email'],
                'seconds' => RateLimiter::availableIn($cd) ?: 0,
                'limitReached' => RateLimiter::tooManyAttempts($hr, self::PER_HOUR),
                'limitMinutes' => (int) ceil(RateLimiter::availableIn($hr) / 60),
                'left' => RateLimiter::remaining($hr, self::PER_HOUR),
            ]);
        }

        return view('auth.forgot-password', ['sentEmail' => null, 'prefill' => $sent['email'] ?? old('email')]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        $email = Str::lower(trim($data['email']));
        [$cd, $hr] = $this->keys($request, $email);

        session(['pwreset' => ['email' => $email, 'at' => time()]]);

        // Лимиты не зависят от того, есть ли такой адрес: ответ одинаковый, выяснить, кто зарегистрирован, нельзя
        if (RateLimiter::tooManyAttempts($hr, self::PER_HOUR) || RateLimiter::tooManyAttempts($cd, 1)) {
            return redirect()->route('password.request');
        }

        RateLimiter::hit($hr, 3600);
        RateLimiter::hit($cd, self::COOLDOWN);

        $user = User::where('email', $email)->first();
        if ($user) {
            Password::sendResetLink(['email' => $email]);
            AccessLog::record('password.reset.sent', $user->id);
        }

        return redirect()->route('password.request');
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request, TwoFactorService $tf)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [], ['password' => 'пароль']);

        $userId = null;
        $status = Password::reset(
            ['email' => Str::lower(trim($request->input('email'))), 'password' => $request->input('password'), 'password_confirmation' => $request->input('password_confirmation'), 'token' => $request->input('token')],
            function (User $user, string $password) use ($tf, &$userId) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                // Старые входы и доверенные браузеры после смены пароля недействительны
                $tf->forgetDevices($user);
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $userId = $user->id;
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Ссылка недействительна или устарела. Запросите новую.']);
        }

        AccessLog::record('password.reset', $userId);

        return redirect()->route('login')
            ->with('status', 'Пароль изменён. Войдите с новым паролем: мы отправим код на почту.')
            ->with('login_email', Str::lower(trim($request->input('email'))));
    }
}
