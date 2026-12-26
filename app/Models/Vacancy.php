<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Vacancy extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    use SoftDeletes;

    protected $table = 'vacancies';
    protected $guarded = [];

    public const STATUSES = [
        'draft' => 'Черновик',
        'pending' => 'На модерации',
        'approved' => 'Опубликована',
        'rejected' => 'Отклонена',
        'expired' => 'Срок истёк',
        'archived' => 'В архиве',
        'suspended' => 'Приостановлена',
    ];

    public const TYPES = [
        'full_time' => 'Полная занятость',
        'part_time' => 'Частичная занятость',
        'project' => 'Проектная работа',
        'consultation' => 'Консультация',
        'internship' => 'Стажировка',
    ];

    /** Формат работы: где выполняется работа. */
    public const FORMATS = [
        'remote' => 'Удалённо',
        'onsite' => 'В офисе / на месте',
        'hybrid' => 'Гибрид',
    ];

    protected function casts(): array
    {
        return [
            'admin_edit' => 'array',
            'review_prev' => 'array',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'priority_until' => 'datetime',
            'moderated_at' => 'datetime',
            'paused_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'withdrawn_published_at' => 'datetime',
            'withdrawn_expires_at' => 'datetime',
            'salary_fixed' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Срок изменился (одобрение, переопубликация, возобновление) — напоминания об окончании начинаются заново
        static::saving(function (Vacancy $v) {
            if ($v->isDirty('expires_at') && ! $v->isDirty('expiry_notice_days')) {
                $v->expiry_notice_days = null;
            }
        });

        static::creating(function (Vacancy $v) {
            $v->ref ??= \App\Support\RefCode::make(); // ref-номер для владельца и поддержки
            if (! $v->slug) {
                $base = Str::slug(Str::limit((string) $v->title, 60, '')) ?: 'vacancy';
                $v->slug = $base.'-'.Str::lower(Str::random(6));
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function geoCity(): BelongsTo
    {
        return $this->belongsTo(GeoCity::class, 'city_id');
    }

    public function boosts(): HasMany
    {
        return $this->hasMany(VacancyBoost::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'approved')
            ->where('expires_at', '>', now())
            ->whereHas('company', fn ($c) => $c->where('verification_status', 'approved'));
    }

    /** Другие активные вакансии той же компании (для страницы вакансии). */
    public function companyOthers(int $limit = 3)
    {
        return static::published()->with('company')
            ->where('company_id', $this->company_id)->where('id', '!=', $this->id)
            ->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * Похожие вакансии: та же категория → совпадение по ключевым словам названия → случайные из десяти последних.
     *
     * @return array{0:\Illuminate\Support\Collection,1:bool} [вакансии, найдены ли именно похожие]
     */
    public function similar(int $limit = 3): array
    {
        $found = collect();
        $base = fn () => static::published()->with('company')->where('id', '!=', $this->id);

        $found = $base()->where('job_category_id', $this->job_category_id)
            ->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get();

        if ($found->count() < $limit) {
            $words = collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $this->title)))
                ->filter(fn ($w) => mb_strlen($w) >= 4)->unique()->take(6)->values();

            if ($words->isNotEmpty()) {
                $more = $base()->whereNotIn('id', $found->pluck('id'))
                    ->whereRaw("search_vector @@ websearch_to_tsquery('russian', ?)", [$words->implode(' or ')])
                    ->orderByDesc('published_at')->orderByDesc('id')->limit($limit - $found->count())->get();
                $found = $found->concat($more);
            }
        }

        $hasSimilar = $found->isNotEmpty();

        if ($found->count() < $limit) {
            $pool = $base()->whereNotIn('id', $found->pluck('id'))
                ->orderByDesc('published_at')->orderByDesc('id')->limit(10)->get();
            $found = $found->concat($pool->shuffle()->take($limit - $found->count()));
        }

        return [$found->values(), $hasSimilar];
    }

    public function isPublished(): bool
    {
        return $this->status === 'approved'
            && $this->expires_at && $this->expires_at->isFuture()
            && $this->company && $this->company->isApproved();
    }

    /** Нужна ли новая публикация (кредит) при следующем одобрении */
    public function needsCredit(): bool
    {
        if (! $this->published_at || ! $this->expires_at) {
            return true;
        }

        // Пока срок «заморожен» на модерации, считаем остаток от момента паузы
        $ref = $this->paused_at ?? now();

        return $this->expires_at->lte($ref);
    }

    /** Отправка на модерацию: если оплаченный срок ещё идёт — останавливаем отсчёт. */
    public function prepareForModeration(): void
    {
        $this->pauseIfRunning();
        $this->status = 'pending';
        $this->moderation_note = null;
    }

    /** Возврат компании в черновики (правка админом). */
    public function returnToDraft(): void
    {
        $this->pauseIfRunning();
        $this->status = 'draft';
    }

    private function pauseIfRunning(): void
    {
        if ($this->published_at && ! $this->paused_at && ! $this->needsCredit()) {
            $this->paused_at = now();
        }
    }

    public static function formRules(): array
    {
        return [
            'title' => 'required|string|min:5|max:150',
            'job_category_id' => 'required|exists:job_categories,id',
            'employment_type' => 'required|in:'.implode(',', array_keys(self::TYPES)),
            'work_format' => 'required|in:'.implode(',', array_keys(self::FORMATS)),
            'city_id' => ['nullable', 'ulid', 'exists:geo_cities,id', 'required_if:work_format,onsite,hybrid'],
            'salary_from' => 'nullable|integer|min:0|max:100000000',
            'salary_to' => 'nullable|integer|min:0|max:100000000',
            'salary_fixed' => 'boolean',
            'external_url' => ['required', 'url:http,https', 'max:2048', 'regex:#^https?://#i'],
            'description' => ['required', 'string', 'max:20000', function ($attribute, $value, $fail) {
                $text = trim(html_entity_decode(strip_tags((string) $value)));
                if (mb_strlen($text) < 50) {
                    $fail('Описание должно содержать не менее 50 символов текста.');
                }
            }],
        ];
    }

    public function effectiveStatus(): string
    {
        if ($this->status === 'approved' && $this->expires_at && $this->expires_at->isPast()) {
            return 'expired';
        }
        return $this->status;
    }

    /** Окно, в течение которого снятие вакансии возвращает публикацию на баланс. */
    public static function withdrawGraceMinutes(): int
    {
        return max(0, (int) config('slonj.vacancy_withdraw_grace_minutes', 60));
    }

    /** Можно ли снять вакансию с возвратом публикации: она одобрена, оплачена конкретной публикацией и размещена недавно. */
    public function canWithdrawFree(): bool
    {
        return $this->effectiveStatus() === 'approved'
            && $this->paid_credit_id
            && $this->published_at
            && $this->published_at->gt(now()->subMinutes(self::withdrawGraceMinutes()));
    }

    /** Вакансия снята компанией в течение часа и лежит в неопубликованных. */
    public function isWithdrawn(): bool
    {
        return $this->status === 'draft' && $this->withdrawn_at !== null;
    }

    /** Отпечаток содержания (то, что видит соискатель и что проверяет модератор). */
    public function contentHash(): string
    {
        $keys = ['title', 'job_category_id', 'employment_type', 'work_format', 'salary_from', 'salary_to', 'salary_fixed', 'external_url', 'description', 'geo_city_id', 'city_id', 'city', 'region', 'is_remote'];
        $attrs = array_intersect_key($this->getAttributes(), array_flip($keys));
        ksort($attrs);

        return sha1(json_encode($attrs, JSON_UNESCAPED_UNICODE));
    }

    /** Снятую вакансию можно вернуть без модерации, пока её не меняли после одобрения. */
    public function canRestoreWithdrawn(): bool
    {
        return $this->isWithdrawn() && $this->withdrawn_hash && hash_equals($this->withdrawn_hash, $this->contentHash());
    }

    public function statusLabel(): string
    {
        if ($this->isWithdrawn()) {
            return 'Снята с публикации';
        }

        return self::STATUSES[$this->effectiveStatus()] ?? $this->status;
    }

    public function badgeClass(): string
    {
        return [
            'approved' => 'badge-ok',
            'pending' => 'badge-warn',
            'rejected' => 'badge-danger',
            'suspended' => 'badge-warn',
        ][$this->effectiveStatus()] ?? 'badge-muted';
    }

    /** Подготовка данных формы: город нужен только для работы на месте и гибрида; название города сохраняем рядом. */
    public static function normalizePlace(array &$data): void
    {
        if (($data['work_format'] ?? 'remote') === 'remote' || empty($data['city_id'])) {
            $data['city_id'] = null;
            $data['city'] = null;

            return;
        }

        $data['city_id'] = (string) $data['city_id'];
        $data['city'] = GeoCity::find($data['city_id'])?->name;
    }

    public function isRemote(): bool
    {
        return ($this->work_format ?: 'remote') === 'remote';
    }

    /** «Удалённо», «В офисе / на месте · Москва», «Гибрид · Казань». */
    public function formatLabel(): string
    {
        $label = self::FORMATS[$this->work_format ?: 'remote'] ?? self::FORMATS['remote'];

        return ($this->city && ! $this->isRemote()) ? $label.' · '.$this->city : $label;
    }

    /** Поля вакансии в виде текста для сравнения «было / стало». @return array<string,string> */
    public function reviewSnapshot(): array
    {
        $desc = (string) $this->description;
        $desc = preg_replace('#</(p|li|h3|h4|ul|ol)>|<br\s*/?>#i', "\n", $desc);
        $desc = trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags($desc), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return [
            'Название' => (string) $this->title,
            'Категория' => (string) (JobCategory::find($this->job_category_id)?->name ?? ''),
            'Тип занятости' => $this->typeLabel(),
            'Формат работы' => $this->formatLabel(),
            'Зарплата' => $this->salaryText(),
            'Ссылка на вакансию' => (string) $this->external_url,
            'Описание' => $desc,
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->employment_type] ?? $this->employment_type;
    }

    public function isPrioritized(): bool
    {
        return $this->priority_until && $this->priority_until->isFuture();
    }

    /**
     * Сколько ещё суток приоритета можно купить: от конца уже оплаченного приоритета (или от сейчас)
     * до конца срока публикации вакансии.
     */
    public function boostCapacityDays(): int
    {
        if (! $this->expires_at || ! $this->canPrioritize()) {
            return 0;
        }

        $start = ($this->priority_until && $this->priority_until->isFuture()) ? $this->priority_until : now();

        return (int) max(0, floor($start->diffInSeconds($this->expires_at, false) / 86400));
    }

    /**
     * Ведёт ли ссылка вакансии на сайт её компании (для модерации).
     * Совпадением считаются тот же домен или его поддомен (без www). null — у компании нет сайта.
     *
     * @return array{match:bool,link_host:string,site_host:string}|null
     */
    public function linkMatchesCompanySite(): ?array
    {
        $site = $this->company?->website;

        if (! $site) {
            return null;
        }

        $norm = fn (?string $url) => preg_replace('/^www\./', '', strtolower((string) parse_url(trim((string) $url), PHP_URL_HOST)));
        $siteHost = $norm($site);
        $linkHost = $norm($this->external_url);

        if ($siteHost === '') {
            return null;
        }

        $match = $linkHost !== '' && ($linkHost === $siteHost
            || str_ends_with($linkHost, '.'.$siteHost)
            || str_ends_with($siteHost, '.'.$linkHost));

        return ['match' => $match, 'link_host' => $linkHost, 'site_host' => $siteHost];
    }

    /** Приоритет можно применить, если вакансия опубликована и до конца публикации осталось не меньше заданного числа дней. */
    public function canPrioritize(): bool
    {
        return $this->isPublished() && $this->daysLeft() >= (int) config('slonj.priority_min_days_left', 5);
    }

    public function daysLeft(): int
    {
        if (! $this->expires_at) {
            return 0;
        }
        $ref = $this->paused_at ?? now();

        return (int) max(0, ceil($ref->diffInDays($this->expires_at, false)));
    }

    /**
     * Проверка и нормализация зарплаты из формы. Возвращает [поле, сообщение] при ошибке.
     * При «фиксированной» зарплате сумма хранится в salary_from, salary_to пуст.
     *
     * @return array{0:string,1:string}|null
     */
    public static function normalizeSalary(array &$data): ?array
    {
        $from = ($data['salary_from'] ?? '') === '' ? null : (int) $data['salary_from'];
        $to = ($data['salary_to'] ?? '') === '' ? null : (int) $data['salary_to'];
        $fixed = (bool) ($data['salary_fixed'] ?? false);

        if ($fixed) {
            if ($from && $to) {
                return ['salary_fixed', 'Фиксированную зарплату нельзя выбрать, если указаны и «от», и «до». Оставьте одну сумму.'];
            }
            $amount = $from ?: $to;
            if (! $amount) {
                return ['salary_from', 'Укажите сумму фиксированной зарплаты.'];
            }
            $from = $amount;
            $to = null;
        } elseif ($from && $to && $to < $from) {
            return ['salary_to', 'Зарплата «до» не может быть меньше зарплаты «от».'];
        }

        $data['salary_from'] = $from;
        $data['salary_to'] = $to;
        $data['salary_fixed'] = $fixed;

        return null;
    }

    public function salaryText(): string
    {
        $cur = $this->currency === 'RUB' ? '₽' : $this->currency;
        $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');

        if ($this->salary_fixed && ($this->salary_from || $this->salary_to)) {
            return $fmt($this->salary_from ?: $this->salary_to).' '.$cur;
        }

        if ($this->salary_from && $this->salary_to) {
            return 'от '.$fmt($this->salary_from).' до '.$fmt($this->salary_to).' '.$cur;
        }
        if ($this->salary_from) {
            return 'от '.$fmt($this->salary_from).' '.$cur;
        }
        if ($this->salary_to) {
            return 'до '.$fmt($this->salary_to).' '.$cur;
        }
        return 'Зарплата не указана';
    }
}
