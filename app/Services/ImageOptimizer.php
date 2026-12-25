<?php

namespace App\Services;

use GdImage;
use RuntimeException;

/**
 * Оптимизация фото на чистом GD — без тяжёлых зависимостей (есть в любом PHP-образе).
 *
 *  1. проверка типа и размера (защита от decompression bomb);
 *  2. поворот по EXIF Orientation (фото с телефонов);
 *  3. уменьшение до нескольких размеров (только вниз, без апскейла), каждый следующий — из предыдущего;
 *  4. кодирование в WebP (метаданные, включая GPS, не переносятся);
 *  5. средний цвет — для цветной заглушки, пока картинка грузится.
 */
class ImageOptimizer
{
    private const ALLOWED = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF, IMAGETYPE_BMP];

    /**
     * @param  array<string,int>  $sizes  ключ => максимальная сторона, напр. ['lg' => 1600, 'md' => 960, 'sm' => 480]
     * @return array{width:int, height:int, color:string, variants: array<string, array{width:int, height:int, data:string}>}
     */
    public function process(string $path, array $sizes, int $quality = 78, int $maxMegapixels = 40): array
    {
        $info = @getimagesize($path);
        if (! $info || ! in_array($info[2], self::ALLOWED, true)) {
            throw new RuntimeException('Файл не является поддерживаемым изображением');
        }
        if ($info[0] * $info[1] > $maxMegapixels * 1_000_000) {
            throw new RuntimeException("Изображение больше {$maxMegapixels} Мп");
        }

        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (! $img instanceof GdImage) {
            throw new RuntimeException('Не удалось прочитать изображение');
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $img = $this->applyExifOrientation($img, $path);
        }
        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }

        arsort($sizes); // от большего к меньшему
        $variants = [];
        $current = $img;
        $prevWidth = null;

        foreach ($sizes as $key => $max) {
            [$w, $h] = $this->fit(imagesx($current), imagesy($current), $max);

            // Маленький оригинал: не плодим одинаковые файлы, ссылаемся на уже готовый вариант
            if ($prevWidth !== null && $w === $prevWidth) {
                $variants[$key] = end($variants);
                continue;
            }

            $current = $this->resize($current, $w, $h);
            $variants[$key] = ['width' => $w, 'height' => $h, 'data' => $this->webp($current, $quality)];
            $prevWidth = $w;
        }

        $first = reset($variants);

        return [
            'width' => $first['width'],
            'height' => $first['height'],
            'color' => $this->averageColor($current),
            'variants' => $variants,
        ];
    }

    private function fit(int $w, int $h, int $max): array
    {
        $scale = min(1, $max / max($w, $h));

        return [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
    }

    private function resize(GdImage $src, int $w, int $h): GdImage
    {
        if (imagesx($src) === $w && imagesy($src) === $h) {
            return $src;
        }

        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));

        return $dst;
    }

    private function webp(GdImage $img, int $quality): string
    {
        ob_start();
        imagewebp($img, null, $quality);

        return (string) ob_get_clean();
    }

    private function averageColor(GdImage $img): string
    {
        $px = imagecreatetruecolor(1, 1);
        imagecopyresampled($px, $img, 0, 0, 0, 0, 1, 1, imagesx($img), imagesy($img));
        $rgb = imagecolorat($px, 0, 0);

        return sprintf('#%02x%02x%02x', ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
    }

    private function applyExifOrientation(GdImage $img, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }

        $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        // imagerotate крутит против часовой стрелки; сначала поворот, затем отражение
        $img = match ($o) {
            3, 4 => imagerotate($img, 180, 0),
            5, 6 => imagerotate($img, -90, 0),
            7, 8 => imagerotate($img, 90, 0),
            default => $img,
        };

        if (in_array($o, [2, 4, 5, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }

        return $img;
    }
}
