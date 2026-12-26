<x-layouts.app title="Оплата">
    <div class="card form-narrow">
        <h1>Тестовая оплата</h1>
        <div class="alert alert-warn small">Это заглушка вместо платёжного провайдера (PAYMENTS_DRIVER=fake). Реальных списаний нет.</div>
        <p>{{ \App\Models\Payment::PURPOSES[$payment->purpose] ?? $payment->purpose }}</p>
        <p style="font-size:1.6rem"><b>{{ \App\Support\Money::format($payment->amount_kopecks) }}</b></p>
        @php
            $__plan = $payment->plan_id ? \App\Models\Plan::find($payment->plan_id) : null;
        @endphp
        @if($payment->purpose === 'subscription' && $__plan && $__plan->billing_period === 'year')
            <p class="muted small">Оплата за год делится на 12 равных частей по месяцам. Если вы откажетесь от подписки и попросите вернуть деньги, будет возвращена стоимость только неиспользованных месяцев, прошедшие месяцы не возвращаются.</p>
        @elseif($payment->purpose === 'subscription')
            <p class="muted small">Подписка оплачивается за месяц вперёд. При возврате учитывается неиспользованная часть периода.</p>
        @elseif($payment->purpose === 'boost')
            <p class="muted small">Каждые сутки приоритета стоят одинаково. Если вы остановите приоритет, начатые сутки доработают, а неиспользованные оплаченные дни вернутся в ваш пакет и будут доступны для других вакансий. Деньги за начатые сутки не возвращаются.</p>
        @endif
        <div class="actions">
            <form method="POST" action="{{ route('cabinet.payments.confirm', $payment) }}">@csrf
                <button class="btn btn-primary" type="submit">Оплатить</button>
            </form>
            <form method="POST" action="{{ route('cabinet.payments.cancel', $payment) }}">@csrf
                <button class="btn btn-ghost" type="submit">Отмена</button>
            </form>
        </div>
    </div>
</x-layouts.app>
