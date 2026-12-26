<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Статья блога. На сайте — только опубликованные (status = published), новые первыми. */
class BlogPost extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Блок «Новое в блоге» на главной кешируется на 5 минут — сбрасываем его при любом изменении статьи. */
    protected static function booted(): void
    {
        $forget = fn () => \Illuminate\Support\Facades\Cache::forget('home.blog3');
        static::saved($forget);
        static::deleted($forget);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk(config('slonj.media.disk'))->url($this->cover_path) : null;
    }

    /** Короткое описание для карточки и meta description: из текста статьи. */
    public function excerpt(int $len = 180): string
    {
        return \App\Support\Seo::text($this->body, $len);
    }

    /** rgba() подложки заголовка на обложке */
    public function bandRgba(): string
    {
        $hex = ltrim((string) $this->cover_band, '#');
        if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            $hex = '000000';
        }
        [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));

        return 'rgba('.$r.','.$g.','.$b.','.round(max(0, min(95, (int) $this->cover_band_opacity)) / 100, 2).')';
    }

    public function titleColor(): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', (string) $this->cover_title_color) ? $this->cover_title_color : '#ffffff';
    }
}
