<?php

namespace App\Services;

use App\Models\ExecutorPayment;
use App\Models\Payment;
use App\Models\Plan;

/** Данные для PDF-инвойсов. */
class InvoiceService
{
    /** Номер инвойса: SL-2026-000123 для компаний, SL-2026-E000123 для оплат исполнителей (разные нумерации). */
    public static function number(Payment|ExecutorPayment $payment): string
    {
        $prefix = $payment instanceof ExecutorPayment ? 'E' : '';

        return 'SL-'.($payment->paid_at ?? $payment->created_at)->format('Y').'-'.$prefix.str_pad((string) ($payment->number ?? $payment->id), 6, '0', STR_PAD_LEFT);
    }

    /** Сумма для PDF: шрифт документа может не содержать знак рубля, поэтому «руб.». */
    public static function rub(int $kopecks): string
    {
        return number_format($kopecks / 100, 2, ',', ' ').' руб.';
    }

    public static function title(Payment|ExecutorPayment $payment): string
    {
        return in_array($payment->status, ['paid', 'partially_refunded', 'refunded'], true)
            ? 'Счёт-квитанция об оплате'
            : 'Счёт на оплату';
    }

    /**
     * Данные одного инвойса.
     *
     * @return array<string,mixed>
     */
    public function data(Payment|ExecutorPayment $payment): array
    {
        if ($payment instanceof ExecutorPayment) {
            return $this->executorData($payment);
        }

        $payment->loadMissing('company.user', 'company.type');
        $plan = $payment->plan_id ? Plan::find($payment->plan_id) : null;
        $meta = (array) $payment->meta;

        if ($payment->purpose === 'boost') {
            $days = max(1, (int) ($meta['days'] ?? 1));
            $unit = (int) round($payment->amount_kopecks / $days);
            $lines = [['name' => 'Приоритетное размещение вакансий', 'note' => 'Сутки приоритета, действуют '.config('slonj.pack_months').' мес.', 'qty' => $days.' сут.', 'price' => $unit, 'sum' => $payment->amount_kopecks]];
        } elseif ($payment->purpose === 'subscription') {
            $period = $plan && $plan->billing_period === 'year' ? 'год' : 'месяц';
            $lines = [['name' => 'Подписка '.($plan?->name ?? ''), 'note' => 'Размещение вакансий, оплаченный период: '.$period, 'qty' => '1', 'price' => $payment->amount_kopecks, 'sum' => $payment->amount_kopecks]];
        } else {
            $lines = [['name' => $plan?->name ?? 'Пакет публикаций', 'note' => $plan ? 'Публикаций: '.$plan->vacancies_limit : null, 'qty' => '1', 'price' => $payment->amount_kopecks, 'sum' => $payment->amount_kopecks]];
        }

        return [
            'payment' => $payment,
            'buyer' => ['name' => $payment->company->name, 'inn' => $payment->company->inn, 'email' => $payment->company->user?->email],
            'seller' => config('slonj.seller'),
            'number' => self::number($payment),
            'title' => self::title($payment),
            'date' => ($payment->paid_at ?? $payment->created_at),
            'lines' => $lines,
            'paid' => in_array($payment->status, ['paid', 'partially_refunded', 'refunded'], true),
            'refunds' => $payment->refunds()->orderBy('created_at')->get(),
        ];
    }

    /** Инвойс по оплате размещения услуги исполнителя. */
    private function executorData(ExecutorPayment $payment): array
    {
        $payment->loadMissing('profile.user', 'service');
        $title = $payment->service?->title ?? (($payment->meta ?? [])['service_title'] ?? 'услуга');
        $months = max(1, (int) $payment->months);
        $profile = $payment->profile;

        return [
            'payment' => $payment,
            'buyer' => ['name' => $profile?->display_name ?? '—', 'inn' => $profile?->inn, 'email' => $profile?->user?->email],
            'seller' => config('slonj.seller'),
            'number' => self::number($payment),
            'title' => self::title($payment),
            'date' => ($payment->paid_at ?? $payment->created_at),
            'lines' => [['name' => 'Размещение услуги «'.$title.'» в каталоге', 'note' => 'Оплаченный срок: '.$months.' '.trans_choice('месяц|месяца|месяцев', $months), 'qty' => $months.' мес.', 'price' => (int) round($payment->amount_kopecks / $months), 'sum' => $payment->amount_kopecks]],
            'paid' => in_array($payment->status, ['paid', 'partially_refunded', 'refunded'], true),
            'refunds' => $payment->refunds()->orderBy('created_at')->get(),
        ];
    }
}
