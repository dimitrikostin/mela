<x-layouts.app :title="$l->title">
    @php
        $__photos = $l->photos;
        $__urls = $__photos->map->url()->values()->all();
        $__thumbs = $__photos->map->thumbUrl()->values()->all();
        $__shown = $__photos->take(5);
        $__fav = \App\Models\Favorite::has('listing', (string) $l->id);
        $__cat = $l->category;
        $__root = $__cat?->parent ?? $__cat;
    @endphp

    @if($own && $l->status !== 'published')
        <div class="alert alert-warn">Объявление не опубликовано ({{ \App\Models\Listing::STATUSES[$l->status] ?? $l->status }}). Эту страницу видите только вы.</div>
    @endif

    <div class="kv-crumbs">
        <a href="{{ route('home') }}">Главная</a> / <a href="{{ route('catalog') }}">Объявления</a>
        @if($__root) / <a href="{{ route('catalog', $__root->slug) }}">{{ $__root->name }}</a>@endif
        @if($__cat && $__cat->parent) / <a href="{{ route('catalog', [$__root->slug, $__cat->slug]) }}">{{ $__cat->name }}</a>@endif
    </div>

    <div class="pp-head">
        <div>
            <h1>{{ $l->title }}</h1>
            <div class="addr">{{ $l->city?->name }}</div>
        </div>
        <div class="muted small">№{{ $l->number }}</div>
    </div>

    @if($__photos->isEmpty())
        <div class="pp-noimg">Фото нет</div>
    @else
        <div class="pp-gallery n{{ $__shown->count() }}" data-urls='@json($__urls)' data-thumbs='@json($__thumbs)'>
            @foreach($__shown as $__i => $__ph)
                <button type="button" style="background-image:url('{{ $__i === 0 ? $__ph->url() : $__ph->thumbUrl() }}')" data-i="{{ $__i }}" aria-label="Открыть фото {{ $__i + 1 }} из {{ $__photos->count() }}">
                    @if($__i === 4 && $__photos->count() > 5)<span class="more">Ещё {{ $__photos->count() - 5 }} фото</span>@endif
                </button>
            @endforeach
        </div>
    @endif

    <div class="pp-cols">
        <div>
            <div class="pp-keys">
                @if($__cat)<div class="pp-key"><span>Категория</span><b>{{ $__cat->name }}</b></div>@endif
                @if($l->conditionLabel())<div class="pp-key"><span>Состояние</span><b>{{ $l->conditionLabel() }}</b></div>@endif
                <div class="pp-key"><span>Доставка</span><b>{{ $l->delivery ? 'Возможна' : 'Нет' }}</b></div>
                @if($l->city)<div class="pp-key"><span>Город</span><b>{{ $l->city->name }}</b></div>@endif
            </div>

            @if($l->description)
                <section class="pp-block">
                    <h2>Описание</h2>
                    <div class="pp-desc">{{ $l->description }}</div>
                </section>
            @endif
        </div>

        <aside class="pp-side">
            <div class="pp-pricebox">
                <div class="price">{{ $l->priceText() }}</div>
                @if($__old = $l->oldPriceText())<s>{{ $__old }}</s>@endif

                {{-- Чат с продавцом по объявлению подключается вместе с кабинетом --}}
                @auth
                    <button type="button" class="btn btn-primary" disabled title="Чат по объявлениям появится в ближайшем обновлении">Написать продавцу</button>
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}">Войти и написать продавцу</a>
                @endauth
                <p class="muted small" style="margin:10px 0 0">Телефон не публикуется: договаривайтесь в чате на сайте. Не переводите предоплату незнакомым продавцам.</p>

                <div class="pp-owner">
                    @if($l->company)
                        <span class="pp-ava" style="background:hsl({{ $l->company->hue() }} 45% 45%)">@if($l->company->logoUrl())<img src="{{ $l->company->logoUrl() }}" alt="">@else{{ $l->company->initial() }}@endif</span>
                        <div><b>{{ $l->company->name }}</b><div class="muted small">Магазин</div></div>
                    @else
                        <span class="pp-ava">{{ mb_strtoupper(mb_substr($l->user?->name ?: 'П', 0, 1)) }}</span>
                        <div><b>{{ $l->user?->name ?: 'Продавец' }}</b><div class="muted small">Частное лицо</div></div>
                    @endif
                </div>

                <div class="pp-actions">
                    <button type="button" class="btn btn-ghost btn-sm fs-fav {{ $__fav ? 'on' : '' }}" data-fav-type="listing" data-fav-id="{{ $l->id }}" aria-pressed="{{ $__fav ? 'true' : 'false' }}">В избранное</button>
                    <button type="button" class="btn btn-ghost btn-sm" data-share-url="{{ $l->url() }}" data-share-title="{{ $l->title }}">Поделиться</button>
                </div>
            </div>
            <div class="pp-meta">
                <span>Размещено {{ $l->published_at?->translatedFormat('j F Y') }}</span>
                <span>{{ $l->views }} {{ trans_choice('просмотр|просмотра|просмотров', $l->views) }}</span>
            </div>
        </aside>
    </div>

    @if($similar->isNotEmpty())
        <section class="kv-sec">
            <div class="kv-sec-head"><h2>Похожие объявления</h2>@if($__cat)<a href="{{ $__cat->url() }}">Смотреть все</a>@endif</div>
            <div class="kv-grid">
                @foreach($similar as $s)
                    @include('partials.listing-card', ['l' => $s])
                @endforeach
            </div>
        </section>
    @endif

    @include('partials.photo-viewer')
    <script>
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.pp-gallery button');
        if (!b || !window.slonjViewer) return;
        var g = b.closest('.pp-gallery');
        window.slonjViewer(JSON.parse(g.dataset.urls), JSON.parse(g.dataset.thumbs), +b.dataset.i, @json($l->title));
    });
    </script>
</x-layouts.app>
