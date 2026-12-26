<?php

namespace App\Support;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Безопасная работа с временными файлами Livewire: битый файл не должен ронять отрисовку страницы. */
class Uploads
{
    public static function usable($f): bool
    {
        if (! $f instanceof TemporaryUploadedFile) {
            return true;
        }
        try {
            if (! $f->exists()) {
                return false;
            }
            $real = $f->getRealPath();
            if ($real && is_dir($real)) {
                return false;
            }

            return $f->getSize() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /** URL превью или null, если файл не картинка или не читается. */
    public static function preview($f): ?string
    {
        if (! $f instanceof TemporaryUploadedFile || ! self::usable($f)) {
            return null;
        }
        try {
            return $f->isPreviewable() ? $f->temporaryUrl() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
