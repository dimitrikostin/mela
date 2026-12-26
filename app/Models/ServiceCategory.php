<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('name');
    }

    public function services(): HasMany
    {
        return $this->hasMany(ExecutorService::class);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /** Все категории двумя уровнями: корни с активными потомками. */
    public static function tree(bool $onlyActive = true)
    {
        return self::whereNull('parent_id')
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->with(['children' => fn ($q) => $onlyActive ? $q->where('is_active', true) : $q])
            ->orderBy('sort')->orderBy('name')
            ->get();
    }

    /** «Категория → подкатегория» для подписей. */
    public function path(): string
    {
        return $this->parent ? $this->parent->name.' → '.$this->name : $this->name;
    }
}
