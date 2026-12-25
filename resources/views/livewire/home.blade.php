<div>
    <section class="hero">
        <h1>Покупайте и продавайте рядом с домом</h1>
        <p>
            Объявления{{ $city ? ' в городе '.$city->name : '' }}: от квартир и машин до велосипедов и котят.
            Пишите продавцам прямо на сайте.
        </p>
        <form action="{{ route('listings.index') }}" method="GET" class="hero__search" role="search">
            <input type="search" name="q" class="input" placeholder="Например, iPhone 13 или диван" enterkeyhint="search">
            <button class="btn btn-primary btn-lg">Найти</button>
        </form>
    </section>

    <section class="section">
        <div class="cat-grid">
            @foreach ($categories as $cat)
                <a href="{{ route('listings.index', ['category' => $cat->slug]) }}" class="cat-tile" wire:key="cat-{{ $cat->id }}">
                    <span class="cat-tile__icon">{{ $cat->icon }}</span>
                    <span>
                        <span class="cat-tile__name">{{ $cat->name }}</span><br>
                        <span class="cat-tile__count">{{ number_format($counts[$cat->id] ?? 0, 0, ',', ' ') }} объявл.</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($vip->isNotEmpty())
        <section class="section">
            <div class="section__head">
                <h2>👑 VIP-объявления</h2>
            </div>
            <div class="grid">
                @foreach ($vip as $listing)
                    <x-listing-card :listing="$listing" key-prefix="vip-" :eager="$loop->index < 2" />
                @endforeach
            </div>
        </section>
    @endif

    <section class="section">
        <div class="section__head">
            <h2>Свежие объявления{{ $city ? ' — '.$city->name : '' }}</h2>
            <a href="{{ route('listings.index') }}">Смотреть все →</a>
        </div>
        @if ($fresh->isEmpty())
            <div class="empty">
                <div class="empty__icon">🪴</div>
                Пока пусто. <a href="{{ route('listings.create') }}" class="btn btn-primary btn-sm">Подайте первое объявление</a>
            </div>
        @else
            <div class="grid">
                @foreach ($fresh as $listing)
                    <x-listing-card :listing="$listing" />
                @endforeach
            </div>
        @endif
    </section>
</div>
