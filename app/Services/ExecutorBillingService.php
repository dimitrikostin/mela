<?php

namespace App\Services;

use App\Models\ExecutorPayment;
use App\Models\ExecutorService;
use App\Models\ExecutorTariff;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Публикация услуги: каждая услуга оплачивается отдельно на срок из настроек (по умолчанию 30 дней) вперёд (без подписки и автосписаний).
 * Первые 30 дней бесплатны (один раз на профиль). Продление прибавляется к концу текущего срока этой услуги.
 */
class ExecutorBillingService
{
    public function createPayment(ExecutorService $service, ExecutorTariff $tariff, ?string $promoCode = null): ExecutorPayment
    {
        $service->loadMissing('profile');

        if (! $tariff->is_active) {
            throw new DomainException('Этот тариф сейчас недоступен.');
        }

        if ($service->profile->status !== 'approved') {
            throw new DomainException('Опубликовать услугу можно после одобрения профиля администратором.');
        }

        if ($service->is_blocked) {
            throw new DomainException('Услуга заблокирована администратором, оплата невозможна.');
        }

        if (! $service->isApproved()) {
            throw new DomainException('Оплатить можно после того, как администратор одобрит услугу.');
        }

        $amount = $tariff->price_kopecks;
        $promoMeta = [];

        if ($promoCode !== null && trim($promoCode) !== '') {
            $promos = app(PromoService::class);
            $promo = $promos->check($promoCode, 'executor', $service->profile->user);
            $discount = $promos->discount($promo, $amount);
            $amount -= $discount;
            $promoMeta = ['promo_id' => $promo->id, 'promo_code' => $promo->code, 'promo_discount' => $discount, 'price_before' => $tariff->price_kopecks];
        }

        return DB::transaction(function () use ($service, $tariff, $amount, $promoMeta) {
            // Незавершённые прошлые платежи по этой услуге отменяем: активным остаётся только последний
            ExecutorPayment::where('executor_service_id', $service->id)->where('status', 'pending')->update(['status' => 'failed']);

            return ExecutorPayment::create([
                'user_id' => $service->profile->user_id,
                'executor_profile_id' => $service->executor_profile_id,
                'executor_service_id' => $service->id,
                'months' => $tariff->months,
                'amount_kopecks' => $amount,
                'status' => 'pending',
                'provider' => config('services.payments.driver'),
                // with_trial: первая оплата профиля прибавляет к купленному сроку бесплатные первые дни (итого дольше)
                'meta' => ['period_days' => self::periodDays(), 'discount_percent' => $tariff->discount_percent, 'service_title' => $service->title, 'with_trial' => $this->trialAvailable($service->profile)] + $promoMeta,
            ]);
        });
    }

    /** Длина оплаченного «месяца» исполнителя, дней. */
    public static function periodDays(): int
    {
        return max(1, (int) config('slonj.executor.period_days', 30));
    }

    /** Текущая цена одного срока размещения услуги (тариф на 1 период из админки; если его нет — из конфига), копейки. */
    public static function basePriceKopecks(): int
    {
        try {
            $p = \App\Models\ExecutorTariff::where('months', 1)->value('price_kopecks');
        } catch (\Throwable) {
            $p = null;
        }

        return (int) ($p ?: config('slonj.executor.base_price_kopecks', 59000));
    }

    /** Длина «месяца», за который заплатили в этой оплате (срок на момент оплаты; старые оплаты — 30 дней). */
    public static function paymentPeriodDays(ExecutorPayment $payment): int
    {
        return max(1, (int) (((array) $payment->meta)['period_days'] ?? 30));
    }

    /** Можно ли профилю воспользоваться бесплатными первыми 30 днями: один раз, и только если ещё ничего не оплачивалось. */
    public function trialAvailable(\App\Models\ExecutorProfile $profile): bool
    {
        return $profile->status === 'approved'
            && $profile->trial_used_at === null
            && ! ExecutorPayment::where('executor_profile_id', $profile->id)->whereIn('status', ['paid', 'partially_refunded', 'refunded'])->exists();
    }

