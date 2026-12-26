<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    use Notifiable, SoftDeletes;

    /** Почта всегда хранится строчными буквами и без пробелов: Ivan@Mail.ru и ivan@mail.ru — один аккаунт. */
    protected function email(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(set: fn ($v) => $v === null ? null : mb_strtolower(trim((string) $v)));
    }

    public const ROLE_COMPANY = 'company';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_EXECUTOR = 'executor';
    public const ROLE_CUSTOMER = 'customer';

    protected $fillable = ['name', 'email', 'password', 'role', 'email_verified_at', 'consent_at', 'consent_version', 'consent_distribution_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'consent_at' => 'datetime',
            'consent_distribution_at' => 'datetime',
            'mailing_consent_at' => 'datetime',
            'mailing_revoked_at' => 'datetime',
            'self_deleted_at' => 'datetime',
            'data_exported_at' => 'datetime',
            'password' => 'hashed',
            'admin_super' => 'boolean',
            'admin_permissions' => 'array',
        ];
    }

    /** Письмо подтверждения почты: оформленное, со ссылкой, которая работает и без входа в аккаунт. */
    public function sendEmailVerificationNotification(): void
    {
        $hours = 48;
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addHours($hours), [
            'id' => $this->getKey(),
            'hash' => sha1($this->getEmailForVerification()),
        ]);

        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\VerifyEmailMail($url, $this->name, $hours));
    }

    public function sendPasswordResetNotification($token): void
    {
        $url = route('password.reset', ['token' => $token, 'email' => $this->email]);
        $minutes = (int) config('auth.passwords.users.expire', 60);

        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\ResetPasswordMail($url, $this->email, $minutes));
    }

    /** Действует ли согласие на рекламную рассылку. */
    public function wantsMailing(): bool
    {
        return $this->mailing_consent_at !== null && $this->mailing_revoked_at === null;
    }

    /** Включает или отзывает согласие на рассылку; факт фиксируется в журнале доступа. */
    public function setMailing(bool $on): void
    {
        if ($on === $this->wantsMailing()) {
            return;
        }

        $this->forceFill($on
            ? ['mailing_consent_at' => now(), 'mailing_revoked_at' => null, 'mailing_token' => $this->mailing_token ?: \Illuminate\Support\Str::random(40)]
            : ['mailing_revoked_at' => now()])->save();

        \App\Models\AccessLog::record($on ? 'consent.given' : 'consent.revoked', $this->id, 'user', $this->id, [
            'consents' => ['mailing'],
            'version' => config('slonj.consent_version'),
            'text_hash' => \App\Models\AccessLog::mailingHash(),
        ]);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Суперадмин: все права, раздел «Администраторы»; понизить нельзя. */
    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && (bool) $this->admin_super;
    }

    /** Есть ли у администратора право на раздел. null — раздел для любого администратора; 'super' — только суперадмин. */
    public function canAdmin(?string $permission): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        if ($this->admin_super || $permission === null) {
            return true;
        }

        return $permission !== 'super' && in_array($permission, (array) $this->admin_permissions, true);
    }

    /** Раздел доступен администратору только для чтения (в правах отмечено «ro:<раздел>»): правки и решения запрещены. */
    public function adminReadOnly(?string $permission): bool
    {
        return $this->isAdmin() && ! $this->admin_super && $permission !== null && $permission !== 'super'
            && in_array('ro:'.$permission, (array) $this->admin_permissions, true);
    }

    /**
     * Заказчик: размещает заявки, пишет исполнителям, оформляет заказы. Это любой пользователь (не администратор) с российской почтой,
     * а также компания: её данные проверяет администратор по ИНН, поэтому домен почты для неё не важен.
     */
    public function isCustomer(): bool
    {
        return ! $this->isAdmin() && ($this->hasRuEmail() || $this->isCompany());
    }

    /** Есть профиль исполнителя. */
    public function isExecutor(): bool
    {
        return ! $this->isAdmin() && $this->executorProfile !== null;
    }

    /** Есть компания (работодатель). */
    public function isCompany(): bool
    {
        return ! $this->isAdmin() && $this->company !== null;
    }

    public function hasRuEmail(): bool
    {
        return \App\Rules\RuEmail::isRussian((string) $this->email);
    }

    /** Непрочитанные сообщения во всех беседах пользователя (для значка в меню). */
    public function unreadChats(): int
    {
        return (int) Conversation::where('customer_id', $this->id)->where('customer_status', 'active')->sum('customer_unread')
            + (int) Conversation::where('executor_user_id', $this->id)->where('executor_status', 'active')->sum('executor_unread');
    }

    public const DELETED_NAME = 'Удалённый аккаунт';

    /** Имя для других пользователей: отключённый или уничтоженный аккаунт показывается как «Удалённый аккаунт». */
    public function displayName(): string
    {
        return ($this->exists && ! $this->trashed()) ? (string) $this->name : self::DELETED_NAME;
    }

    /** Фабрика связи для переписки, заказов и отзывов: пользователь может быть отключён (soft delete) или уничтожен (null). */
    public static function placeholder(): \Closure
    {
        return fn (User $u) => $u->forceFill(['name' => self::DELETED_NAME, 'email' => '']);
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function executorProfile(): HasOne
    {
        return $this->hasOne(ExecutorProfile::class);
    }

    /** Куда вести пользователя после входа. */
    public function homeUrl(): string
    {
        return match (true) {
            $this->isAdmin() => route('admin.dashboard'),
            $this->isCompany() => route('cabinet.dashboard'),
            $this->isCustomer() || $this->isExecutor() => route('me.dashboard'),
            default => route('me.dashboard'),
        };
    }
}
