<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.auth')]
#[Title('Вход')]
class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;
    public bool $trust = false;

    /** Этот браузер уже доверенный / «Запомнить меня» уже отмечали для введённого email: чекбоксы не показываем. */
    public bool $trusted = false;
    public bool $remembered = false;

    public function updatedEmail(): void
    {
        $this->detectBrowser();
    }

    private function detectBrowser(): void
    {
        $this->trusted = false;
        $this->remembered = false;
        $user = filter_var($this->email, FILTER_VALIDATE_EMAIL) ? \App\Models\User::where('email', Str::lower(trim($this->email)))->first() : null;

        if ($user) {
            $tf = app(\App\Services\TwoFactorService::class);
            $this->trusted = $tf->trustedByCookie(request(), $user, false);
            $this->remembered = in_array($user->id, $tf->rememberedIds(request()), true);
        }
    }

    /** Пришли по ссылке «Войти» со страницы сайта: после входа вернём на неё, а не в кабинет. */
    public function mount(): void
    {
        // Пришли по ссылке из письма (подтверждение почты, смена пароля): подставляем адрес
        if (session()->has('login_email')) {
            $this->email = (string) session('login_email');
            $this->detectBrowser();
        }

        if (session()->has('url.intended')) {
            return;
        }

        $ref = (string) request()->headers->get('referer', '');
        $parts = $ref !== '' ? parse_url($ref) : false;

        if (! $parts || empty($parts['host']) || strcasecmp($parts['host'], request()->getHost()) !== 0) {
            return;
        }

        $path = $parts['path'] ?? '/';

        if (preg_match('#^/(login|register|logout|forgot|reset|email|verify|livewire|error-report)#', $path)) {
            return;
        }

        session(['url.intended' => $ref]);
    }

    protected function rules(): array
    {
        return [
            'email' => 'required|email|max:255',
            'password' => 'required|string',
        ];
    }

    public function login()
    {
        $this->validate();

        $key = Str::lower($this->email).'|'.request()->ip();

        // Второй счётчик — по одному email со всех адресов: перебор пароля через много IP
        $emailKey = 'login-email:'.Str::lower($this->email);

        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($emailKey, 20)) {
            $sec = max(RateLimiter::availableIn($key), RateLimiter::tooManyAttempts($emailKey, 20) ? RateLimiter::availableIn($emailKey) : 0);
            throw ValidationException::withMessages(['email' => "Слишком много попыток. Повторите через {$sec} сек."]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key);
            RateLimiter::hit($emailKey, 3600);
            \App\Models\AccessLog::record('login.fail', null, null, null, ['email' => Str::lower($this->email)]);
            throw ValidationException::withMessages(['email' => 'Неверный email или пароль.']);
        }

        // Администратор входит только на домене админки и с разрешённого IP; иначе — как неверный пароль (не раскрываем, что это админ)
        if (auth()->user()->isAdmin() && (! \App\Support\SiteSettings::adminIpAllowed((string) request()->ip())
            || (\App\Support\SiteSettings::adminHost() !== '' && ! \App\Support\SiteSettings::onAdminHost()))) {
            \App\Models\AccessLog::record('login.admin_blocked', auth()->id(), null, null, ['host' => request()->getHost()]);
            Auth::logout();
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => 'Неверный email или пароль.']);
        }

        RateLimiter::clear($key);
        $tf = app(\App\Services\TwoFactorService::class);
        $user = auth()->user();

        // Если в этом браузере уже отмечали «Запомнить меня» для этого пользователя, повторно не спрашиваем
        if (! $this->remember && in_array($user->id, $tf->rememberedIds(request()), true)) {
            Auth::login($user, true);
        } elseif ($this->remember) {
            $tf->rememberUser(request(), $user);
        }

        session()->regenerate();
        session(['2fa_trust' => $this->trust]);
        session()->forget('2fa_sent');
        \App\Models\AccessLog::record('login.ok', auth()->id());

        // Пришли по прямой ссылке (нет страницы, откуда зашли) — на главную
        $this->redirectIntended('/');
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