    /** Бесплатная публикация услуги на первые 30 дней (без оплаты, без карты). Один раз на профиль. */
    public function startTrial(ExecutorService $service): void
    {
        DB::transaction(function () use ($service) {
            $profile = \App\Models\ExecutorProfile::whereKey($service->executor_profile_id)->lockForUpdate()->firstOrFail();
            $service = ExecutorService::whereKey($service->id)->lockForUpdate()->firstOrFail();

            if ($service->is_blocked || ! $service->isApproved()) {
                throw new DomainException('Опубликовать можно после того, как администратор одобрит услугу.');
            }

            if (! $this->trialAvailable($profile)) {
                throw new DomainException('Бесплатные первые 30 дней уже использованы. Выберите тариф ниже.');
            }

            if ($service->isPaidActive()) {
                throw new DomainException('Эта услуга уже опубликована.');
            }

            $days = max(1, (int) config('slonj.executor.trial_days', 30));
            $data = ['paid_until' => now()->addDays($days)];

            if (! $service->first_published_at) {
                $data += ['first_published_at' => now(), 'top_at' => now(), 'listed_at' => now()];
            } else {
                $data += ['top_at' => now(), 'listed_at' => now()];
            }

            $service->forceFill($data)->save();
            $profile->forceFill(['trial_used_at' => now()])->save();

            \App\Models\AccessLog::record('executor.trial', $profile->user_id, 'executor_service', $service->id, ['until' => $data['paid_until']->toDateString()]);
        });

        rescue(fn () => app(AdminNotificationService::class)->executorServicePublished($service->fresh(), 'бесплатный период'), report: false);
    }

    public function checkoutUrl(ExecutorPayment $payment): string
    {
        return \App\Support\PaymentDriver::robokassa()
            ? route('pay.robokassa', ['kind' => 'e', 'id' => $payment->id])
            : \App\Support\LegacyRoute::url('me.payments.pay', $payment);
    }

    /** Оплата подтверждена: продлеваем публикацию услуги. Повторный вызов для уже оплаченного платежа ничего не делает. */
    public function fulfill(ExecutorPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = ExecutorPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== 'pending') {
                return;
            }

            $service = $payment->executor_service_id
                ? ExecutorService::whereKey($payment->executor_service_id)->lockForUpdate()->with('profile')->first()
                : null;

            if (! $service) {
                throw new DomainException('Услуга удалена, оплата невозможна.');
            }

            // Заблокированной услуге или услуге заблокированного профиля продлевать нельзя: деньги не списываются
            if ($service->is_blocked || ! $service->isApproved() || $service->profile->status !== 'approved') {
                throw new DomainException('Услуга или профиль сейчас не одобрены, оплата невозможна.');
            }

            $wasActive = $service->isPaidActive();
            $start = $wasActive ? $service->paid_until : now();

            // Первая оплата профиля: бесплатные первые дни прибавляются к оплаченным (оплатили 30 — действует 60)
            $bonus = 0;
            $profile = \App\Models\ExecutorProfile::whereKey($service->executor_profile_id)->lockForUpdate()->first();
            if (! empty(((array) $payment->meta)['with_trial']) && $profile && $this->trialAvailable($profile)) {
                $bonus = max(1, (int) config('slonj.executor.trial_days', 30));
                $profile->forceFill(['trial_used_at' => now()])->save();
                \App\Models\AccessLog::record('executor.trial', $profile->user_id, 'executor_service', $service->id, ['via_payment' => $payment->id, 'bonus_days' => $bonus]);
            }

            $data = ['paid_until' => $start->copy()->addDays(self::paymentPeriodDays($payment) * max(1, (int) $payment->months) + $bonus)];

            // Первая публикация и повторное размещение после окончания срока ставят услугу на первое место.
            // Продление действующей услуги поднимает её не чаще раза в 25 дней: досрочными платежами подъём не купить.
            if (! $service->first_published_at) {
                $data += ['first_published_at' => now(), 'top_at' => now(), 'listed_at' => now()];
            } elseif (! $wasActive) {
                $data += ['top_at' => now(), 'listed_at' => now()];
            } elseif (! $service->top_at || $service->top_at->lte(now()->subDays((int) config('slonj.executor.renew_raise_days', 25)))) {
                $data += ['top_at' => now()];
            }

