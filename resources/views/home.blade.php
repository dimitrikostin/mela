<x-layouts.app title="Доска объявлений">
    @php
        \App\Support\Seo::page('home');
        \App\Support\Seo::homeJsonLd();
    @endphp

    <h1 class="kv-h1">Объявления: вещи, техника, транспорт и услуги</h1>

    <div class="kv-home-top">
    <form class="kv-filters kv-filters-home" method="GET" action="{{ route('search') }}">
        <div class="kv-frow mc-frow-home">
            <label class="kv-in"><input type="text" name="q" maxlength="80" placeholder="Что ищете? Например, велосипед" aria-label="Что ищете"></label>
            <div class="kv-sel">
                <select name="section" aria-label="Раздел">
                    <option value="">Все разделы</option>
                    @foreach($tree as $__r)<option value="{{ $__r->slug }}">{{ $__r->name }}</option>@endforeach
                </select>
            </div>
            <div class="kv-sel">
                <select name="city" aria-label="Город">
                    <option value="">Все города</option>
                    @foreach($cities as $__c)<option value="{{ $__c->slug }}">{{ $__c->name }}</option>@endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary kv-go">Найти</button>
        </div>
        <div class="mc-cats">
            @foreach($tree as $__r)
                <a class="mc-cat" href="{{ route('catalog', $__r->slug) }}">
                    <span class="mc-ico" aria-hidden="true">@include('partials.cat-icon', ['icon' => $__r->icon])</span>
                    <span>{{ $__r->name }}</span>
                </a>
            @endforeach
        </div>
    </form>
    <a class="kv-place" href="{{ auth()->check() ? auth()->user()->homeUrl() : route('register.person') }}">
        <span class="kv-place-sum">0 ₽</span>
        <b>Подать объявление</b>
        <span>{{ (int) config('mela.free_per_month', 2) }} объявления в месяц — бесплатно, дальше {{ (int) config('mela.price', 190) }} ₽ за объявление на {{ (int) config('mela.period_days', 30) }} дней.</span>
        <span class="btn kv-place-btn">Подать</span>
    </a>
    </div>

    @if($fresh->isNotEmpty())
        <section class="kv-sec">
            <div class="kv-sec-head"><h2>Новые объявления</h2><a href="{{ route('catalog') }}">Все объявления</a></div>
            <div class="kv-grid">
                @foreach($fresh as $l)
                    @include('partials.listing-card', ['l' => $l])
                @endforeach
            </div>
        </section>
    @endif

    <section class="kv-sec kv-trust">
        <div><b>Телефон под контролем</b><span class="muted small">Номер не публикуется: общение с продавцом в чате на сайте</span></div>
        <div><b>Проверка объявлений</b><span class="muted small">Объявления проходят модерацию</span></div>
        <div><b>Без комиссий</b><span class="muted small">Сделка — напрямую между покупателем и продавцом</span></div>
        <div><b>Два объявления бесплатно</b><span class="muted small">Каждый месяц, без подписок и автосписаний</span></div>
    </section>

    @if($blogPosts->isNotEmpty())
        <section class="kv-sec home-blog" aria-labelledby="home-blog-h">
            <div class="kv-sec-head"><h2 id="home-blog-h">Новое в блоге</h2><a href="{{ route('blog.index') }}">Все статьи</a></div>
            <div class="bl-grid">
                @foreach($blogPosts as $bp)
                    <a class="bl-card" href="{{ route('blog.show', $bp->slug) }}">
                        <span class="bl-cover" @if($bp->coverUrl()) style="background-image:url('{{ $bp->coverUrl() }}')" @endif aria-hidden="true"></span>
                        <span class="bl-card-body">
                            @if($bp->category)<span class="bl-cat">{{ $bp->category->name }}</span>@endif
                            <b class="bl-title">{{ $bp->title }}</b>
                            <span class="bl-excerpt">{{ $bp->excerpt(120) }}</span>
                            <span class="bl-date">{{ $bp->published_at?->translatedFormat('j F Y') }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @include('partials.welcome-popup')
</x-layouts.app>
