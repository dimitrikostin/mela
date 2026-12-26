<x-layouts.app title="Оплата">
    <div class="card form-narrow">
        <h1>Оплата</h1>
        @if($gp->is_test)
            <div class="alert alert-warn small">Тестовый режим Robokassa: деньги не списываются, используйте тестовые способы оплаты.</div>
        @endif

        @if($payment instanceof \App\Models\ExecutorPayment)
            <p>Размещение услуги{{ $payment->service ? ' «'.$payment->service->title.'»' : '' }}</p>
        @else
            <p>{{ \App\Models\Payment::PURPOSES[$payment->purpose] ?? $payment->purpose }}</p>
        @endif
        <p style="font-size:1.6rem"><b>{{ \App\Support\Money::format($payment->amount_kopecks) }}</b></p>
        <p class="muted small">Счёт {{ ($gp->meta ?? [])['invoice'] ?? '' }}. Оплата картой или через СБП на защищённой странице Robokassa. Чек придёт на {{ $params['Email'] ?? 'вашу почту' }}.</p>

        <div class="actions">
            <form id="rk-form" method="POST" action="{{ $formUrl }}" accept-charset="utf-8">
                @foreach($params as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <button class="btn btn-primary" type="submit" id="rk-pay">Оплатить</button>
            </form>
            <form method="POST" action="{{ route('pay.robokassa.cancel', ['kind' => $kind, 'id' => $payment->id]) }}">@csrf
                <button class="btn btn-ghost" type="submit">Отменить платёж</button>
            </form>
        </div>
        <p class="muted small" id="rk-wait" hidden>Ждём подтверждения оплаты от Robokassa… Страница обновится сама.</p>
        <p class="muted small"><a href="{{ $billingUrl }}">Вернуться к оплатам</a></p>
    </div>

    @if($iframe)
        <script src="{{ $scriptUrl }}"></script>
    @endif
    <script>
    (function () {
        var params = @json($params);
        var form = document.getElementById('rk-form');
        var statusUrl = @json(route('pay.robokassa.status', ['kind' => $kind, 'id' => $payment->id]));
        var doneUrl = @json($billingUrl);
        var polling = false;

        function poll() {
            if (polling) return;
            polling = true;
            document.getElementById('rk-wait').hidden = false;
            var tick = function () {
                fetch(statusUrl, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (j.status === 'paid') { location.href = doneUrl; return; }
                        setTimeout(tick, 5000);
                    })
                    .catch(function () { setTimeout(tick, 10000); });
            };
            setTimeout(tick, 4000);
        }

        @if($iframe)
        // Окно оплаты Robokassa поверх сайта. Скрипт не загрузился — обычный переход на страницу оплаты (форма)
        form.addEventListener('submit', function (e) {
            if (window.Robokassa && typeof window.Robokassa.StartPayment === 'function') {
                e.preventDefault();
                window.Robokassa.StartPayment(params);
                poll();
            }
        });
        @endif
    })();
    </script>
</x-layouts.app>
