<x-layouts.app title="Переход к оплате">
    <div class="auth panel" style="text-align: center">
        <div style="font-size: 44px">💳</div>
        <h2>Переходим к оплате…</h2>
        <p class="muted">{{ $payment->description() }} — {{ number_format($payment->amount, 0, ',', ' ') }} ₽</p>

        <form id="robokassa" method="POST" action="{{ $action }}">
            @foreach ($fields as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button class="btn btn-primary btn-lg">Перейти к оплате</button>
        </form>

        @if (config('services.robokassa.test'))
            <p class="muted small" style="margin-top: 14px">Тестовый режим Robokassa — деньги не списываются.</p>
        @endif
    </div>

    <script>document.getElementById('robokassa').submit();</script>
</x-layouts.app>
