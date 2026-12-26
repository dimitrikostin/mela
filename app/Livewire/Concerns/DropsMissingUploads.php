<?php

namespace App\Livewire\Concerns;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Временный файл Livewire мог исчезнуть (очистка, повторная отправка формы). Проверка такого файла падает с 500
 * (UnableToRetrieveMetadata), поэтому перед validate() убираем из свойств файлы, которых уже нет, и возвращаем их количество.
 */
trait DropsMissingUploads
{
    /** Вызывается из браузера при выборе нового файла: старое сообщение об ошибке загрузки убирается, дальше работаем с новым файлом. */
    public function clearUploadErrors(): void
    {
        $this->resetErrorBag();
    }

    /** Убирает из списка файлы, которые не читаются (например, слишком длинное имя): остальные остаются. */
    protected function pruneBrokenUploads(string $prop): void
    {
        $value = $this->{$prop} ?? null;
        if (! is_array($value)) {
            return;
        }
        $keep = array_values(array_filter($value, fn ($f) => \App\Support\Uploads::usable($f)));
        if (count($keep) !== count($value)) {
            $this->{$prop} = $keep;
            $this->addError($prop, 'Часть файлов не загрузилась (возможно, слишком длинное имя). Переименуйте их короче и выберите заново.');
        }
    }

    protected function dropMissingUploads(string ...$props): int
    {
        $dropped = 0;
        $alive = fn ($f) => \App\Support\Uploads::usable($f);

        foreach ($props as $prop) {
            $value = $this->{$prop} ?? null;

            if (is_array($value)) {
                $keep = array_values(array_filter($value, $alive));
                $dropped += count($value) - count($keep);
                $this->{$prop} = $keep;
            } elseif ($value !== null && ! $alive($value)) {
                $this->{$prop} = null;
                $dropped++;
            }
        }

        if ($dropped) {
            $this->addError($props[0], 'Файл не загрузился или уже обработан. Выберите его заново.');
        }

        return $dropped;
    }
}
