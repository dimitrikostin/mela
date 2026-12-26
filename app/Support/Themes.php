<?php

namespace App\Support;

use App\Models\SiteTheme;
use Illuminate\Support\Facades\Cache;

/**
 * Цветовые темы сайта (Админка → Стили). Посетителю доступны включённые темы; выбор хранится в cookie slj_theme.
 * Если сохранённой темы уже нет в списке включённых, показывается самая первая включённая (по порядку в админке).
 */
class Themes
{
    private const KEY = 'site.themes.v1';

    /** Переменные, которые можно менять цветом в админке (--имя => подпись). */
    public const COLORS = [
        '--primary' => 'Основной цвет (кнопки, ссылки)', '--primary-h' => 'Основной при наведении', '--on-primary' => 'Текст на основном цвете',
        '--bg' => 'Фон страницы', '--surface' => 'Карточки и поля', '--surface2' => 'Вторичные поверхности', '--hero-bg' => 'Фон шапки главной',
        '--tag-bg' => 'Фон меток', '--header-bg' => 'Шапка сайта', '--text' => 'Текст', '--muted' => 'Второстепенный текст', '--border' => 'Границы',
        '--ok' => 'Успех', '--warn' => 'Внимание', '--danger' => 'Ошибка', '--info' => 'Информация',
        '--c-vac' => 'Вакансии', '--c-srv' => 'Услуги', '--c-req' => 'Заявки', '--chart1' => 'График 1', '--chart2' => 'График 2', '--chart3' => 'График 3',
    ];

    /** @return array<int,array{slug:string,name:string,mode:string,enabled:bool,sort:int,vars:array<string,string>}> */
    public static function all(): array
    {
        return Cache::rememberForever(self::KEY, function () {
            try {
                return SiteTheme::orderBy('sort')->orderBy('slug')->get()
                    ->map(fn ($t) => ['id' => $t->id, 'slug' => $t->slug, 'name' => $t->name, 'mode' => $t->mode, 'enabled' => (bool) $t->enabled, 'sort' => (int) $t->sort, 'vars' => (array) $t->vars])
                    ->all();
            } catch (\Throwable) {
                return self::builtin(); // таблицы ещё нет (до миграции)
            }
        });
    }

    private static function builtin(): array
    {
        $out = [];
        $i = 0;
        foreach (ThemeDefaults::all() as $slug => $d) {
            if (in_array($slug, ThemeDefaults::ENABLED, true)) {
                $out[] = ['id' => $slug, 'slug' => $slug, 'name' => $d['name'], 'mode' => $d['mode'], 'enabled' => true, 'sort' => ++$i, 'vars' => $d['vars']];
            }
        }

        return $out;
    }

    public static function bust(): void
    {
        Cache::forget(self::KEY);
    }

    /** Включённые темы в порядке админки. Если все выключены, остаётся первая из списка, чтобы у сайта всегда была тема. */
    public static function enabled(): array
    {
        $all = self::all();
        $on = array_values(array_filter($all, fn ($t) => $t['enabled']));

        return $on ?: array_slice($all, 0, 1);
    }

    public static function first(): array
    {
        return self::enabled()[0] ?? ['slug' => 'neon', 'name' => '', 'mode' => 'light', 'vars' => []];
    }

    public static function find(?string $slug): ?array
    {
        foreach (self::enabled() as $t) {
            if ($t['slug'] === $slug) {
                return $t;
            }
        }

        return null;
    }

    /** Тема для значения cookie: старые имена переводятся, выключенные и неизвестные заменяются первой включённой. */
    public static function resolve(?string $cookie): array
    {
        $legacy = ['light' => 'cream', 'day' => 'cream', 'dark' => 'night', 'graphite' => 'night'];

        if (! SiteSettings::themePickerOn()) {
            return self::first();
        }

        return self::find((string) $cookie) ?? self::find($legacy[(string) $cookie] ?? '') ?? self::first();
    }

    /** CSS включённых тем: [data-theme="slug"]{--x:...}. Значения проходят проверку, чужой код сюда попасть не может. */
    public static function css(): string
    {
        $css = '';
        foreach (self::enabled() as $t) {
            $css .= self::block($t['slug'], $t['vars']);
        }

        return $css;
    }

    public static function block(string $slug, array $vars): string
    {
        $css = '[data-theme="'.preg_replace('/[^a-z0-9]/', '', $slug).'"]{';
        foreach ($vars as $k => $v) {
            if (preg_match('/^--[a-z0-9-]{1,30}$/', (string) $k) && preg_match('/^[#a-zA-Z0-9 .,()%\/-]{1,120}$/', (string) $v)) {
                $css .= $k.':'.$v.';';
            }
        }

        return $css.'}';
    }

    /** Данные для JavaScript: slug => режим, тема по умолчанию, первая тёмная (для тех, кто предпочитает тёмный режим). */
    public static function client(): array
    {
        $modes = [];
        $dark = null;
        foreach (self::enabled() as $t) {
            $modes[$t['slug']] = $t['mode'];
            $dark ??= $t['mode'] === 'dark' ? $t['slug'] : null;
        }

        // Тёмная тема — только по выбору посетителя: по умолчанию у всех светлая «Неон», даже при тёмной теме системы
        return ['modes' => $modes, 'def' => self::first()['slug'], 'dark' => null];
    }

    public static function swatch(array $t): array
    {
        return [self::hex((string) ($t['vars']['--hero-bg'] ?? '')) ?? '#eeeeee', self::hex((string) ($t['vars']['--primary'] ?? '')) ?? '#666666'];
    }

    /** «#abc» → «#aabbcc»; не цвет → null. */
    public static function hex(string $v): ?string
    {
        $v = strtolower(trim($v));

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $v, $m)) {
            return '#'.$m[1].$m[1].$m[2].$m[2].$m[3].$m[3];
        }

        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : null;
    }
}
