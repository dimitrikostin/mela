<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    protected $guarded = [];

    public const TYPES = ['listing' => Listing::class];

    private static ?array $cache = null;

    /** Есть ли объявление в избранном у текущего пользователя (один запрос на страницу). */
    public static function has(string $type, string $id): bool
    {
        $uid = auth()->id();

        if (! $uid) {
            return false;
        }

        self::$cache ??= static::where('user_id', $uid)->get(['type', 'item_id'])->map(fn ($f) => $f->type.':'.$f->item_id)->flip()->all();

        return isset(self::$cache[$type.':'.$id]);
    }

    public static function forget(): void
    {
        self::$cache = null;
    }
}
