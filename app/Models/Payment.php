<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Payment extends Model
{
    protected $fillable = ['user_id', 'listing_id', 'package', 'amount', 'status', 'provider', 'payload', 'paid_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function packageConfig(): array
    {
        return config('promotions.'.$this->package, []);
    }

    public function description(): string
    {
        return ($this->packageConfig()['title'] ?? 'Услуга').' — объявление #'.$this->listing_id;
    }

    /**
     * Идемпотентно помечает платёж оплаченным и применяет услугу к объявлению.
     * Повторный вызов ResultURL от Robokassa ничего не сломает.
     */
    public function markPaid(array $payload = []): void
    {
        DB::transaction(function () use ($payload) {
            /** @var Payment $p */
            $p = static::whereKey($this->id)->lockForUpdate()->first();
            if ($p->status === 'paid') {
                return;
            }

            $p->update(['status' => 'paid', 'paid_at' => now(), 'payload' => $payload]);

            $listing = $p->listing()->lockForUpdate()->first();
            if (! $listing) {
                return;
            }

            $days = (int) ($p->packageConfig()['days'] ?? 0);
            $extend = fn ($until) => ($until && $until->isFuture() ? $until : now())->copy()->addDays($days);

            match ($p->package) {
                'up' => $listing->bumped_at = now(),
                'top' => [$listing->promoted_until = $extend($listing->promoted_until), $listing->bumped_at = now()],
                'vip' => [
                    $listing->vip_until = $extend($listing->vip_until),
                    $listing->promoted_until = $extend($listing->promoted_until),
                    $listing->bumped_at = now(),
                ],
                default => null,
            };

            $listing->save();
            $this->refresh();
        });
    }
}
