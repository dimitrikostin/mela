<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class ExecutorProfile extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    use SoftDeletes;

    protected $guarded = [];

    public const LEGAL_FORMS = [
        'selfemployed' => 'Самозанятый',
        'ip' => 'Индивидуальный предприниматель',
        'ooo' => 'Организация (ООО и др.)',
    ];

    public const STATUSES = [
        'draft' => 'Черновик',
        'pending' => 'На проверке',
        'approved' => 'Одобрен',
        'rejected' => 'Отклонён',
        'blocked' => 'Заблокирован',
    ];

    protected static function booted(): void
    {
        // Хэш номера для проверки повторов (сам номер зашифрован)
        static::saving(function (self $p) {
            if ($p->isDirty('phone') || ($p->phone && ! $p->phone_hash)) {
                $p->phone_hash = self::hashPhone($p->phone);
            }
        });
    }

    public static function hashPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return $digits === '' ? null : hash_hmac('sha256', $digits, (string) config('app.key'));
    }

    protected function casts(): array
    {
        return [
            // Телефон хранится в зашифрованном виде и наружу не отдаётся, пока исполнитель сам не покажет его заказчику
            'phone' => 'encrypted',
            'trial_used_at' => 'datetime',
            'works_remote' => 'boolean',
            'works_onsite' => 'boolean',
            'needs_review' => 'boolean',
            'review_changes' => 'array',
            'moderated_at' => 'datetime',
            'rating_avg' => 'float',
        ];
    }

    /** Название для других пользователей: у удалённого профиля — «Удалённый аккаунт». */
    public function shownName(): string
    {
        return $this->exists && ! $this->trashed() ? (string) $this->display_name : User::DELETED_NAME;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(ExecutorService::class)->orderBy('sort')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ExecutorPayment::class);
    }

    public const SECTION_LABELS = [
        'name' => 'Название',
        'about' => 'О себе',
        'details' => 'Город, формат и опыт',
        'photo' => 'Фото профиля',
    ];

    /** Запоминает, какой раздел профиля изменён и ждёт проверки (первое прежнее значение сохраняется). Только для одобренного профиля. */
    public function markChanged(string $section, ?string $prev = null): void
    {
        if ($this->status !== 'approved') {
            return;
        }

        $changes = $this->review_changes ?? [];
        $changes[$section] = $changes[$section] ?? ['prev' => $prev];
        $this->review_changes = $changes;
        $this->needs_review = true;
    }

    public function works(): HasMany
    {
        return $this->hasMany(ExecutorWork::class)->orderBy('sort')->orderByDesc('id');
    }

    public function workSections(): HasMany
    {
        return $this->hasMany(ExecutorWorkSection::class)->orderBy('sort')->orderBy('id');
    }

    /** Услуги, которые сейчас показываются в каталоге. */
    public function publishedServices(): HasMany
    {
        return $this->hasMany(ExecutorService::class)->published()->orderBy('sort')->orderBy('id');
    }

    /** Очень маленькое фото для списков; у старых фото может ещё не быть (тогда браузер подставит основное, см. команду photos:mini). */
    public function photoMiniUrl(): ?string
    {
        return $this->photo_path ? Storage::disk(config('slonj.media.disk'))->url(\App\Services\ExecutorPhotoService::miniPath($this->photo_path)) : null;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk(config('slonj.media.disk'))->url($this->photo_path) : null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function badgeClass(): string
    {
        return ['approved' => 'badge-ok', 'rejected' => 'badge-danger', 'blocked' => 'badge-danger'][$this->status] ?? 'badge-warn';
    }

    public function legalFormLabel(): string
    {
        return self::LEGAL_FORMS[$this->legal_form] ?? $this->legal_form;
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim((string) $this->display_name), 0, 1)) ?: '•';
    }

    public function hue(): int
    {
        return crc32((string) $this->display_name) % 360;
    }

    /** Телефон без последних цифр — для кабинета исполнителя, чтобы видеть, что номер сохранён. */
    public function maskedPhone(): ?string
    {
        $p = (string) $this->phone;

        return $p === '' ? null : substr($p, 0, 5).' ••• •• '.substr($p, -2);
    }

    /**
     * Заполнено всё, без чего профиль нельзя отправить на проверку (текст ошибки или null).
     * $withServices = false — без проверки «есть услуга на проверке»: перед отправкой самой первой услуги.
     */
    public function incompleteReason(bool $withServices = true): ?string
    {
        if (! $this->display_name || ! $this->phone) {
            return 'Заполните название и телефон.';
        }
        if (! $this->works_remote && ! $this->works_onsite) {
            return 'Укажите формат работы: удалённо или с выездом.';
        }
        if ($this->works_onsite && ! $this->city_id) {
            return 'Укажите город, если работаете с выездом.';
        }
        if (mb_strlen((string) $this->about) < 50) {
            return 'Расскажите о себе подробнее (не меньше 50 символов).';
        }
        if ($withServices && ! $this->services()->where('moderation_status', '!=', 'draft')->exists()) {
            return 'Добавьте хотя бы одну услугу и отправьте её на проверку (черновик не считается).';
        }

        return null;
    }

    /**
     * Профиль ещё не отправлен на проверку (черновик или отклонён) — отправить его вместе с услугой или работой.
     *
     * @return array{sent:bool,reason:?string} sent — отправлен сейчас; reason — почему отправить не получилось
     */
    public function submitAlongWithContent(): array
    {
        if (! in_array($this->status, ['draft', 'rejected'], true)) {
            return ['sent' => false, 'reason' => null];
        }

        if ($reason = $this->incompleteReason()) {
            return ['sent' => false, 'reason' => $reason];
        }

        if (! $this->user?->hasVerifiedEmail()) {
            return ['sent' => false, 'reason' => 'Подтвердите email: ссылка отправлена вам на почту.'];
        }

        $this->forceFill(['status' => 'pending', 'rejection_reason' => null])->save();
        rescue(fn () => app(\App\Services\AdminNotificationService::class)->executorProfileSubmitted($this, true), report: false);

        return ['sent' => true, 'reason' => null];
    }

    /**
     * Почему услугу пока нельзя отправить на проверку: профиль-черновик (или отклонённый) не заполнен или email не подтверждён.
     * null — можно: профиль уже на проверке / одобрен, либо готов и уйдёт на проверку вместе с услугой.
     */
    public function serviceSubmitBlocker(): ?string
    {
        if (! in_array($this->status, ['draft', 'rejected'], true)) {
            return null;
        }

        if ($reason = $this->incompleteReason(false)) {
            return $reason;
        }

        return $this->user?->hasVerifiedEmail() ? null : 'Подтвердите email: ссылка отправлена вам на почту.';
    }

    /**
     * Почему услуги пока нельзя опубликовать (бесплатно или по тарифу): профиль не одобрен. null — можно.
     * Текст для исполнителя: что сейчас с профилем и что сделать.
     */
    public function publishBlocker(): ?string
    {
        return match ($this->status) {
            'approved' => null,
            'pending' => 'Профиль на проверке у администратора, обычно это занимает до одного рабочего дня. После одобрения профиля вы сможете опубликовать услугу.',
            'rejected' => 'Профиль не прошёл проверку'.($this->rejection_reason ? ': '.rtrim($this->rejection_reason, '.') : '').'. Исправьте профиль и отправьте его на проверку снова — после одобрения вы сможете опубликовать услугу.',
            'blocked' => 'Профиль заблокирован администратором, публикация услуг недоступна.',
            default => 'Профиль ещё не отправлен на проверку'.(($r = $this->incompleteReason()) ? ': '.rtrim(mb_strtolower(mb_substr($r, 0, 1)).mb_substr($r, 1), '.') : '').'. Заполните профиль и нажмите «Отправить на проверку» — после одобрения профиля вы сможете опубликовать услугу.',
        };
    }

    /** Текст для сообщения после отправки услуги или работы: что стало с профилем. */
    public function submitAlongNote(): string
    {
        $r = $this->submitAlongWithContent();

        return match (true) {
            $r['sent'] => ' Профиль тоже отправлен на проверку.',
            $r['reason'] !== null => ' Профиль пока не отправлен на проверку: '.rtrim($r['reason'], '.').'. Заполните его в разделе «Профиль» — он уйдёт на проверку вместе с услугой.',
            default => '',
        };
    }

    /** Подъём опубликованных услуг за реальную активность (одобренная работа, новый отзыв). $serviceId — только эта услуга. */
    public function raiseServices(int $minDays, ?string $serviceId = null): void
    {
        $q = $this->publishedServices();

        if ($serviceId) {
            $q->whereKey($serviceId);
        }

        foreach ($q->get() as $service) {
            $service->raise($minDays);
        }
    }

    /**
     * Заполненность профиля для рекомендаций: что уже есть и что стоит добавить.
     *
     * @return array{percent:int, items:array<int,array{label:string, done:bool, hint:string, url:?string, weight:int}>}
     */
    public function completeness(): array
    {
        $works = $this->works()->where('is_hidden', false)->count();
        $published = $this->publishedServices()->count();

        $items = [
            ['label' => 'Фото или логотип', 'done' => (bool) $this->photo_path, 'hint' => 'Профили с фото вызывают больше доверия.', 'url' => \App\Support\LegacyRoute::url('me.profile'), 'weight' => 15],
            ['label' => 'Описание не короче 100 символов', 'done' => mb_strlen((string) $this->about) >= 100, 'hint' => 'Расскажите об опыте, подходе и сроках.', 'url' => \App\Support\LegacyRoute::url('me.profile'), 'weight' => 20],
            ['label' => 'Телефон и город', 'done' => (bool) $this->phone && ($this->city_id || $this->works_remote), 'hint' => 'Укажите, где вы работаете (телефон клиентам не показывается).', 'url' => \App\Support\LegacyRoute::url('me.profile'), 'weight' => 10],
            ['label' => 'Опубликованная услуга', 'done' => $published > 0, 'hint' => 'Без опубликованной услуги вас не найдут в каталоге.', 'url' => \App\Support\LegacyRoute::url('me.billing'), 'weight' => 15],
            ['label' => 'Не меньше 3 примеров работ', 'done' => $works >= 3, 'hint' => 'Добавьте фото выполненных работ: «Мои работы».', 'url' => \App\Support\LegacyRoute::url('me.works'), 'weight' => 25],
            ['label' => 'Есть отзывы', 'done' => (int) $this->reviews_count > 0, 'hint' => 'После заказа попросите заказчика оставить отзыв. Рейтинг влияет на сортировку «по рейтингу».', 'url' => null, 'weight' => 15],
        ];

        $percent = (int) collect($items)->where('done', true)->sum('weight');

        return ['percent' => min(100, $percent), 'items' => $items];
    }
}
