<?php

namespace App\Support;

/**
 * Цветовые гаммы страницы-заглушки. Основная («Сливки и слива») зашита в самой странице и сама переключается на тёмную по настройкам устройства,
 * остальные — это набор базовых цветов; светлые оттенки, линии и плашки страница получает из них сама (color-mix).
 */
class ComingSoonPalettes
{
    public const DEFAULT = 'cream';

    /** Базовые цвета гаммы: ключ => подпись. */
    public const KEYS = [
        'bg' => 'Фон страницы',
        'surface' => 'Карточки',
        'ink' => 'Основной текст',
        'mut' => 'Второй текст',
        'plum' => 'Главный цвет (логотип, кнопки)',
        'on' => 'Текст на главном цвете',
        'vac' => 'Вакансии',
        'srv' => 'Услуги',
        'req' => 'Заявки',
    ];

    private const TRIAD_LIGHT = ['vac' => '#6a2f8f', 'srv' => '#2a9d8f', 'req' => '#2f6fd0'];
    private const TRIAD_DARK = ['vac' => '#b98be0', 'srv' => '#58c4b6', 'req' => '#7fa8f0'];

    /** Гаммы основного сайта, которые можно взять для заглушки. */
    private const FROM_SITE = ['mint', 'night', 'sky', 'salmon', 'orchid', 'cornflower', 'lavpeach', 'ruby', 'cherry', 'poppy', 'brick', 'rubynight', 'garnet', 'forest', 'pine', 'pinenight', 'mossnight', 'snow', 'chalk', 'porcelain', 'lily', 'indigo', 'cobalt', 'azure', 'denim', 'midnight', 'deepsea', 'grape', 'royal', 'iris', 'wisteria', 'lilacwhite', 'purplenight', 'grapenight', 'gold', 'honey', 'champagne', 'goldnight', 'onyxgold', 'redgold', 'redgoldnight', 'lilacgold', 'violetgold', 'greengold', 'navygold', 'whitegold', 'retrodirt', 'retroteal', 'retronews', 'studio', 'portal', 'neon', 'springgarden', 'deepviolet'];

