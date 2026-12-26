<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ListingPhoto extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;

    protected $guarded = [];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function url(): string
    {
        return Storage::disk(config('slonj.media.disk'))->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk(config('slonj.media.disk'))->url($this->thumb_path ?: $this->path);
    }
}
