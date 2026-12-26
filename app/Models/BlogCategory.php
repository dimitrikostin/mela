<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Раздел блога (parent_id = null) или категория внутри раздела. */
class BlogCategory extends Model
{
    use HasUlids;

    protected $guarded = [];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('name');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(BlogPost::class);
    }

    /** id этой категории и её подкатегорий (для раздела) */
    public function treeIds(): array
    {
        return [$this->id, ...$this->children()->pluck('id')->all()];
    }

    public function path(): string
    {
        return $this->parent ? $this->parent->name.' → '.$this->name : $this->name;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
