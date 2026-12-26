<x-layouts.app title="Оплата">
    <div class="card form-narrow">
        <h1>Тестовая оплата</h1>
        <div class="alert alert-warn small">Это заглушка вместо платёжного провайдера (PAYMENTS_DRIVER=fake). Реальных списаний нет.</div>
        <p>Публикация услуги «{{ $payment->service?->title ?? ($payment->meta['service_title'] ?? '') }}»: {{ $payment->months }} {{ trans_choice('месяц|месяца|месяцев', $payment->months) }}</p>
        <p style="font-size:1.6rem"><b>{{ \App\Support\Money::format($payment->amount_kopecks) }}</b></p>
        <p class="muted small">Оплата за выбранный срок вперёд, без автопродления.</p>
        <div class="actions">
            <form method="POST" action="{{ \App\Support\LegacyRoute::url('me.payments.confirm', $payment) }}">@csrf
                <button class="btn btn-primary" type="submit">Оплатить</button>
            </form>
            <form method="POST" action="{{ \App\Support\LegacyRoute::url('me.payments.cancel', $payment) }}">@csrf
                <button class="btn btn-ghost" type="submit">Отмена</button>
            </form>
        </div>
    </div>
</x-layouts.app>
