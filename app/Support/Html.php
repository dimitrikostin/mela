<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/** Очистка HTML из редактора: остаются только безопасные теги без атрибутов. */
class Html
{
    private const ALLOWED = ['p', 'br', 'strong', 'em', 'u', 'ul', 'ol', 'li', 'h3', 'h4'];
    private const BLOCKS = ['p', 'ul', 'ol', 'h3', 'h4'];

    private const DROP = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button',
        'textarea', 'select', 'noscript', 'template', 'head', 'title', 'link', 'meta', 'img',
        'video', 'audio', 'canvas',
    ];

    private const MAP = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'h3', 'h2' => 'h3', 'h5' => 'h4', 'h6' => 'h4'];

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
        self::wrapInline($root);
        self::trimEmptyBlocks($root);

        $out = '';
        foreach ($root->childNodes as $node) {
            $out .= $doc->saveHTML($node);
        }

        // Неразрывные пробелы редактора заменяем обычными
        return trim(str_replace("\u{00A0}", ' ', $out));
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMText) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                $node->removeChild($child); // комментарии и прочее
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }

            // Браузеры могут выделять текст не тегами, а стилями (<span style="font-weight:bold">) —
            // читаем стиль до того, как отбросим атрибуты, и превращаем его в <strong>/<em>/<u>
            $style = strtolower($child->getAttribute('style'));

            self::walk($child);

            $newTag = self::MAP[$tag] ?? $tag;

            $styleTags = self::tagsFromStyle($style);
            if ($styleTags && ! in_array($newTag, ['strong', 'em', 'u', 'br', 'ul', 'ol', 'h3', 'h4'], true)) {
                self::wrapContents($child, $styleTags);
            }

            if (in_array($newTag, self::ALLOWED, true)) {
                while ($child->attributes && $child->attributes->length) {
                    $child->removeAttributeNode($child->attributes->item(0));
                }

                if ($newTag !== $tag) {
                    $new = $child->ownerDocument->createElement($newTag);
                    while ($child->firstChild) {
                        $new->appendChild($child->firstChild);
                    }
                    $node->replaceChild($new, $child);
                }
            } else {
                // Неизвестный тег (span, font, a, ...): оставляем только содержимое
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
            }
        }
    }

    /** @return string[] */
    private static function tagsFromStyle(string $style): array
    {
        if ($style === '') {
            return [];
        }

        $tags = [];

        if (preg_match('/font-weight\s*:\s*(bold|bolder|[6-9]00)/', $style)) {
            $tags[] = 'strong';
        }
        if (preg_match('/font-style\s*:\s*italic/', $style)) {
            $tags[] = 'em';
        }
        if (preg_match('/text-decoration[^;]*underline/', $style)) {
            $tags[] = 'u';
        }

        return $tags;
    }

    /** Оборачивает всё содержимое элемента цепочкой тегов (strong > em > u). */
    private static function wrapContents(DOMElement $el, array $tags): void
    {
        $doc = $el->ownerDocument;
        $outer = $doc->createElement($tags[0]);
        $inner = $outer;

        foreach (array_slice($tags, 1) as $t) {
            $n = $doc->createElement($t);
            $inner->appendChild($n);
            $inner = $n;
        }

        while ($el->firstChild) {
            $inner->appendChild($el->firstChild);
        }

        $el->appendChild($outer);
    }

    /** Текст и выделение вне абзацев (первая строка редактора) помещаем в <p>. */
    private static function wrapInline(DOMElement $root): void
    {
        $run = [];

        $flush = function () use (&$run, $root) {
            if (! $run) {
                return;
            }

            $meaningful = false;
            foreach ($run as $n) {
                if (! $n instanceof DOMText || trim($n->nodeValue) !== '') {
                    $meaningful = true;
                    break;
                }
            }

            if ($meaningful) {
                $p = $root->ownerDocument->createElement('p');
                $root->insertBefore($p, $run[0]);
                foreach ($run as $n) {
                    $p->appendChild($n);
                }
            } else {
                foreach ($run as $n) {
                    $root->removeChild($n);
                }
            }

            $run = [];
        };

        foreach (iterator_to_array($root->childNodes) as $n) {
            if ($n instanceof DOMElement && in_array(strtolower($n->nodeName), self::BLOCKS, true)) {
                $flush();
            } else {
                $run[] = $n;
            }
        }

        $flush();
    }

    /** Убирает пустые абзацы в начале и в конце. */
    private static function trimEmptyBlocks(DOMElement $root): void
    {
        $isEmpty = function (?DOMNode $n): bool {
            if (! $n instanceof DOMElement || strtolower($n->nodeName) !== 'p') {
                return false;
            }
            $text = trim(str_replace("\u{00A0}", ' ', $n->textContent));
            return $text === '' && $n->getElementsByTagName('img')->length === 0;
        };

        while ($isEmpty($root->firstChild)) {
            $root->removeChild($root->firstChild);
        }
        while ($isEmpty($root->lastChild)) {
            $root->removeChild($root->lastChild);
        }
    }

    /** Для вывода: старые описания без HTML показываем с переносами строк. */
    public static function render(?string $text): string
    {
        $text = (string) $text;

        if ($text === strip_tags($text)) {
            return nl2br(e($text));
        }

        return self::clean($text);
    }

    /** Для загрузки в редактор. */
    public static function toEditorHtml(?string $text): string
    {
        $text = trim((string) $text);

        if ($text === '') {
            return '';
        }

        if ($text !== strip_tags($text)) {
            return self::clean($text);
        }

        return collect(preg_split('/\R{2,}/', $text))
            ->map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>')
            ->implode('');
    }
}
