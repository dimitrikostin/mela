<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Рекламная ссылка: https://сайт/страница?pid=КОД. Переход учитывается, посетителя перенаправляют на ту же страницу без pid
 * (302; pid указан в Clean-param robots.txt — поиску дублей нет). Страница — target_path, пусто — главная.
 */
class AdLink extends Model
{
    use HasUlids;

    public const COOKIE = 'slj_pid';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'deactivated_at' => 'datetime'];
    }

    public function campaign(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }

    /**
     * Ссылки со статистикой за период. $from/$to — null: за всё время. $campaign: '' все, 'none' без кампании, иначе id.
     * В выбранном периоде показываются только ссылки, которые тогда работали: созданы до конца периода и не выключены до его начала.
     */
    public static function report(?\Carbon\CarbonInterface $from, ?\Carbon\CarbonInterface $to, string $campaign = '')
    {
        $in = fn (string $col) => function ($q) use ($from, $to, $col) {
            if ($from) {
                $q->where($col, '>=', $from);
            }
            if ($to) {
                $q->where($col, '<=', $to);
            }
        };

        return static::query()
            ->with('campaign')
            ->when($campaign === 'none', fn ($q) => $q->whereNull('campaign_id'))
            ->when($campaign !== '' && $campaign !== 'none', fn ($q) => $q->where('campaign_id', $campaign))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->when($from, fn ($q) => $q->where(fn ($w) => $w->where('is_active', true)->orWhere('deactivated_at', '>=', $from)))
            ->withCount([
                'clicks' => $in('clicked_at'),
                'clicks as unique_count' => fn ($q) => $in('clicked_at')($q->where('is_unique', true)),
                'visits' => $in('started_at'),
                'users' => $in('created_at'),
            ])
            ->withMax(['clicks' => $in('clicked_at')], 'clicked_at')
            ->latest('created_at')
            ->get();
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AdLinkClick::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(SiteVisit::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function url(): string
    {
        // Всегда адрес основного сайта, даже если админка открыта на своём домене
        return \App\Support\PublicUrl::to($this->target_path ?: '/').'?pid='.$this->code;
    }

    /** Закрытые разделы, куда рекламная ссылка вести не может: там нужен вход или это служебные адреса. */
    private const PRIVATE_PREFIXES = ['admin', 'me', 'cabinet', 'livewire', 'login', 'logout', 'register', 'two-factor', 'email', 'forgot-password', 'reset-password', 'chats', 'notifications', 'storage', 'up'];

    /**
     * Нормализует страницу перехода: полный адрес этого сайта → путь; пусто → null (главная).
     * Возвращает false, если адрес чужой, служебный или с недопустимыми символами.
     */
    public static function normalizeTarget(?string $value): string|null|false
    {
        $v = trim((string) $value);
        if ($v === '' || $v === '/') {
            return null;
        }
        if (preg_match('#^https?://#i', $v)) {
            $host = strtolower((string) parse_url($v, PHP_URL_HOST));
            $own = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
            if ($host === '' || ($host !== $own && $host !== 'www.'.$own)) {
                return false;
            }
            $v = (string) parse_url($v, PHP_URL_PATH);
        }
        $v = '/'.trim(strtolower($v), '/');
        if ($v === '/') {
            return null;
        }
        if (strlen($v) > 200 || ! preg_match('#^(/[a-z0-9-]+)+$#', $v)) {
            return false;
        }
        $first = explode('/', $v)[1];

        return in_array($first, self::PRIVATE_PREFIXES, true) ? false : $v;
    }

    /** Подсказки для поля «Страница перехода». */
    public static function targetOptions(): array
    {
        $out = ['/' => 'Главная', '/razmestit-uslugi' => 'Разместить услуги (для исполнителей)', '/razmestit-vakansiyu' => 'Разместить вакансию (для работодателей)'];
        $out += \App\Support\Blog::targetOptions();
        if (\App\Support\Blog::hasPosts()) {
            $out['/blog'] = 'Блог';
            foreach (BlogPost::published()->latest('published_at')->limit(100)->get(['slug', 'title']) as $p) {
                $out['/blog/'.$p->slug] = 'Статья: '.$p->title;
            }
        }

        return $out;
    }

    /** Случайный код вроде «skifijfsdvs30593»: строчные буквы и цифры. */
    public static function newCode(): string
    {
        do {
            $code = strtolower(Str::random(6).random_int(10000, 99999).Str::random(4));
            $code = preg_replace('/[^a-z0-9]/', 'x', $code);
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /** Привязывает только что зарегистрированного пользователя к ссылке, по которой он пришёл (cookie живёт 30 дней). */
    public static function attributeRegistration(User $user): void
    {
        try {
            $code = request()->cookie(self::COOKIE);

            if (is_string($code) && preg_match('/^[a-z0-9]{6,40}$/', $code) && $link = static::where('code', $code)->first()) {
                User::whereKey($user->getKey())->update(['ad_link_id' => $link->id]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
