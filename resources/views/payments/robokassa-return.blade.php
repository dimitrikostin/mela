<x-layouts.app title="Оплата">
    <div class="card form-narrow">
        @if($state === 'paid')
            <h1>Оплата получена</h1>
            <p>Спасибо! Платёж подтверждён, услуга уже подключена. Чек Robokassa отправлен на вашу почту.</p>
        @elseif($state === 'checking')
            <h1>Проверяем оплату</h1>
            <p>Robokassa ещё не подтвердила платёж. Обычно это занимает до минуты. Обновите страницу позже или откройте раздел оплат: статус там обновится сам.</p>
            <script>setTimeout(function () { location.reload(); }, 8000);</script>
        @elseif($state === 'failed')
            <h1>Оплата не прошла</h1>
            <p>Деньги не списаны. Платёж сохранён, его можно оплатить ещё раз.</p>
            @if($payment)
                <p><a class="btn btn-primary" href="{{ route('pay.robokassa', ['kind' => $kind, 'id' => $payment->id]) }}">Оплатить снова</a></p>
            @endif
        @else
            <h1>Платёж не найден</h1>
            <p>Проверьте статус в разделе оплат личного кабинета.</p>
        @endif

        @if($payment)
            <p class="muted">{{ \App\Support\Money::format($payment->amount_kopecks) }}</p>
        @endif
        <p><a href="{{ auth()->check() ? $billingUrl : route('login') }}">{{ auth()->check() ? 'Перейти к оплатам' : 'Войти в кабинет' }}</a></p>
    </div>
</x-layouts.app>