    /** @return array<string,array{name:string,dark:bool,vars:array<string,string>}> */
    public static function all(): array
    {
        $list = [
            self::DEFAULT => ['name' => 'Сливки и слива (основная)', 'dark' => false, 'vars' => self::cream()],
        ];

        $site = ThemeDefaults::all();
        foreach (self::FROM_SITE as $slug) {
            if (! isset($site[$slug])) {
                continue;
            }
            $t = $site[$slug];
            $v = $t['vars'];
            $dark = ($t['mode'] ?? 'light') === 'dark';
            $list[$slug] = ['name' => $t['name'], 'dark' => $dark, 'vars' => [
                'bg' => self::hex($v['--bg'] ?? '#ffffff'),
                'surface' => self::hex($v['--surface'] ?? '#ffffff'),
                'ink' => self::hex($v['--text'] ?? '#111111'),
                'mut' => self::hex($v['--muted'] ?? '#666666'),
                'plum' => self::hex($v['--primary'] ?? '#5c2d5f'),
                'on' => self::hex($v['--on-primary'] ?? '#ffffff'),
            ] + ($dark ? self::TRIAD_DARK : self::TRIAD_LIGHT)];
        }

        // «Неон»: цвета как на сайте (зелёный акцент, сиреневый второй цвет); оформление шапки добавляет extraCss()
        if (isset($list['neon'])) {
            $list['neon']['vars'] = ['bg' => '#f5f5f4', 'surface' => '#ffffff', 'ink' => '#23202c', 'mut' => '#5c5866', 'plum' => '#3f7d0a', 'on' => '#ffffff', 'vac' => '#3f7d0a', 'srv' => '#5e4a8c', 'req' => '#3f6b75'];
        }

        // Яркие гаммы, сделанные для заглушки
        return $list + [
            'sunset' => ['name' => 'Закат', 'dark' => false, 'vars' => ['bg' => '#fff4e8', 'surface' => '#ffffff', 'ink' => '#2a1224', 'mut' => '#7a5a6b', 'plum' => '#e0431f', 'on' => '#ffffff', 'vac' => '#c2185b', 'srv' => '#bf6500', 'req' => '#6a35d1']],
            'ocean' => ['name' => 'Океан', 'dark' => false, 'vars' => ['bg' => '#eaf6ff', 'surface' => '#ffffff', 'ink' => '#06223a', 'mut' => '#4d6a80', 'plum' => '#0a6ccf', 'on' => '#ffffff', 'vac' => '#6b3fd4', 'srv' => '#00897b', 'req' => '#d6336c']],
            'tropic' => ['name' => 'Тропики', 'dark' => false, 'vars' => ['bg' => '#effbf3', 'surface' => '#ffffff', 'ink' => '#0b2a1b', 'mut' => '#4e6b5b', 'plum' => '#0b8a4b', 'on' => '#ffffff', 'vac' => '#c2185b', 'srv' => '#c26400', 'req' => '#1e6fd9']],
            'berry' => ['name' => 'Ягода', 'dark' => false, 'vars' => ['bg' => '#fcf3f7', 'surface' => '#ffffff', 'ink' => '#2b0d1b', 'mut' => '#7a5d6b', 'plum' => '#b0215f', 'on' => '#ffffff', 'vac' => '#b0215f', 'srv' => '#c26400', 'req' => '#1e6fd9']],
            'tropicnight' => ['name' => 'Ночные тропики', 'dark' => true, 'vars' => ['bg' => '#0f1c17', 'surface' => '#16261f', 'ink' => '#d9ece2', 'mut' => '#8fab9c', 'plum' => '#5fcf98', 'on' => '#0b1a13', 'vac' => '#ee8fb0', 'srv' => '#e6b866', 'req' => '#7fb2ea']],
            'candy' => ['name' => 'Конфетти', 'dark' => false, 'vars' => ['bg' => '#fff1fb', 'surface' => '#ffffff', 'ink' => '#260a2e', 'mut' => '#7b5a85', 'plum' => '#b81ccb', 'on' => '#ffffff', 'vac' => '#6d28d9', 'srv' => '#0b8f8e', 'req' => '#e11d48']],
            'lemon' => ['name' => 'Лимон', 'dark' => false, 'vars' => ['bg' => '#fffbe0', 'surface' => '#ffffff', 'ink' => '#1f1a00', 'mut' => '#6b6338', 'plum' => '#c77800', 'on' => '#1f1a00', 'vac' => '#6d28d9', 'srv' => '#00897b', 'req' => '#d62839']],
        ];
    }

    /** Значения основной гаммы (для светлой темы) — стартовые для «своей». */
    public static function cream(): array
    {
        return ['bg' => '#fcf7f6', 'surface' => '#ffffff', 'ink' => '#10081f', 'mut' => '#6b6674', 'plum' => '#5c2d5f', 'on' => '#ffffff', 'vac' => '#6a2f8f', 'srv' => '#2a9d8f', 'req' => '#2f6fd0'];
    }

