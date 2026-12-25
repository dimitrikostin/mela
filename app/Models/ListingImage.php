<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Фото объявления. На диске (локально или в S3 reg.ru) лежат только WebP-варианты:
 *   {base}-{ширина}.webp, например listings/15/01jf...-480.webp
 * variants = {"lg": 1600, "md": 960, "sm": 480} — фактические ширины.
 */
class ListingImage extends Model
{
    protected $fillable = ['listing_id', 'base', 'variants', 'width', 'height', 'color', 'status', 'position'];

    protected function casts(): array
    {
        return ['variants' => 'array'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public static function disk()
    {
        return Storage::disk(config('media.disk'));
    }

    public function url(string $size = 'md'): string
    {
        $variants = $this->variants ?? [];
        $width = $variants[$size] ?? (end($variants) ?: 0);

        return static::disk()->url("{$this->base}-{$width}.webp");
    }

    /** srcset="...-480.webp 480w, ...-960.webp 960w, ..." */
    public function srcset(): string
    {
        return collect($this->variants ?? [])->unique()->sort()
            ->map(fn ($w) => static::disk()->url("{$this->base}-{$w}.webp")." {$w}w")
            ->implode(', ');
    }

    /** Все файлы этого фото (уникальные ширины) */
    public function paths(): array
    {
        return collect($this->variants ?? [])->unique()
            ->map(fn ($w) => "{$this->base}-{$w}.webp")->values()->all();
    }

    protected static function booted(): void
    {
        static::deleted(function (ListingImage $img) {
            // demo/* — общие картинки сидера, их не трогаем
            if (! str_starts_with((string) $img->base, 'demo/') && $paths = $img->paths()) {
                static::disk()->delete($paths);
            }
        });
    }
}
