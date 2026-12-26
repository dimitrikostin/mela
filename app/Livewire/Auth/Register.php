<?php

namespace App\Livewire\Auth;

use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Industry;
use App\Models\User;
use App\Rules\Inn;
use App\Services\AdminNotificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.auth')]
#[Title('Регистрация компании')]
class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $company_name = '';
    public $company_type_id = '';
    public $industry_id = '';
    public string $company_type_other = '';
    public string $industry_other = '';
    public string $inn = '';
    public string $city = '';
    public string $website = '';
    public bool $agree = false;
    public bool $consent = false;
    public bool $consentPublic = false;
    public bool $mailing = false;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:100',
            'email' => ['bail', 'required', 'email', 'max:255', new \App\Rules\EmailNotReserved, 'unique:users,email', new \App\Rules\MailDomain],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'company_name' => 'required|string|min:2|max:200',
            'company_type_id' => 'required|exists:company_types,id',
            'industry_id' => 'required|exists:industries,id',
            'company_type_other' => [Rule::requiredIf(fn () => $this->typeIsOther()), 'nullable', 'string', 'min:2', 'max:100'],
            'industry_other' => [Rule::requiredIf(fn () => $this->industryIsOther()), 'nullable', 'string', 'min:2', 'max:100'],
            'inn' => ['required', new Inn, 'unique:companies,inn', function ($a, $v, $fail) {
                if (\App\Models\ExecutorProfile::where('inn', $v)->exists()) {
                    $fail('Исполнитель с таким ИНН уже зарегистрирован. Один ИНН — один аккаунт: войдите в него, а компании можно подключить из аккаунта, зарегистрированного на этот ИНН.');
                }
            }],
            'city' => 'nullable|string|max:100',
            'website' => 'nullable|url:http,https|max:255',
            'agree' => 'accepted',
            'consent' => 'accepted',
            'consentPublic' => 'accepted',
        ];
    }

    private function typeIsOther(): bool
    {
        return $this->company_type_id !== '' && CompanyType::whereKey($this->company_type_id)->where('code', 'other')->exists();
    }

    private function industryIsOther(): bool
    {
        return $this->industry_id !== '' && Industry::whereKey($this->industry_id)->where('name', 'Другое')->exists();
    }

    /**
     * Ошибка под полем снимается сразу, как только человек поправил значение (поля отправляются при выходе из поля).
     * Поля, где ошибки ещё не было, проверяем только для почты, ИНН и названия.
     */
    public function updated($property): void
    {
        if ($property === 'email') {
            $this->email = mb_strtolower(trim($this->email)); // проверка «уже зарегистрирован» без учёта регистра
        }
        $field = $property === 'password_confirmation' ? 'password' : $property;

        if ($field === 'website') {
            $this->resetErrorBag('website'); // адрес приводится к виду https://… при отправке формы
            return;
        }

        if (in_array($field, ['email', 'inn', 'company_name'], true) || $this->getErrorBag()->has($field)) {
            $this->validateOnly($field);
        }

        // Выбрали другой тип или сферу: ошибка у поля «Укажите…» устарела
        if (in_array($field, ['company_type_id', 'industry_id'], true)) {
            $this->resetErrorBag(['company_type_other', 'industry_other']);
        }
    }

    public function register()
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->website = \App\Support\WebUrl::normalize($this->website);
        $this->validate();

        // Не больше 5 регистраций в час с одного адреса
        $rlKey = 'register:'.request()->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rlKey, 5)) {
            $this->addError('email', 'Слишком много регистраций с вашего адреса. Попробуйте через '.ceil(\Illuminate\Support\Facades\RateLimiter::availableIn($rlKey) / 60).' мин.');
            return null;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($rlKey, 3600);

        // Длина ИНН должна соответствовать типу: у ИП 12 цифр, у организаций 10
        $type = CompanyType::findOrFail($this->company_type_id);
        $len = strlen($this->inn);

        if (in_array($type->code, ['ip', 'selfemployed'], true) && $len !== 12) {
            $this->addError('inn', 'У ИП и самозанятых ИНН состоит из 12 цифр.');
            return;
        }
        if (in_array($type->code, ['ooo', 'ao', 'pao', 'nko'], true) && $len !== 10) {
            $this->addError('inn', 'У организаций ИНН состоит из 10 цифр.');
            return;
        }

        $company = null;

        $typeOther = $this->typeIsOther();
        $industryOther = $this->industryIsOther();

        $user = DB::transaction(function () use (&$company, $typeOther, $industryOther) {
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => $this->password,
                'role' => User::ROLE_COMPANY,
                'consent_at' => now(),
                'consent_version' => config('slonj.consent_version'),
                'consent_distribution_at' => now(),
            ]);

            $company = Company::create([
                'user_id' => $user->id,
                'company_type_id' => $this->company_type_id,
                'industry_id' => $this->industry_id,
                'company_type_other' => $typeOther ? trim($this->company_type_other) : null,
                'industry_other' => $industryOther ? trim($this->industry_other) : null,
                'name' => $this->company_name,
                'inn' => $this->inn,
                'contact_email' => $this->email,
                'city' => $this->city ?: null,
                'website' => $this->website ?: null,
                'verification_status' => 'draft', // на проверку уйдёт после заполнения профиля
            ]);

            return $user;
        });

        \App\Models\AdLink::attributeRegistration($user);
        app(AdminNotificationService::class)->companyRegistered($company);

        if ($this->mailing) {
            $user->setMailing(true);
        }

        event(new Registered($user));
        Auth::login($user);
        app(\App\Services\TwoFactorService::class)->markPassed($user);
        \App\Models\AccessLog::record('consent.given', $user->id, 'user', $user->id, ['version' => config('slonj.consent_version'), 'text_hash' => \App\Models\AccessLog::consentHash(), 'consents' => ['personal_data', 'distribution', 'terms']]);
        session()->regenerate();

        $this->redirectRoute('verification.notice');
    }

    public function render()
    {
        return view('livewire.auth.register', [
            'types' => CompanyType::where('is_active', true)->orderBy('sort')->get(),
            'industries' => Industry::where('is_active', true)->orderBy('sort')->get(),
            'typeOther' => $this->typeIsOther(),
            'industryOther' => $this->industryIsOther(),
        ]);
    }
}
