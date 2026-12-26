<?php

namespace App\Support;

/** Готовые ответы поддержки: вопросы из FAQ (config/faq.php) и ссылки на документы сайта. */
class SupportTemplates
{
    /** @return array<string, array<string,string>> группа => [«g-i» => вопрос] */
    public static function faqOptions(): array
    {
        $out = [];
        foreach (array_values(config('faq', [])) as $g => $items) {
            $group = array_keys(config('faq'))[$g];
            foreach ($items as $i => [$q]) {
                $out[$group][$g.'-'.$i] = $q;
            }
        }

        return $out;
    }

    /** Текст ответа из FAQ без HTML и ссылка на вопрос на странице FAQ. */
    public static function faqText(string $key): ?string
    {
        if (! preg_match('/^(\d+)-(\d+)$/', $key, $m)) {
            return null;
        }
        $groups = array_values(config('faq', []));
        $item = $groups[(int) $m[1]][(int) $m[2]] ?? null;
        if (! $item) {
            return null;
        }
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], "\n", (string) $item[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace("/[ \t]+/u", ' ', $text));

        return $text."\n\nПодробнее: ".route('faq').'#q'.$m[1].'-'.$m[2];
    }

    /** @return array<string,string> ключ => название документа (и страницы тарифов, документов, FAQ) */
    public static function docOptions(): array
    {
        $out = [];
        foreach ((array) config('slonj.documents', []) as $k => $d) {
            $out[$k] = (string) ($d['title'] ?? $k);
        }

        return $out + ['@legal' => 'Все правовые документы (страница)', '@tariffs' => 'Тарифы (страница)', '@faq' => 'Вопросы и ответы (страница)'];
    }

    public static function docText(string $key): ?string
    {
        return match ($key) {
            '@legal' => 'Правовые документы: '.route('legal'),
            '@tariffs' => 'Тарифы: '.route('tariffs'),
            '@faq' => 'Вопросы и ответы: '.route('faq'),
            default => ($d = config('slonj.documents.'.$key)) && ! empty($d['file'])
                ? '«'.$d['title'].'»: '.asset('docs/'.$d['file'])
                : null,
        };
    }

    /** Текст сообщения для показа: экранирование, переносы строк и кликабельные ссылки на этот сайт и любые https-адреса. */
    public static function render(string $body): string
    {
        $html = nl2br(e($body));

        return preg_replace_callback('~https?://[^\s<«»"]+~u', function ($m) {
            $url = rtrim($m[0], '.,;:!?)');
            $tail = mb_substr($m[0], mb_strlen($url));

            return '<a href="'.$url.'" target="_blank" rel="noopener nofollow">'.$url.'</a>'.$tail;
        }, $html);
    }
}
