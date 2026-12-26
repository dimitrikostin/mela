<?php

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Фото исполнителя: проверка, поворот по EXIF, обрезка до квадрата, сжатие до JPEG.
 * Файл всегда перекодируется заново, поэтому метаданные (в том числе GPS) и встроенный код не сохраняются.
 * Хранится на диске config('slonj.media.disk'); смена диска на S3 — только настройка MEDIA_DISK.
 */
class ExecutorPhotoService
{
    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /** Фото профиля: квадрат. Сохраняет и возвращает относительный путь. Прежнее фото удаляет. */
    public function store(string $tmpPath, string $profileId, ?string $oldPath, int $minSide = 200): string
    {
        $src = $this->load($tmpPath, $minSide);

        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $size = min((int) config('slonj.media.photo_size', 512), $side);

        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // прозрачность PNG заливаем белым
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);

        $path = trim(config('slonj.media.photos_dir'), '/').'/'.$profileId.'-'.Str::random(32).'.jpg';
        Storage::disk(config('slonj.media.disk'))->put($path, $this->jpeg($dst), config('slonj.media.acl', true) ? 'public' : []);
        $this->writeMini($dst, $path);

        if ($oldPath) {
            $this->delete($oldPath);
        }

        return $path;
    }

    /** Путь очень маленькой копии фото (для списков): рядом с основным файлом, к имени добавляется -mini. */
    public static function miniPath(string $path): string
    {
        return preg_replace('/\.jpg$/', '-mini.jpg', $path);
    }

    private function writeMini(\GdImage $square, string $path): void
    {
        $side = (int) config('slonj.media.mini_size', 96);
        $mini = imagecreatetruecolor($side, $side);
        imagecopyresampled($mini, $square, 0, 0, 0, 0, $side, $side, imagesx($square), imagesy($square));
        Storage::disk(config('slonj.media.disk'))->put(self::miniPath($path), $this->jpeg($mini), config('slonj.media.acl', true) ? 'public' : []);
    }

    /** Создаёт маленькую копию для уже загруженного фото (команда photos:mini). */
    public function makeMiniFor(string $path): bool
    {
        $disk = Storage::disk(config('slonj.media.disk'));

        if (! $disk->exists($path)) {
            return false;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'mini');
        file_put_contents($tmp, $disk->get($path));

        try {
            $src = $this->load($tmp, 1);
            $this->writeMini($src, $path);
        } finally {
            @unlink($tmp);
        }

        return true;
    }

    /** Копия уже сохранённого изображения в файл-фото профиля исполнителя (логотип компании → фото профиля). Возвращает путь или null. */
    public function copyToProfilePhoto(string $sourcePath, string $profileId): ?string
    {
        return $this->viaTemp($sourcePath, fn ($tmp) => $this->store($tmp, $profileId, null, 1)); // логотип компании меньше 200 px — это нормально
    }

    /** Копия фото профиля в логотип компании (если у компании логотипа ещё нет). */
    public function copyToLogo(string $sourcePath, string $companyId): ?string
    {
        return $this->viaTemp($sourcePath, fn ($tmp) => $this->storeLogo($tmp, $companyId, null));
    }

    private function viaTemp(string $sourcePath, \Closure $store): ?string
    {
        $disk = Storage::disk(config('slonj.media.disk'));

        if (! $disk->exists($sourcePath)) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'cp');
        file_put_contents($tmp, $disk->get($sourcePath));

        try {
            return $store($tmp);
        } catch (DomainException) {
            return null;
        } finally {
            @unlink($tmp);
        }
    }

    /** Логотип компании: сохраняется пропорционально, длинная сторона до logo_side px. */
    public function storeLogo(string $tmpPath, string $companyId, ?string $oldPath): string
    {
        $path = $this->storeScaled($tmpPath, config('slonj.media.disk'), config('slonj.media.logos_dir', 'companies/logos'), (int) config('slonj.media.logo_side', 160), 'public');

        if ($oldPath) {
            $this->delete($oldPath);
        }

        return $path;
    }

    /**
     * Изображение с сохранением пропорций, длинная сторона не больше $maxSide. Перекодируется в JPEG (метаданные удаляются).
     * $disk и $visibility задаёт вызывающий: фото чата хранятся на приватном диске и отдаются только участникам.
     */
    public function storeScaled(string $tmpPath, string $disk, string $dir, int $maxSide, string $visibility = 'private'): string
    {
        $src = $this->load($tmpPath, 1);

        $w = imagesx($src);
        $h = imagesy($src);
        $k = min(1, $maxSide / max($w, $h));
        $nw = max(1, (int) round($w * $k));
        $nh = max(1, (int) round($h * $k));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $path = trim($dir, '/').'/'.Str::random(40).'.jpg';
        Storage::disk($disk)->put($path, $this->jpeg($dst), config('slonj.media.acl', true) ? $visibility : []);

        return $path;
    }

    /** Фото работы: большое и превью. Возвращает [image_path, thumb_path] на публичном диске. */
    public function storeWork(string $tmpPath): array
    {
        $disk = config('slonj.media.disk');
        $dir = config('slonj.media.works_dir', 'executors/works');

        $full = $this->storeScaled($tmpPath, $disk, $dir, (int) config('slonj.media.work_side', 1600), 'public');

        try {
            $thumb = $this->storeScaled($tmpPath, $disk, $dir, (int) config('slonj.media.work_thumb', 480), 'public');
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($full);
            throw $e;
        }

        return [$full, $thumb];
    }

    /** Фото заявки: большое и превью, публичный диск. Возвращает [image_path, thumb_path]. */
    public function storeRequest(string $tmpPath): array
    {
        $disk = config('slonj.media.disk');
        $dir = config('slonj.media.requests_dir', 'requests/photos');

        $full = $this->storeScaled($tmpPath, $disk, $dir, (int) config('slonj.media.work_side', 1600), 'public');

        try {
            $thumb = $this->storeScaled($tmpPath, $disk, $dir, (int) config('slonj.media.work_thumb', 480), 'public');
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($full);
            throw $e;
        }

        return [$full, $thumb];
    }

    public function deleteWork(string ...$paths): void
    {
        Storage::disk(config('slonj.media.disk'))->delete(array_filter($paths));
    }

    /** Проверяет файл и возвращает GD-ресурс с поворотом по EXIF. */
    private function load(string $tmpPath, int $minSide): \GdImage
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new DomainException('На сервере не включено расширение GD, загрузка фото недоступна.');
        }

        if (! is_file($tmpPath)) {
            throw new DomainException('Файл не найден: выберите его заново.');
        }

        $info = @getimagesize($tmpPath);

        if (! $info || ! in_array($info[2], self::TYPES, true)) {
            throw new DomainException('Загрузите изображение JPG, PNG или WebP.');
        }

        if ($info[0] * $info[1] > (int) config('slonj.media.photo_max_pixels')) {
            throw new DomainException('Изображение слишком большое по размеру в пикселях.');
        }

        if ($info[0] < $minSide || $info[1] < $minSide) {
            throw new DomainException("Фото слишком маленькое: нужно не меньше {$minSide}×{$minSide} пикселей.");
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
            IMAGETYPE_PNG => @imagecreatefrompng($tmpPath),
            default => @imagecreatefromwebp($tmpPath),
        };

        if (! $src) {
            throw new DomainException('Не удалось прочитать изображение.');
        }

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmpPath);
            $angle = match ($exif['Orientation'] ?? 1) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
            if ($angle) {
                $rotated = imagerotate($src, $angle, 0);
                if ($rotated) {
                    $src = $rotated;
                }
            }
        }

        return $src;
    }

    private function jpeg(\GdImage $img): string
    {
        ob_start();
        imagejpeg($img, null, 85);

        return (string) ob_get_clean();
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(config('slonj.media.disk'))->delete([$path, self::miniPath($path)]);
        }
    }
}
