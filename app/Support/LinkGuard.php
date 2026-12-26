<?php

namespace App\Support;

/**
 * Определяет, похоже ли сообщение на содержащее ссылку: схемы http/https и другие, www, популярные домены верхнего уровня,
 * короткие ссылки мессенджеров, записи вроде «сайт точка ру». Лучше лишний раз заблокировать, чем пропустить фишинг.
 */
class LinkGuard
{
    private const TLDS = 'ru|рф|su|ру|com|ком|net|org|info|biz|io|me|co|tv|cc|ly|gl|to|by|kz|ua|uz|ge|am|az|md|lv|lt|ee|de|fr|uk|us|eu|xyz|top|site|online|shop|store|club|app|dev|link|click|pro|tech|cloud|space|live|life|world|today|fun|icu|vip|ws|tk|ml|ga|cf|gq|pw|moscow|msk|spb|website|page|work|bid|win|loan|download|cam|rest';

    public static function contains(?string $text): bool
    {
        if ($text === null || trim($text) === '') {
            return false;
        }

        // Телефоны, карты, мессенджеры, «сбп», переводы мимо сайта
        if (ContactGuard::contains($text)) {
            return true;
        }

        $t = self::normalize($text);

        $patterns = [
            // схема: http://, https://, ftp://, tg://, hxxp://, а также mailto:
            '~[a-z][a-z0-9+.\-]{1,15}\s*:\s*/\s*/~iu',
            '~\bmailto\s*:~iu',
            // www.
            '~\bw{3}\s*\.~iu',
            // известные сокращатели и мессенджеры
            '~\b(?:t\s*\.\s*me|wa\s*\.\s*me|vk\s*\.\s*(?:com|cc|me)|bit\s*\.\s*ly|goo\s*\.\s*gl|tinyurl\s*\.\s*com|clck\s*\.\s*ru)\b~iu',
            // домен.зона
            '~(?<![\p{L}\p{N}_\-])[\p{L}\p{N}][\p{L}\p{N}\-]*(?:\.[\p{L}\p{N}][\p{L}\p{N}\-]*)*\.(?:'.self::TLDS.')(?![\p{L}\p{N}_\-])~iu',
            // «google com», «гугл ком»: домен и зона через пробел, без точки
            '~(?<![\p{L}\p{N}])[a-z0-9][a-z0-9\-]{2,}[ _,]+(?:com|net|org|ru|su|io|рф|ру)(?![\p{L}\p{N}_\-])~iu',
            '~(?<![\p{L}\p{N}])[a-z0-9][a-z0-9\-]{2,}[ _,]+(?:ком|нет|орг)(?![\p{L}\p{N}_\-])~iu',
            '~(?<![\p{L}\p{N}])[\p{L}\p{N}\-]{4,}[ _,]+(?:ком|нет|орг)(?![\p{L}\p{N}_\-])~iu',
            // «сайт точка ру», «site dot com», «сайт [.] ru»
            '~[\p{L}\p{N}\-]+\s*[\(\[\{]?\s*(?:точка|dot|\.)\s*[\)\]\}]?\s*(?:ru|рф|ру|com|net|org|su|io|me)(?![\p{L}\p{N}_\-])~iu',
        ];

        // Для «точка/dot» нужен хотя бы один из словесных маркеров или скобки, иначе «сайт.ru» уже поймано выше
        foreach ($patterns as $p) {
            if (preg_match($p, $t) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function normalize(string $s): string
    {
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($s, \Normalizer::FORM_KC);
            $s = $n === false ? $s : $n;
        }

        // Невидимые символы, которыми разбивают ссылки
        $s = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}\x{00AD}]/u', '', $s) ?? $s;
        // Похожие на точку знаки
        $s = str_replace(['。', '．', '﹒', '․', '·', '•'], '.', $s);

        return $s;
    }
}
