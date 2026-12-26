<?php

namespace App\Support;

/**
 * Цензура нецензурных слов на стороне сервера. Список слов лежит в отдельном JSON-файле на сервере (в код и на страницы он не попадает),
 * найденные слова заменяются на «***». Формат записей в файле:
 *   "слово"   — слово целиком;
 *   "корень*" — любое слово, начинающееся с корня;
 *   "*часть*" — любое слово, содержащее часть.
 * Учитываются регистр, «ё», латинские буквы-двойники («хuй»), растянутые буквы («хуууй») и написание через точки («х.у.й»).
 */
class Profanity
{
    public const MASK = '***';

    /** Сбрасывается после того, как пользователю показали уведомление. */
    private static bool $hit = false;

    /** @var array{exact: array<string,bool>, prefix: string[], contains: string[]}|null */
    private static ?array $rules = null;

    private const LOOK = ['a' => 'а', 'b' => 'в', 'c' => 'с', 'e' => 'е', 'h' => 'н', 'k' => 'к', 'm' => 'м', 'o' => 'о', 'p' => 'р', 't' => 'т', 'x' => 'х', 'y' => 'у', 'ё' => 'е', 'й' => 'и'];

    /** Заменяет нецензурные слова на «***». Обычный текст и разметка HTML не затрагиваются. */
    public static function clean(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        $rules = self::rules();

        if (! $rules['exact'] && ! $rules['prefix'] && ! $rules['contains']) {
            return $text;
        }

        // Теги HTML не трогаем: обрабатываем только текст между ними
        $parts = preg_split('~(<[^>]*>)~u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

        foreach ($parts as $i => $part) {
            if ($part !== '' && $part[0] !== '<') {
                $parts[$i] = self::cleanPlain($part, $rules);
            }
        }

        return implode('', $parts);
    }

    /** Были ли замены с прошлого вызова; сбрасывает признак. */
    public static function consume(): bool
    {
        $hit = self::$hit;
        self::$hit = false;

        return $hit;
    }

    public static function reload(): void
    {
        self::$rules = null;
    }

    private static function cleanPlain(string $text, array $rules): string
    {
        // слова целиком или написанные через точки/дефисы по одной букве
        if (! preg_match_all('~\p{L}(?:[.\-_*]\p{L}){2,}|[\p{L}\p{N}]+~u', $text, $m, PREG_OFFSET_CAPTURE)) {
            return $text;
        }

        for ($k = count($m[0]) - 1; $k >= 0; $k--) {
            [$word, $offset] = $m[0][$k];

            if (self::isBad($word, $rules)) {
                $text = substr_replace($text, self::MASK, $offset, strlen($word));
                self::$hit = true;
            }
        }

        return $text;
    }

    private static function isBad(string $word, array $rules): bool
    {
        $w = self::norm(preg_replace('~[.\-_*]~u', '', $word) ?? $word);

        if ($w === '') {
            return false;
        }

        if (isset($rules['exact'][$w])) {
            return true;
        }

        foreach ($rules['prefix'] as $p) {
            if (str_starts_with($w, $p)) {
                return true;
            }
        }

        foreach ($rules['contains'] as $c) {
            if (str_contains($w, $c)) {
                return true;
            }
        }

        return false;
    }

    /** Нижний регистр, латинские двойники → кириллица, повторы букв схлопываются. */
    private static function norm(string $s): string
    {
        $s = strtr(mb_strtolower($s), self::LOOK);

        return preg_replace('~(\p{L})\1+~u', '$1', $s) ?? $s;
    }

    private static function rules(): array
    {
        if (self::$rules !== null) {
            return self::$rules;
        }

        $rules = ['exact' => [], 'prefix' => [], 'contains' => []];
        $file = (string) config('slonj.profanity_file');

        if ($file !== '' && is_readable($file)) {
            $key = 'profanity:'.$file.':'.filemtime($file);
            $list = \Illuminate\Support\Facades\Cache::remember($key, 3600, function () use ($file) {
                $data = json_decode((string) file_get_contents($file), true);

                return is_array($data) ? ($data['words'] ?? $data) : [];
            });

            foreach ((array) $list as $entry) {
                if (! is_string($entry) || trim($entry) === '') {
                    continue;
                }

                $e = trim($entry);
                $starts = str_starts_with($e, '*');
                $ends = str_ends_with($e, '*');
                $n = self::norm(trim($e, '*'));

                if ($n === '') {
                    continue;
                }

                if ($starts) {
                    $rules['contains'][] = $n;
                } elseif ($ends) {
                    $rules['prefix'][] = $n;
                } else {
                    $rules['exact'][$n] = true;
                }
            }
        }

        return self::$rules = $rules;
    }
}
