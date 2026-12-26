<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Rules\RuEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Регистрация физического лица (в том числе самозанятого). Только с российской почтой. Исполнителем становятся из кабинета. */
#[Layout('components.layouts.auth')]
class RegisterAccount extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $agree = false;
    public bool $consent = false;
    public bool $mailing = false;

    /** Пришли по ссылке «Стать исполнителем»: после подтверждения почты ведём к созданию профиля. */
    #[Url(as: 'services')]
    public bool $wantsServices = false;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:100',
            'email' => ['bail', 'required', 'email', 'max:255', new \App\Rules\EmailNotReserved, 'unique:users,email', new RuEmail, new \App\Rules\MailDomain],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'agree' => 'accepted',
            'consent' => 'accepted',
        ];
    }

    protected function messages(): array
    {
        return [
            'email.unique' => 'Этот email уже зарегистрирован. Войдите или укажите другой.',
            'agree.accepted' => 'Нужно принять пользовательское соглашение и правила.',
            'consent.accepted' => 'Нужно согласие на обработку персональных данных.',
        ];
    }

    /** Ошибка под полем снимается сразу, как только человек поправил значение (поля отправляются при выходе из поля). */
    public function updated($property): void
    {
        if ($property === 'email') {
            $this->email = mb_strtolower(trim($this->email)); // проверка «уже зарегистрирован» без учёта регистра
        }
        $field = $property === 'password_confirmation' ? 'password' : $property;

        if ($field === 'email' || $this->getErrorBag()->has($field)) {
            $this->validateOnly($field);
        }
    }

    public function register()
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->validate();

        // Не больше 5 регистраций в час с одного адреса
        $rlKey = 'register:'.request()->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rlKey, 5)) {
            $this->addError('email', 'Слишком много регистраций с вашего адреса. Попробуйте через '.ceil(\Illuminate\Support\Facades\RateLimiter::availableIn($rlKey) / 60).' мин.');
            return null;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($rlKey, 3600);


        $user = User::create([
            'name' => $this->name,
            'email' => Str::lower(trim($this->email)),
            'password' => $this->password,
            'role' => User::ROLE_CUSTOMER,
            'consent_at' => now(),
            'consent_version' => config('slonj.consent_version'),
        ]);

        \App\Models\AdLink::attributeRegistration($user);

        if ($this->mailing) {
            $user->setMailing(true);
        }

        event(new Registered($user));
        app(\App\Services\AdminNotificationService::class)->userRegistered($user, (bool) $this->wantsServices);
        Auth::login($user);
        app(\App\Services\TwoFactorService::class)->markPassed($user);
        \App\Models\AccessLog::record('consent.given', $user->id, 'user', $user->id, ['version' => config('slonj.consent_version'), 'text_hash' => \App\Models\AccessLog::consentHash(), 'consents' => ['personal_data', 'terms']]);
        session()->regenerate();

        if ($this->wantsServices) {
            session(['wants_services' => true]);
        }

        $this->redirectRoute('verification.notice');
    }

    public function render()
    {
        return view('livewire.auth.register-account')->title('Регистрация физического лица');
    }
}
