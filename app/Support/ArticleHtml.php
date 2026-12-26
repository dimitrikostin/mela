<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Очистка HTML статьи блога: подзаголовки h2–h4, абзацы, списки, цитаты, ссылки, разделитель, простые таблицы.
 * Ссылки — только на этот сайт (/путь) или http(s); внешние получают rel="nofollow noopener" и открываются в новой вкладке.
 * Атрибуты, кроме href у ссылок, удаляются; скрипты, стили, iframe и прочее — выбрасываются вместе с содержимым.
 */
class ArticleHtml
{
    private const ALLOWED = ['p', 'br', 'strong', 'em', 'u', 's', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'a', 'hr',
        'table', 'thead', 'tbody', 'tr', 'th', 'td'];
    private const MAP = ['b' => 'strong', 'i' => 'em', 'strike' => 's', 'div' => 'p', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'tfoot' => 'tbody', 'caption' => 'p'];
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea',
        'select', 'noscript', 'template', 'head', 'title', 'link', 'meta', 'img', 'video', 'audio', 'canvas'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementsByTagName('div')->item(0);
        if (! $root) {
            return e(strip_tags($html));
        }

        self::walk($root);
        self::fixTables($root);

        $out = '';
        foreach ($root->childNodes as $node) {
            $out .= $doc->saveHTML($node);
        }
        $out = str_replace("\u{00A0}", ' ', $out);

        return trim((string) preg_replace('#(<p>(\s|<br>)*</p>\s*)+$#', '', $out));
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }
            if (! $child instanceof DOMElement) {
                $node->removeChild($child);
                continue;
            }

            $tag = strtolower($child->nodeName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }

            self::walk($child);
            $new = self::MAP[$tag] ?? $tag;

            if (! in_array($new, self::ALLOWED, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $href = $new === 'a' ? self::safeHref($child->getAttribute('href')) : null;
            while ($child->attributes && $child->attributes->length) {
                $child->removeAttributeNode($child->attributes->item(0));
            }

            if ($new !== $tag) {
                $el = $child->ownerDocument->createElement($new);
                while ($child->firstChild) {
                    $el->appendChild($child->firstChild);
                }
                $node->replaceChild($el, $child);
                $child = $el;
            }

            if ($new === 'a') {
                if (! $href) { // ссылка без адреса или с опасным адресом — оставляем только текст
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('href', $href);
                if (! str_starts_with($href, '/')) {
                    $child->setAttribute('rel', 'nofollow noopener');
                    $child->setAttribute('target', '_blank');
                }
            }
        }
    }

    /**
     * Таблицы: строки без таблицы и ячейки без строки разворачиваются в текст, пустые таблицы удаляются,
     * первая строка из одних <th> уходит в <thead> — так таблица одинаково выглядит на сайте и в редакторе.
     */
    private static function fixTables(DOMNode $root): void
    {
        $doc = $root->ownerDocument;
        $unwrap = function (DOMElement $el, ?string $as = null) use ($doc) {
            $parent = $el->parentNode;
            if ($as) {
                $p = $doc->createElement($as);
                while ($el->firstChild) {
                    $p->appendChild($el->firstChild);
                }
                $parent->replaceChild($p, $el);

                return;
            }
            while ($el->firstChild) {
                $parent->insertBefore($el->firstChild, $el);
            }
            $parent->removeChild($el);
        };
        $parentTag = fn (DOMNode $n) => $n->parentNode instanceof DOMElement ? strtolower($n->parentNode->nodeName) : '';

        // Таблица внутри таблицы, абзаца или списка — разворачиваем вложенную в текст
        foreach (iterator_to_array($doc->getElementsByTagName('table')) as $table) {
            if (in_array($parentTag($table), ['td', 'th', 'p', 'li', 'blockquote', 'h2', 'h3', 'h4', 'a', 'strong', 'em', 'u', 's'], true)) {
                $unwrap($table);
            }
        }
        foreach (['thead', 'tbody'] as $t) {
            foreach (iterator_to_array($doc->getElementsByTagName($t)) as $sec) {
                if ($parentTag($sec) !== 'table') {
                    $unwrap($sec);
                }
            }
        }
        // Строка без таблицы: на верхнем уровне — абзац, внутри другого блока — просто текст
        foreach (iterator_to_array($doc->getElementsByTagName('tr')) as $tr) {
            if (! in_array($parentTag($tr), ['table', 'thead', 'tbody'], true)) {
                $tr->parentNode === $root ? $unwrap($tr, 'p') : $unwrap($tr);
            }
        }
        // Ячейка без строки — её текст через пробел
        foreach (['td', 'th'] as $t) {
            foreach (iterator_to_array($doc->getElementsByTagName($t)) as $cell) {
                if ($parentTag($cell) !== 'tr') {
                    $cell->parentNode->insertBefore($doc->createTextNode(' '), $cell->nextSibling);
                    $cell->parentNode === $root ? $unwrap($cell, 'p') : $unwrap($cell);
                }
            }
        }
        foreach (iterator_to_array($doc->getElementsByTagName('table')) as $table) {
            // Всё, что не строки, выносим перед таблицей; строки прямо в <table> — в <tbody>
            $body = null;
            foreach (iterator_to_array($table->childNodes) as $ch) {
                $tag = $ch instanceof DOMElement ? strtolower($ch->nodeName) : '#text';
                if ($tag === 'tr') {
                    if (! $body) {
                        $body = $doc->createElement('tbody');
                        $table->insertBefore($body, $ch);
                    }
                    $body->appendChild($ch);
                } elseif ($tag === 'thead' || $tag === 'tbody') {
                    $body = null;
                } elseif ($tag === '#text' && trim($ch->textContent) === '') {
                    $table->removeChild($ch);
                } else {
                    $table->parentNode->insertBefore($ch, $table);
                }
            }
            if ($table->getElementsByTagName('tr')->length === 0) {
                $table->parentNode->removeChild($table);
                continue;
            }
            // Первая строка из одних заголовочных ячеек — шапка таблицы
            $first = $table->getElementsByTagName('tr')->item(0);
            if ($parentTag($first) === 'tbody' && $first->getElementsByTagName('td')->length === 0) {
                $head = $doc->createElement('thead');
                $table->insertBefore($head, $first->parentNode);
                $head->appendChild($first);
            }
        }
    }

    /** /путь на этом сайте или http(s)://… ; адрес этого сайта превращается в /путь. */
    public static function safeHref(string $href): ?string
    {
        $href = trim($href);
        if ($href === '' || preg_match('/[\s"\'<>]/', $href)) {
            return null;
        }
        if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
            return $href;
        }
        if (! preg_match('#^https?://#i', $href)) {
            return null;
        }
        $host = strtolower((string) parse_url($href, PHP_URL_HOST));
        if ($host !== '' && $host === strtolower((string) config('seo.host'))) {
            $path = (string) parse_url($href, PHP_URL_PATH);
            $q = parse_url($href, PHP_URL_QUERY);

            return ($path ?: '/').($q ? '?'.$q : '');
        }

        return $href;
    }
}
