<?php

namespace App\Support;

/**
 * Поиск по «корням» слов: «потолок» находит «натяжные потолки», «покрасить» находит «покраска».
 *
 * Как это работает и почему это недорого:
 *  1. Слова запроса приводятся к корню: отрезается окончание (по длине слова, без словарей).
 *  2. К корню добавляются корни синонимов из config/search.php («клининг» для «уборка» и т. д.).
 *  3. В SQL выполняется ILIKE '%корень%'. Индексы pg_trgm (GIN) ускоряют такие запросы,
 *     поэтому нагрузка почти не растёт даже при десятках тысяч объявлений.
 *  4. Подходит запись, где совпало не меньше половины слов запроса (но минимум одно).
 */
class Search
{
    private const STOP = [
        'и', 'в', 'во', 'на', 'с', 'со', 'по', 'для', 'от', 'до', 'из', 'к', 'у', 'о', 'об', 'при', 'под', 'над', 'за', 'без',
        'или', 'как', 'что', 'это', 'мне', 'нужно', 'нужен', 'нужна', 'нужны', 'надо', 'хочу', 'ищу', 'требуется', 'срочно',
        'недорого', 'дешево', 'услуги', 'услуга',
    ];

    /** Нормализация слова: нижний регистр, «ё» → «е». */
    public static function norm(string $w): string
    {
        return str_replace('ё', 'е', mb_strtolower(trim($w)));
    }

    /** Корень слова: достаточно длинный, чтобы не цеплять лишнее, и достаточно короткий, чтобы пережить окончание. */
    public static function root(string $word): string
    {
        $w = self::norm($word);
        $len = mb_strlen($w);

        if (! preg_match('/\p{Cyrillic}/u', $w)) {
            return $w; // латиница и цифры: слово целиком
        }
        if ($len <= 4) {
            return $w;
        }
        $n = $len <= 6 ? $len - 1 : (int) floor($len * 0.72);

        return mb_substr($w, 0, max(4, $n));
    }

    /** @return list<string> слова запроса без служебных */
    public static function words(string $q): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', self::norm($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];
        foreach ($parts as $p) {
            if (in_array($p, self::STOP, true)) {
                continue;
            }
            if (mb_strlen($p) < 3 && ! preg_match('/^[a-z0-9]+$/', $p)) {
                continue;
            }
            $out[$p] = $p;
        }

        return array_slice(array_values($out), 0, 8);
    }

    /**
     * Группы корней: у каждого слова запроса — его корень и корни синонимов.
     *
     * @return list<list<string>>
     */
    public static function groups(string $q): array
    {
        $syn = (array) config('search.synonyms', []);
        $groups = [];

        foreach (self::words($q) as $word) {
            $root = self::root($word);
            $g = [$root];
            foreach ($syn as $set) {
                $roots = array_map(fn ($s) => self::root($s), $set);
                foreach ($roots as $r) {
                    if (str_starts_with($r, $root) || str_starts_with($root, $r)) {
                        $g = array_merge($g, $roots);
                        break;
                    }
                }
            }
            $groups[] = array_slice(array_values(array_unique($g)), 0, 14);
        }

        return $groups;
    }

    /**
     * SQL-условие и привязки. $columns — SQL-выражения (колонки или подзапросы) для поиска.
     *
     * @return array{0: string, 1: list<string>}|null null, если искать нечего
     */
    public static function condition(string $q, array $columns): ?array
    {
        $groups = self::groups($q);
        if (! $groups || ! $columns) {
            return null;
        }

        $terms = [];
        $bindings = [];
        foreach ($groups as $g) {
            $ors = [];
            foreach ($g as $root) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $root).'%';
                foreach ($columns as $col) {
                    $ors[] = "$col ILIKE ?";
                    $bindings[] = $like;
                }
            }
            $terms[] = 'CASE WHEN ('.implode(' OR ', $ors).') THEN 1 ELSE 0 END';
        }

        $need = max(1, (int) ceil(count($groups) / 2));

        return ['(('.implode(' + ', $terms).') >= '.$need.')', $bindings];
    }
}
