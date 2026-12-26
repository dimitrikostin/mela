<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExecutorTariff extends Model
{
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Цена за $months месяцев при базовой месячной цене и скидке в процентах, в копейках (округление до целого рубля вверх не делаем). */
    public static function calc(int $baseKopecks, int $months, int $discountPercent): int
    {
        return (int) round($baseKopecks * $months * (100 - $discountPercent) / 100);
    }

    public function label(): string
    {
        $d = \App\Services\ExecutorBillingService::periodDays();

        return $this->months === 1 ? $d.' '.trans_choice('день|дня|дней', $d) : $this->months.' '.trans_choice('месяц|месяца|месяцев', $this->months);
    }

    /** Сколько стоил бы тот же срок без скидки. */
    public function fullPrice(): int
    {
        return (int) round($this->price_kopecks * 100 / max(1, 100 - $this->discount_percent));
    }
}
