<div class="narrow" style="max-width: 900px">
    <h1>Продвижение объявления</h1>
    <p class="muted">«{{ $listing->title }}» · {{ $listing->priceLabel() }} · {{ $listing->city->name }}</p>

    @if ($listing->isVip() || $listing->isTop())
        <div class="alert">
            Сейчас действует:
            @if ($listing->isVip()) VIP до {{ $listing->vip_until->format('d.m.Y H:i') }}. @endif
            @if ($listing->isTop()) ТОП до {{ $listing->promoted_until->format('d.m.Y H:i') }}. @endif
            Новый пакет продлит срок.
        </div>
    @endif

    <form wire:submit="pay">
        <div class="packages">
            @foreach ($packages as $key => $p)
                <label class="package" wire:key="pkg-{{ $key }}">
                    <input type="radio" value="{{ $key }}" wire:model="package">
                    <span class="package__icon">{{ $p['icon'] }}</span>
                    <b>{{ $p['title'] }}</b>
                    <span class="muted small">{{ $p['description'] }}</span>
                    <span class="package__price">{{ number_format($p['price'], 0, ',', ' ') }} ₽</span>
                </label>
            @endforeach
        </div>

        <div class="row" style="margin-top: 22px">
            <button class="btn btn-primary btn-lg" wire:loading.attr="disabled">Оплатить через Robokassa</button>
            <a href="{{ $listing->url() }}" class="btn btn-ghost btn-lg">Назад</a>
            <span class="muted small">Карты, СБП, SberPay, ЮMoney и другие способы</span>
        </div>
    </form>
</div>
