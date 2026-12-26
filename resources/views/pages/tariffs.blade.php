<x-layouts.app title="Тарифы">
    @php \App\Support\Seo::set(['description' => config('seo.static.tariffs')]); @endphp
    <div class="card" style="max-width:860px">
        <h1>Тарифы</h1>
        <p class="muted">Без подписок, автосписаний и комиссий со сделки. Каждое объявление публикуется на {{ $days }} {{ trans_choice('день|дня|дней', $days) }}.</p>

        <div class="tariff-grid">
            <div class="tariff">
                <b>Бесплатно</b>
                <div class="price">0 ₽</div>
                <div class="muted">{{ $free }} {{ trans_choice('объявление|объявления|объявлений', $free) }} в календарный месяц</div>
            </div>
            <div class="tariff tariff-pack">
                <b>Сверх бесплатных</b>
                <div class="price">{{ number_format($price, 0, ',', ' ') }} ₽</div>
                <div class="muted">за одно объявление на {{ $days }} {{ trans_choice('день|дня|дней', $days) }}</div>
            </div>
        </div>

        <h2 class="legal-h">Как это работает</h2>
        <p>Первые {{ $free }} {{ trans_choice('объявление|объявления|объявлений', $free) }} в каждом месяце публикуются бесплатно. Следующие — после оплаты {{ $price }} ₽ за каждое. Бесплатный лимит обновляется 1-го числа. Снятое объявление можно опубликовать снова: повторная публикация считается новым размещением.</p>
        <h2 class="legal-h">Как проходит оплата</h2>
        <p>Оплата в личном кабинете банковской картой, через СБП и другими способами через платёжный сервис Robokassa. Данные карты вводятся только на его странице. Чек самозанятого приходит на почту.</p>
    </div>
</x-layouts.app>
