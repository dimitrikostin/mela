<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Логотипы из админки (Оформление): символ в шапке и крупный логотип с надписью в подвале. PNG или SVG.
 * SVG проверяется: файл с кодом, внешними ссылками или встроенным HTML не принимается — иначе через него можно выполнить скрипт на домене сайта.
 */
class Logo
{
    public const SLOTS = [
        'header' => ['label' => 'Шапка', 'h' => 36, 'min' => 20, 'max' => 64],
        'footer' => ['label' => 'Подвал', 'h' => 96, 'min' => 40, 'max' => 200],
        // Логотип в счёте-квитанции (PDF). Не загружен — берётся логотип подвала
        'doc' => ['label' => 'Документы', 'h' => 56, 'min' => 24, 'max' => 120],
    ];

    public const MAX_KB = 1024;

    public static function url(string $slot): ?string
    {
        $path = SiteSettings::get('logo_'.$slot);

        return $path ? Storage::disk(config('slonj.media.disk'))->url($path) : null;
    }

    public static function height(string $slot): int
    {
        $s = self::SLOTS[$slot];
        $h = (int) (SiteSettings::get('logo_'.$slot.'_h') ?: $s['h']);

        return max($s['min'], min($s['max'], $h));
    }

    /** Сохраняет файл и возвращает путь в хранилище; при ошибке — \DomainException с понятным текстом. */
    public static function store(string $slot, UploadedFile $file): string
    {
        $raw = (string) file_get_contents($file->getRealPath());
        $isSvg = str_contains(strtolower(substr(ltrim($raw), 0, 1000)), '<svg') || str_starts_with(ltrim($raw), '<?xml');

        if ($isSvg) {
            $raw = self::checkSvg($raw);
            $ext = 'svg';
            $mime = 'image/svg+xml';
        } else {
            $info = @getimagesizefromstring($raw);
            if (! $info || $info[2] !== IMAGETYPE_PNG) {
                throw new \DomainException('Нужен файл PNG или SVG.');
            }
            if ($info[0] > 4000 || $info[1] > 4000) {
                throw new \DomainException('PNG слишком большой: не больше 4000×4000 px.');
            }
            $ext = 'png';
            $mime = 'image/png';
        }

        $disk = config('slonj.media.disk');
        $path = 'site/logo/'.$slot.'-'.Str::lower(Str::random(10)).'.'.$ext;
        Storage::disk($disk)->put($path, $raw, ['visibility' => 'public', 'mimetype' => $mime, 'ContentType' => $mime]);

        if ($old = SiteSettings::get('logo_'.$slot)) {
            Storage::disk($disk)->delete($old);
        }
        SiteSettings::set('logo_'.$slot, $path);

        return $path;
    }

    public static function remove(string $slot): void
    {
        if ($old = SiteSettings::get('logo_'.$slot)) {
            Storage::disk(config('slonj.media.disk'))->delete($old);
        }
        SiteSettings::set('logo_'.$slot, null);
    }

    /** Пропускает только «чистую» векторную графику. Возвращает SVG без XML-пролога и комментариев. */
    public static function checkSvg(string $svg): string
    {
        $svg = preg_replace('/^\xEF\xBB\xBF/', '', $svg);
        // Обычный DOCTYPE из Illustrator безопасен — убираем его; с внутренними определениями ([...]) файл не примем
        $svg = preg_replace('/<!DOCTYPE[^\[>]*>/i', '', $svg);
        $lower = strtolower($svg);

        $bad = [
            '<!doctype' => 'DOCTYPE', '<!entity' => 'ENTITY', '<script' => 'скрипт', '<foreignobject' => 'встроенный HTML',
            '<iframe' => 'iframe', '<embed' => 'embed', '<object' => 'object', 'javascript:' => 'javascript-ссылка',
            '@import' => 'импорт стилей',
        ];
        foreach ($bad as $needle => $what) {
            if (str_contains($lower, $needle)) {
                throw new \DomainException('SVG содержит '.$what.'. Сохраните логотип как «простой SVG» (в Figma, Illustrator или Inkscape — «Plain SVG», текст в кривых) или загрузите PNG.');
            }
        }
        if (preg_match('/\son[a-z]+\s*=/i', $svg)) {
            throw new \DomainException('SVG содержит обработчики событий (onload и т. п.). Сохраните как «простой SVG» или загрузите PNG.');
        }
        if (preg_match('/(?:xlink:)?href\s*=\s*["\'](?!#)/i', $svg) || preg_match('/url\(\s*+["\']?+(?!#)/i', $svg)) {
            throw new \DomainException('SVG ссылается на внешние файлы. Сохраните как «простой SVG» (без ссылок, текст в кривых) или загрузите PNG.');
        }

        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($svg, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if ($doc === false || strtolower($doc->getName()) !== 'svg') {
            throw new \DomainException('Файл не похож на корректный SVG.');
        }

        // Без viewBox картинка не масштабируется по высоте — подскажем сразу
        if (! isset($doc['viewBox']) && ! isset($doc['viewbox'])) {
            throw new \DomainException('В SVG нет атрибута viewBox — логотип не будет масштабироваться. Экспортируйте с viewBox.');
        }

        return $svg;
    }

    /**
     * Логотип для PDF-документов как data:URI (dompdf не ходит за картинками по сети): свой логотип документов,
     * иначе логотип подвала; null — логотипа нет. SVG dompdf рисует упрощённо — для документов лучше PNG.
     */
    public static function docDataUri(): ?string
    {
        foreach (['doc', 'footer'] as $slot) {
            $path = SiteSettings::get('logo_'.$slot);
            if (! $path) {
                continue;
            }
            try {
                $raw = Storage::disk(config('slonj.media.disk'))->get($path);
            } catch (\Throwable) {
                $raw = null;
            }
            if ($raw) {
                return 'data:'.(str_ends_with(strtolower($path), '.svg') ? 'image/svg+xml' : 'image/png').';base64,'.base64_encode($raw);
            }
        }

        return null;
    }
}
