<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExecutorService extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected static function booted(): void
    {
        static::creating(fn (ExecutorService $s) => $s->ref ??= \App\Support\RefCode::make()); // ref-номер для владельца и поддержки

        // Название изменил исполнитель (или кто угодно через save()) — адрес страницы следует за названием,
        // старый адрес отвечает 301 на новый (resolveRouteBinding). Правка админа идёт saveQuietly и обновляет адрес сама.
        static::saving(function (ExecutorService $s) {
            if ($s->exists && $s->slug && $s->isDirty('title')) {
                $s->slug = static::slugFor((string) $s->title, (string) $s->id);
            }
        });
    }

    /** Адрес страницы: название латиницей + последние 8 символов id (по ним старые адреса находят услугу после переименования). */
    public static function slugFor(string $title, string $id): string
    {
        return \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug($title) ?: 'service', 80, '').'-'.substr($id, -8);
    }

    /**
     * Старый адрес после смены названия (/services/grucik-psbc1r09 → /services/gruzcik-psbc1r09): находим услугу
     * по хвосту id и отвечаем постоянным перенаправлением 301 — ссылки и поисковики переходят на новый адрес.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $found = parent::resolveRouteBinding($value, $field);
        if ($found || ($field ?? $this->getRouteKeyName()) !== 'slug' || ! preg_match('/-([0-9a-z]{8})$/', (string) $value, $m)) {
            return $found;
        }

        $req = request();
        $moved = static::where('id', 'like', '%'.$m[1])->whereNotNull('slug')->first();
        if ($moved && $moved->slug !== $value && $req->isMethod('GET')) {
            $path = preg_replace('#(^|/)'.preg_quote((string) $value, '#').'(?=/|$)#', '${1}'.$moved->slug, $req->getPathInfo(), 1);
            throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect()->to($path.($req->getQueryString() ? '?'.$req->getQueryString() : ''), 301));
        }

        return null;
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return ['review_prev' => 'array', 'paid_until' => 'datetime', 'is_blocked' => 'boolean', 'is_remote' => 'boolean', 'first_published_at' => 'datetime', 'top_at' => 'datetime', 'listed_at' => 'datetime', 'expiry_notice_for' => 'datetime', 'is_paused' => 'boolean', 'paused_at' => 'datetime'];
    }

    public const UNITS = [
        'job' => 'за работу',
        'hour' => 'за час',
        'day' => 'за день',
        'm2' => 'за м²',
        'piece' => 'за единицу',
    ];

    public const MODERATION = [
        'pending' => 'На проверке',
        'approved' => 'Одобрена',
        'rejected' => 'Отклонена',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ExecutorProfile::class, 'executor_profile_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(GeoCity::class, 'city_id');
    }

    /** У услуги задано своё место (удалённо или свой город), а не место профиля. */
    public function hasOwnGeo(): bool
    {
        return $this->is_remote || $this->city_id;
    }

    /** Теги места для карточки: у услуги своё место — оно, иначе из профиля. @return array<int,string> */
    /** Где оказывается услуга, одним словом для карточки: город, а если только удалённо — «Онлайн». */
    public function placeLabel(): ?string
    {
        if ($this->hasOwnGeo()) {
            return $this->city?->name ?: ($this->is_remote ? 'Онлайн' : null);
        }
        $p = $this->profile;

        return $p?->city ?: ($p?->works_remote ? 'Онлайн' : null);
    }

    public function geoTags(): array
    {
        $p = $this->profile;

        if ($this->hasOwnGeo()) {
            return array_values(array_filter([$this->is_remote ? 'Удалённо' : null, $this->city?->name]));
        }

        return array_values(array_filter([$p?->works_remote ? 'Удалённо' : null, $p?->works_onsite ? 'С выездом' : null, $p?->city]));
    }

    /**
     * SQL-условие «услуга видна в зоне» (у услуги своё место — оно, иначе место профиля).
     *
     * @param  array<int,string>  $zoneIds
     * @return array{0:string,1:array<int,string>}
     */
    public static function zoneCondition(array $zoneIds, string $a = 'executor_services'): array
    {
        $in = implode(',', array_fill(0, count($zoneIds), '?'));

        return ["(case when ({$a}.is_remote or {$a}.city_id is not null) then ({$a}.is_remote or {$a}.city_id in ({$in}))
            else exists (select 1 from executor_profiles zp where zp.id = {$a}.executor_profile_id and (zp.works_remote or zp.city_id in ({$in}))) end)", [...$zoneIds, ...$zoneIds]];
    }

    /** SQL-условие формата: remote — удалённо, onsite — с выездом (по месту услуги или, если его нет, профиля). */
    public static function formatCondition(string $format, string $a = 'executor_services'): string
    {
        $own = $format === 'remote' ? "{$a}.is_remote" : "{$a}.city_id is not null";
        $col = $format === 'remote' ? 'zp.works_remote' : 'zp.works_onsite';

        return "(case when ({$a}.is_remote or {$a}.city_id is not null) then ({$own})
            else exists (select 1 from executor_profiles zp where zp.id = {$a}.executor_profile_id and {$col}) end)";
    }

    /** Поля услуги текстом для сравнения «было / стало» при повторной модерации. @return array<string,string> */
    public function reviewSnapshot(): array
    {
        return [
            'Название' => (string) $this->title,
            'Категория' => (string) (ServiceCategory::find($this->service_category_id)?->name ?? ''),
            'Описание' => (string) $this->description,
            'Опыт, лет' => (string) ($this->experience_years ?? ''),
            'Цена' => $this->priceLabel(),
            'Где оказывается' => $this->is_remote ? 'Удалённо' : (string) (GeoCity::find($this->city_id)?->name ?? 'Город из профиля'),
        ];
    }

    public function priceLabel(): string
    {
        if (! $this->price_from_kopecks) {
            return 'Цена по договорённости';
        }

        return 'от '.Money::format($this->price_from_kopecks).' '.(self::UNITS[$this->price_unit] ?? '');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ExecutorPayment::class);
    }

    /** Услуга в каталоге: оплачена, не заблокирована, профиль исполнителя одобрен. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_blocked', false)->where('is_paused', false)->where('moderation_status', 'approved')->where('paid_until', '>', now())
            ->whereHas('profile', fn ($p) => $p->where('status', 'approved'));
    }

    /** Бейдж «Новая»: первые дни после первой публикации. */
    public function isNew(): bool
    {
        return $this->first_published_at !== null && \Carbon\Carbon::parse($this->first_published_at)->gt(now()->subDays((int) config('slonj.executor.new_badge_days', 7)));
    }

    /**
     * Поднять услугу в начало каталога (на несколько дней). Событие не чаще, чем раз в $minDays дней,
     * поэтому частыми действиями подъём не получить.
     */
    public function raise(int $minDays): void
    {
        if (! $this->isPaidActive()) {
            return;
        }

        if ($this->top_at === null || \Carbon\Carbon::parse($this->top_at)->lte(now()->subDays($minDays))) {
            $this->forceFill(['top_at' => now()])->saveQuietly();
        }
    }

    public function isPaidActive(): bool
    {
        return $this->paid_until !== null && $this->paid_until->isFuture();
    }

    public function isPublished(): bool
    {
        return ! $this->is_blocked && ! $this->is_paused && $this->moderation_status === 'approved' && $this->isPaidActive() && $this->profile?->status === 'approved';
    }

    /** Опыт по услуге; если не указан, берём общий опыт из профиля. */
    public function experience(): ?int
    {
        return $this->experience_years ?? $this->profile?->experience_years;
    }

    public function isApproved(): bool
    {
        return $this->moderation_status === 'approved';
    }

    /** Состояние для кабинета: [подпись, класс значка]. */
    public function state(): array
    {
        if ($this->is_blocked) {
            return ['Заблокирована', 'badge-danger'];
        }
        if ($this->moderation_status === 'draft') {
            return ['Черновик', 'badge-warn'];
        }
        if ($this->moderation_status === 'pending') {
            return ['На проверке', 'badge-warn'];
        }
        if ($this->moderation_status === 'rejected') {
            return ['Отклонена', 'badge-danger'];
        }
        if ($this->is_paused) {
            return ['Снята с публикации', 'badge-muted'];
        }
        if ($this->isPaidActive()) {
            return $this->profile?->status === 'approved' ? ['Опубликована', 'badge-ok'] : ['Оплачена, ждёт одобрения профиля', 'badge-warn'];
        }

        if ($this->profile && $this->profile->status !== 'approved') {
            return ['Одобрена, ждёт одобрения профиля', 'badge-warn'];
        }

        return $this->paid_until ? ['Срок закончился', 'badge-warn'] : ['Одобрена, ждёт публикации', 'badge-warn'];
    }

    public function works(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExecutorWork::class)->orderBy('sort')->orderByDesc('id');
    }
}
