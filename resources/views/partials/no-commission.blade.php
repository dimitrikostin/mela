{{-- Как мы зарабатываем: показываем при регистрации. $kind: company | person --}}
@php
    $kind = $kind ?? 'person';
@endphp
<div class="nocomm" role="note">
    <span class="nocomm-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.6 2.6 4.6-5"/></svg></span>
    <div>
        <b>Никаких комиссий со сделки. Мы берём плату только за размещение.</b>
        <p>Искать объявления и писать продавцам бесплатно. {{ (int) config('mela.free_per_month', 2) }} объявления в месяц — тоже бесплатно, дальше {{ (int) config('mela.price', 190) }} ₽ за объявление на {{ (int) config('mela.period_days', 30) }} дней, без подписки и автосписаний.</p>
        <p class="nocomm-sub">Мы только размещаем объявления: встреча, доставка и расчёты — напрямую между покупателем и продавцом. В сделках не участвуем.</p>
    </div>
</div>
