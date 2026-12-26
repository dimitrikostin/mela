<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ServiceRequestPhoto extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function url(): string
    {
        return Storage::disk(config('slonj.media.disk'))->url($this->image_path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk(config('slonj.media.disk'))->url($this->thumb_path);
    }
}