    public static function isHex(mixed $v): bool
    {
        return is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) === 1;
    }

    /** Проверенные цвета своей гаммы: недостающие и неверные берутся из основной. */
    public static function sanitize(array $in): array
    {
        $base = self::cream();
        $out = [];
        foreach (array_keys(self::KEYS) as $k) {
            $out[$k] = self::isHex($in[$k] ?? null) ? strtolower($in[$k]) : $base[$k];
        }

        return $out;
    }

    /** Свои цвета, сохранённые в настройках. */
    public static function custom(): array
    {
        $raw = json_decode((string) SiteSettings::get('coming_soon_custom', ''), true);

        return self::sanitize(is_array($raw) ? $raw : []);
    }

    /** Выбранная гамма из настроек (только известная, иначе основная). */
    public static function selected(): string
    {
        $p = (string) SiteSettings::get('coming_soon_palette', self::DEFAULT);

        return $p === 'custom' || isset(self::all()[$p]) ? $p : self::DEFAULT;
    }

    /** CSS поверх основных стилей страницы. Для основной гаммы пусто: она уже в самой странице. */
    public static function css(string $slug, ?array $custom = null): string
    {
        if ($slug === 'custom') {
            $v = self::sanitize($custom ?? self::custom());
            $dark = false;
        } elseif ($slug !== self::DEFAULT && isset(self::all()[$slug])) {
            $v = self::all()[$slug]['vars'];
            $dark = self::all()[$slug]['dark'];
        } else {
            return '';
        }

        $d = fn ($k) => "--{$k}:".$v[$k].';';

        return ':root{color-scheme:'.($dark ? 'dark' : 'light').';'
            .$d('bg').$d('surface').$d('ink').$d('mut').$d('vac').$d('srv').$d('req')
            .'--plum:'.$v['plum'].';--on-plum:'.$v['on'].';--plum-d:color-mix(in srgb,var(--plum) 85%,#000);'
            .'--soft:color-mix(in srgb,var(--plum) 10%,var(--bg));--line:color-mix(in srgb,var(--ink) 15%,var(--bg));'
            .'--vac-t:color-mix(in srgb,var(--vac) 15%,var(--surface));--srv-t:color-mix(in srgb,var(--srv) 15%,var(--surface));--req-t:color-mix(in srgb,var(--req) 15%,var(--surface));'
            .'--shadow:0 18px 40px -22px color-mix(in srgb,var(--plum) 60%,transparent)}'
            .($slug === 'neon' ? self::neonCss() : '');
    }

    /** «Неон» на заглушке: тёмная шапка и первый экран во всю ширину, зелёные акценты, шрифты сайта. */
    private static function neonCss(): string
    {
        $css = '';
        if (is_file(public_path('css/retro-fonts.css'))) {
            $css .= '@import url("/css/retro-fonts.css");';
        }
        foreach (['woff2' => 'woff2', 'woff' => 'woff', 'otf' => 'opentype', 'ttf' => 'truetype'] as $ext => $fmt) {
            if (is_file(public_path('fonts/td-afisha/td-afisha.'.$ext))) {
                $css .= '@font-face{font-family:"TD Afisha";src:url("/fonts/td-afisha/td-afisha.'.$ext.'") format("'.$fmt.'");font-display:swap}';
                break;
            }
        }

        return $css.<<<'CSS'
:root{--dk:#2a2538;--acc:#5eac12}
body{font-family:Calibri,Carlito,Ubuntu,"Segoe UI","Helvetica Neue",Arial,sans-serif;font-size:17px}
.top,.hero{background:var(--dk);box-shadow:0 0 0 100vmax var(--dk);clip-path:inset(0 -100vmax)}
.hero{padding:40px 0 84px}
.top{border-bottom:1px solid rgba(255,255,255,.08)}
.logo{color:#fff}.logo span{color:var(--acc)}
.soon{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.2);color:#fff}
.soon i{background:var(--acc)}
.hero h1{color:#fff;font-family:"TD Afisha",Calibri,Carlito,Ubuntu,sans-serif;font-weight:400;letter-spacing:.01em;line-height:1.05;font-size:clamp(36px,5.2vw,64px)}
.hero h1 b{font-weight:400;color:var(--acc);background:none}
.lead{color:rgba(255,255,255,.8)}
.kind{background:rgba(255,255,255,.1)!important;border:1px solid rgba(255,255,255,.22);color:#fff!important}
.kind i{background:var(--acc)}
.launch{background:rgba(94,172,18,.18);border:1px solid rgba(94,172,18,.55);color:#cfeab0;box-shadow:none}
.card{border-radius:12px;box-shadow:none}
.card::before{height:4px}
.how{border-radius:16px}
.why article{border-radius:12px}
.why .wi{color:var(--plum)}
.end{border-radius:16px;background:var(--dk);color:#fff;background-image:radial-gradient(50% 90% at 85% 10%,rgba(94,172,18,.2),transparent 70%)}
.end svg{color:var(--acc);opacity:.35}
CSS;
    }

    private static function hex(string $c): string
    {
        $c = strtolower(trim($c));

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $c, $m)) {
            return '#'.$m[1].$m[1].$m[2].$m[2].$m[3].$m[3];
        }

        return self::isHex($c) ? $c : '#808080';
    }
}
