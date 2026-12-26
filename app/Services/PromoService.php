<?php

namespace App\Services;

use App\Models\PromoCode;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Промокоды на тарифы. Скидка фиксируется в платеже при создании; код «сгорает» только после оплаты. */
class PromoService
{
    public static function normalize(string $code): string
    {
        return mb_strtoupper(preg_replace('/\s+/', '', $code));
    }

    /** Проверяет код для пользователя и области ($scope: plan|executor). Бросает DomainException с понятным текстом. */
    public function check(string $code, string $scope, User $user): PromoCode
    {
        if (! \App\Support\Features::promo()) {
            throw new DomainException('Промокоды сейчас не принимаются.');
        }

        $code = self::normalize($code);
        $p = PromoCode::where('code', $code)->first();

        if (! $p || ! $p->is_active) {
            throw new DomainException('Такого промокода нет или он выключен.');
        }

        if ($p->scope !== 'all' && $p->scope !== $scope) {
            throw new DomainException('Этот промокод действует на другие тарифы.');
        }

        if (($p->starts_at && $p->starts_at->isFuture()) || ($p->ends_at && $p->ends_at->isPast())) {
            throw new DomainException('Срок действия промокода не подходит.');
        }

        if ($p->mode === 'personal' && $p->user_id !== $user->id) {
            throw new DomainException('Этот промокод выдан другому пользователю.');
        }

        if ($p->mode === 'personal' && $p->used_count > 0) {
            throw new DomainException('Этот промокод уже использован.');
        }

        if ($p->max_uses && $p->used_count >= $p->max_uses) {
            throw new DomainException('Лимит применений промокода исчерпан.');
        }

        if (DB::table('promo_redemptions')->where('promo_code_id', $p->id)->where('user_id', $user->id)->exists()) {
            throw new DomainException('Вы уже использовали этот промокод.');
        }

        return $p;
    }

    /** Размер скидки в копейках. Платёж не может стать меньше 1 ₽. */
    public function discount(PromoCode $p, int $amountKopecks): int
    {
        $d = $p->discount_type === 'percent'
            ? (int) floor($amountKopecks * min(100, $p->discount_value) / 100)
            : (int) $p->discount_value;

        return max(0, min($d, $amountKopecks - 100));
    }

    /** Фиксирует применение после успешной оплаты (только если в платеже есть промокод). */
    public function redeem(string $type, $payment, int $userId): void
    {
        $meta = (array) $payment->meta;

        if (empty($meta['promo_id'])) {
            return;
        }

        $done = DB::table('promo_redemptions')->insertOrIgnore([
            'promo_code_id' => $meta['promo_id'], 'user_id' => $userId, 'payment_type' => $type, 'payment_id' => $payment->id,
            'discount_kopecks' => (int) ($meta['promo_discount'] ?? 0), 'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($done) {
            PromoCode::whereKey($meta['promo_id'])->increment('used_count');
        }
    }
}
