<?php

namespace App\Jobs;

use App\Models\ListingImage;
use App\Services\ImageOptimizer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Сырой файл (media-raw/...) → WebP-варианты на диске MEDIA_DISK (public или S3 reg.ru).
 * Запускается в очереди (Redis), чтобы пользователь не ждал обработку 10 фото.
 */
class ProcessListingImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public array $backoff = [5, 30];

    public function __construct(public ListingImage $image, public string $rawPath)
    {
        $this->onQueue('media');
    }

    public function handle(ImageOptimizer $optimizer): void
    {
        $raw = Storage::disk(config('media.raw_disk'));
        if (! $raw->exists($this->rawPath)) {
            $this->image->update(['status' => 'failed']);

            return;
        }

        $result = $optimizer->process(
            $raw->path($this->rawPath),
            config('media.sizes'),
            config('media.quality'),
            config('media.max_megapixels'),
        );

        $disk = ListingImage::disk();
        $widths = [];
        $uploaded = [];

        foreach ($result['variants'] as $key => $variant) {
            $widths[$key] = $variant['width'];
            $path = "{$this->image->base}-{$variant['width']}.webp";
            if (isset($uploaded[$path])) {
                continue; // одинаковые варианты маленького оригинала
            }

            $disk->put($path, $variant['data'], [
                'visibility' => 'public',
                'ContentType' => 'image/webp',
                'CacheControl' => config('media.cache_control'),
            ]);
            $uploaded[$path] = true;
        }

        $this->image->update([
            'variants' => $widths,
            'width' => $result['width'],
            'height' => $result['height'],
            'color' => $result['color'],
            'status' => 'ready',
        ]);

        $raw->delete($this->rawPath);
        Cache::forget('similar:'.$this->image->listing_id);
    }

    public function failed(Throwable $e): void
    {
        Log::warning('Image processing failed', ['image' => $this->image->id, 'error' => $e->getMessage()]);
        $this->image->update(['status' => 'failed']);
        Storage::disk(config('media.raw_disk'))->delete($this->rawPath);
    }
}
