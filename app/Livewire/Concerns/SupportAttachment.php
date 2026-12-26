<?php

namespace App\Livewire\Concerns;

use App\Models\SupportThread;
use App\Services\ExecutorPhotoService;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

/** Скриншот к сообщению в поддержке: проверка, сохранение на приватный диск (как фото в чатах). */
trait SupportAttachment
{
    use WithFileUploads, DropsMissingUploads;

    public $image = null;

    protected function imageRules(): array
    {
        return ['image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:'.(int) config('slonj.media.photo_max_kb', 5120)];
    }

    protected function imageMessages(): array
    {
        return [
            'image.mimes' => 'Приложите изображение JPG, PNG или WebP.',
            'image.max' => 'Файл слишком большой: не больше '.round(config('slonj.media.photo_max_kb', 5120) / 1024).' МБ.',
            'image.uploaded' => 'Файл не загрузился, попробуйте ещё раз.',
        ];
    }

    /** Сохраняет скриншот и возвращает путь или null. Бросает DomainException, если файл не принят. */
    protected function storeSupportImage(SupportThread $thread): ?string
    {
        if (! $this->image) {
            return null;
        }

        return app(ExecutorPhotoService::class)->storeScaled(
            $this->image->getRealPath(),
            config('slonj.media.chat_disk'),
            'support/'.$thread->id,
            (int) config('slonj.media.chat_image_side', 1600),
        );
    }

    protected function deleteSupportImage(?string $path): void
    {
        if ($path) {
            Storage::disk(config('slonj.media.chat_disk'))->delete($path);
        }
    }
}
