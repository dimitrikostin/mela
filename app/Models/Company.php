<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    use SoftDeletes;

    protected $guarded = [];

    public const STATUSES = [
        'draft' => 'Заполняет профиль',
        'pending' => 'Ожидает проверки',
        'approved' => 'Подтверждена',
        'rejected' => 'Отклонена',
        'blocked' => 'Заблокирована',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    /** Логотип для публики: пока админ не принял новый логотип, его не показываем. */
    public function logoUrl(): ?string
    {
        return $this->logo_path && ! $this->logo_pending ? \Illuminate\Support\Facades\Storage::disk(config('slonj.media.disk'))->url($this->logo_path) : null;
    }

    /** Логотип для владельца и админа (виден и на проверке). */
    public function logoPreviewUrl(): ?string
    {
        return $this->logo_path ? \Illuminate\Support\Facades\Storage::disk(config('slonj.media.disk'))->url($this->logo_path) : null;
    }

    /** Логотип появился там, где его не было: у подтверждённой компании он уходит на проверку админу. */
    public function logoAdded(bool $hadLogo): void
    {
        if ($hadLogo || ! $this->logo_path || $this->verification_status !== 'approved') {
            return;
        }

        $this->forceFill(['logo_pending' => true])->save();
        app(\App\Services\AdminNotificationService::class)->companyLogoAdded($this);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Тип для показа: если выбрано «Другое», то текст, который указал сам работодатель. */
    public function typeLabel(): string
    {
        return ($this->type?->code === 'other' && $this->company_type_other) ? $this->company_type_other : (string) $this->type?->name;
    }

    public function industryLabel(): string
    {
        return ($this->industry?->name === 'Другое' && $this->industry_other) ? $this->industry_other : (string) $this->industry?->name;
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(CompanyType::class, 'company_type_id');
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function credits(): HasMany
    {
        return $this->hasMany(PublicationCredit::class);
    }

    public function priorityCredits(): HasMany
    {
        return $this->hasMany(PriorityCredit::class);
    }

    /** Сколько суток приоритета ещё можно применить к вакансиям. */
    public function availablePriorityDays(): int
    {
        return (int) $this->priorityCredits()
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get()
            ->sum(fn ($c) => $c->remaining());
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(CompanyNotification::class);
    }

    public function profileChanges(): HasMany
    {
        return $this->hasMany(CompanyProfileChange::class);
    }

    public function supportThread(): HasOne
    {
        return $this->hasOne(SupportThread::class);
    }

    /** Совпадает ли домен почты пользователя с доменом сайта компании (null — сайта нет). */
    public function emailMatchesWebsite(): ?bool
    {
        if (! $this->website) {
            return null;
        }

        $host = strtolower((string) parse_url($this->website, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host);

        if ($host === '') {
            return null;
        }

        $domain = \App\Rules\MailDomain::domain((string) $this->user?->email);

        // Почта общего пользования (gmail.com и др.) не подтверждает компанию, даже если тот же домен указан как её сайт
        if ($this->emailIsPublic() || \App\Support\MailDomains::matches($host, 'public')) {
            return false;
        }

        return $domain !== '' && ($domain === $host || str_ends_with($domain, '.'.$host));
    }

    /** Почта пользователя на сервисе общего пользования (список правится в админке: «Почтовые домены»). */
    public function emailIsPublic(): bool
    {
        $domain = \App\Rules\MailDomain::domain((string) $this->user?->email);

        return $domain !== '' && \App\Support\MailDomains::matches($domain, 'public');
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim((string) $this->name), 0, 1)) ?: '•';
    }

    public function hue(): int
    {
        return crc32((string) $this->name) % 360;
    }

    public function isApproved(): bool
    {
        return $this->verification_status === 'approved';
    }

    /**
     * Шаги заполнения профиля компании: чем полнее профиль, тем больше доверия к вакансиям и быстрее проверка.
     *
     * @return array<int,array{label:string,hint:string,done:bool}>
     */
    public function profileSteps(): array
    {
        return [
            ['label' => 'Логотип', 'hint' => 'Вакансии с логотипом узнаваемее и вызывают больше доверия', 'done' => filled($this->logo_path)],
            ['label' => 'Описание компании', 'hint' => 'Пара абзацев о том, чем занимается компания (от 100 знаков)', 'done' => mb_strlen(trim((string) $this->description)) >= 100],
            ['label' => 'Сайт компании', 'hint' => 'Ссылка помогает быстрее подтвердить, что компания настоящая', 'done' => filled($this->website)],
            ['label' => 'Город', 'hint' => 'Показывается в карточке компании и помогает искать вакансии рядом', 'done' => filled($this->city)],
        ];
    }

    /** Компания ещё не отправлена на проверку (заполняет профиль). */
    public function isDraft(): bool
    {
        return $this->verification_status === 'draft';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->verification_status] ?? $this->verification_status;
    }

    public function badgeClass(): string
    {
        return ['approved' => 'badge-ok', 'rejected' => 'badge-danger', 'blocked' => 'badge-danger'][$this->verification_status] ?? 'badge-warn';
    }

    public function availableCredits(): int
    {
        return (int) $this->credits()
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get()
            ->sum(fn ($c) => $c->total - $c->used);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->with('plan')
            ->whereIn('status', ['active', 'canceled'])
            ->where('current_period_end', '>', now())
            ->latest('id')
            ->first();
    }
}