            $service->forceFill($data)->save();

            $meta = (array) $payment->meta;
            $meta['bonus_days'] = $bonus;
            $payment->update(['status' => 'paid', 'paid_at' => now(), 'meta' => $meta]);
            app(PromoService::class)->redeem('executor', $payment, (int) $payment->user_id);

            DB::afterCommit(function () use ($payment, $service, $wasActive) {
                rescue(function () use ($payment, $service, $wasActive) {
                    $admin = app(AdminNotificationService::class);
                    $admin->executorPaymentPaid($payment->fresh());
                    if (! $wasActive) {
                        $admin->executorServicePublished($service->fresh(), 'оплата');
                    }
                }, report: false);
            });
        });
    }

    /**
     * Возврат по оплате исполнителя. При $revoke оплаченный срок услуги сокращается на дни, пропорциональные возвращённой сумме
     * (полный возврат снимает все оплаченные дни; бесплатные бонусные дни остаются), но не короче текущего момента.
     */
    public function refund(ExecutorPayment $payment, int $kopecks, string $reason, \App\Models\User $admin, bool $revoke = false): \App\Models\ExecutorRefund
    {
        return DB::transaction(function () use ($payment, $kopecks, $reason, $admin, $revoke) {
            $payment = ExecutorPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! in_array($payment->status, ['paid', 'partially_refunded'], true)) {
                throw new DomainException('Вернуть можно только оплаченный платёж.');
            }

            $left = $payment->refundable();

            if ($kopecks < 1) {
                throw new DomainException('Сумма возврата должна быть больше нуля.');
            }
            if ($kopecks > $left) {
                throw new DomainException('Сумма возврата больше доступного остатка: '.\App\Support\Money::format($left).'.');
            }

            $refund = \App\Models\ExecutorRefund::create([
                'executor_payment_id' => $payment->id, 'admin_id' => $admin->id,
                'amount_kopecks' => $kopecks, 'reason' => $reason, 'revoked' => $revoke,
            ]);

            // Оплачено через Robokassa: возврат через её API; отказ отменяет возврат на сайте
            app(\App\Payments\GatewayService::class)->refund($payment, $kopecks, 'executor_refund', (string) $refund->id);

            $total = (int) $payment->refunded_kopecks + $kopecks;
            $payment->update(['refunded_kopecks' => $total, 'status' => $total >= $payment->amount_kopecks ? 'refunded' : 'partially_refunded']);

            if ($revoke && $payment->executor_service_id && ($service = ExecutorService::whereKey($payment->executor_service_id)->lockForUpdate()->first()) && $service->paid_until) {
                // Снимаем оплаченные дни пропорционально возвращённой сумме (а не целыми месяцами: частичный возврат
                // «за неиспользованные дни» раньше округлялся до 0 месяцев и срок не менялся). Бесплатные бонусные дни не снимаются.
                $paidDays = self::paymentPeriodDays($payment) * max(1, (int) $payment->months);
                $days = (int) round($paidDays * $kopecks / max(1, (int) $payment->amount_kopecks));
                $days = min($days, $paidDays);

                if ($days > 0) {
                    $until = $service->paid_until->copy()->subDays($days);
                    $service->forceFill(['paid_until' => $until->isFuture() ? $until : now()])->save();
                }
            }

            \App\Models\AdminAuditLog::create([
                'admin_id' => $admin->id, 'action' => 'executor_payment.refund', 'subject_type' => 'executor_payment', 'subject_id' => $payment->id,
                'details' => ['amount_kopecks' => $kopecks, 'revoked' => $revoke, 'reason' => $reason],
            ]);

            if ($payment->user) {
                app(Notifier::class)->notify($payment->user, 'billing', 'Возврат средств',
                    'По оплате размещения услуги оформлен возврат '.\App\Support\Money::format($kopecks).'.'.($revoke ? ' Оплаченный срок размещения сокращён.' : ''),
                    \App\Support\LegacyRoute::url('me.billing'), 'Открыть оплату');
            }

            return $refund;
        });
    }
}
