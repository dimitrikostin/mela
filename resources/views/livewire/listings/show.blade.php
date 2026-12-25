<div>
    @php
        $cat = $listing->category;
        $images = $listing->images->filter->isReady()->values();
    @endphp
    <nav class="crumbs">
        <a href="{{ route('home') }}">Главная</a> ›
        @if ($cat->parent)
            <a href="{{ route('listings.index', ['category' => $cat->parent->slug]) }}">{{ $cat->parent->name }}</a> ›
        @endif
        <a href="{{ route('listings.index', ['category' => $cat->slug]) }}">{{ $cat->name }}</a>
    </nav>

    <div class="ad">
        <div class="stack">
            {{-- Галерея: WebP по srcset, первое фото — fetchpriority=high, остальные грузятся только при показе --}}
            @if ($images->isNotEmpty())
                <div x-data="{ i: 0, n: {{ $images->count() }} }" class="gallery"
                     @keydown.arrow-left.window="i = (i - 1 + n) % n" @keydown.arrow-right.window="i = (i + 1) % n">
                    <div class="gallery__main" style="background: {{ $images[0]->color ?? 'var(--surface-2)' }}">
                        @foreach ($images as $k => $img)
                            <img src="{{ $img->url('lg') }}" srcset="{{ $img->srcset() }}"
                                 sizes="(max-width: 900px) 100vw, 820px" width="{{ $img->width }}" height="{{ $img->height }}"
                                 alt="{{ $listing->title }}{{ $k ? ' — фото '.($k + 1) : '' }}" decoding="async"
                                 @if ($k === 0) fetchpriority="high" @else loading="lazy" x-cloak @endif
                                 x-show="i === {{ $k }}">
                        @endforeach
                        @if ($images->count() > 1)
                            <button type="button" class="gallery__nav gallery__nav--prev" @click="i = (i - 1 + n) % n" aria-label="Назад">‹</button>
                            <button type="button" class="gallery__nav gallery__nav--next" @click="i = (i + 1) % n" aria-label="Вперёд">›</button>
                            <span class="gallery__count" x-text="(i + 1) + ' / ' + n"></span>
                        @endif
                    </div>
                    @if ($images->count() > 1)
                        <div class="gallery__thumbs">
                            @foreach ($images as $k => $img)
                                <button type="button" @click="i = {{ $k }}" :class="{ 'is-active': i === {{ $k }} }" style="background: {{ $img->color }}">
                                    <img src="{{ $img->url('sm') }}" alt="" loading="lazy" decoding="async" width="82" height="62">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="gallery__main gallery__main--empty">{{ \App\Models\Category::rootIcon($cat) }}</div>
            @endif

            <div class="panel">
                <h1 class="ad__title">{{ $listing->title }}</h1>
                <div class="ad__price">{{ $listing->priceLabel() }}</div>
                <p class="muted small">
                    📍 {{ $listing->city->name }} · {{ $listing->bumped_at->diffForHumans() }} · 👁 {{ $listing->views }}
                </p>
                <div class="row">
                    @if ($listing->isVip()) <span class="badge badge--vip">VIP</span> @endif
                    @if ($listing->isTop()) <span class="badge badge--top">ТОП</span> @endif
                    @if ($listing->delivery) <span class="chip">🚚 Возможна доставка</span> @endif
                    @if ($listing->condition) <span class="chip">{{ $listing->condition === 'new' ? 'Новое' : 'Б/у' }}</span> @endif
                    @if ($listing->status !== 'active') <span class="badge badge--muted">В архиве</span> @endif
                </div>
            </div>

            <div class="panel">
                <h3>Описание</h3>
                <div class="ad__desc">{{ $listing->description }}</div>
            </div>

            <div class="panel">
                <dl class="specs">
                    <dt>Категория</dt><dd>{{ $cat->name }}</dd>
                    <dt>Город</dt><dd>{{ $listing->city->name }}</dd>
                    <dt>Опубликовано</dt><dd>{{ $listing->created_at->translatedFormat('j F Y') }}</dd>
                    <dt>Номер</dt><dd>#{{ $listing->id }}</dd>
                </dl>
            </div>
        </div>

        <aside class="ad-side stack">
            <div class="panel">
                <a href="{{ route('users.show', $listing->user) }}" class="seller">
                    <span class="avatar">{{ mb_substr($listing->user->name, 0, 1) }}</span>
                    <span>
                        <b>{{ $listing->user->name }}</b>
                        <span class="muted small" style="display: block">
                            На сайте с {{ $listing->user->created_at->translatedFormat('F Y') }} · {{ $sellerCount }} объявл.
                        </span>
                    </span>
                </a>

                <div class="stack">
                    @if (auth()->id() !== $listing->user_id)
                        <button type="button" class="btn btn-primary btn-lg btn-block" wire:click="contact">💬 Написать продавцу</button>
                    @endif

                    @if ($phoneShown)
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $listing->phone) }}" class="btn btn-ghost btn-lg btn-block">📞 {{ $listing->phone }}</a>
                    @else
                        <button type="button" class="btn btn-ghost btn-lg btn-block" wire:click="showPhone">📞 Показать телефон</button>
                    @endif

                    <button type="button" class="btn btn-ghost btn-lg btn-block" x-data
                            @click="$store.favs.toggle({{ $listing->id }})">
                        <span x-text="$store.favs.has({{ $listing->id }}) ? '❤️ В избранном' : '🤍 В избранное'">🤍 В избранное</span>
                    </button>
                </div>
            </div>

            @if (auth()->id() === $listing->user_id)
                <div class="panel stack">
                    <b>Это ваше объявление</b>
                    <a href="{{ route('listings.promote', $listing) }}" class="btn btn-accent btn-block">🚀 Продвинуть</a>
                    <a href="{{ route('listings.edit', $listing) }}" class="btn btn-ghost btn-block">✏️ Редактировать</a>
                </div>
            @endif

            <p class="muted small">🛡 Не переводите предоплату незнакомым продавцам. Встречайтесь в людных местах.</p>
        </aside>
    </div>

    {{-- Мобильная панель действий над нижними вкладками (как в приложениях Kufar / leboncoin) --}}
    @if (auth()->id() !== $listing->user_id)
        <div class="ad-cta">
            <div class="ad-cta__price">{{ $listing->priceLabel() }}</div>
            @if ($phoneShown)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $listing->phone) }}" class="btn btn-ghost" aria-label="Позвонить">📞</a>
            @else
                <button type="button" class="btn btn-ghost" wire:click="showPhone" aria-label="Показать телефон">📞</button>
            @endif
            <button type="button" class="btn btn-primary" wire:click="contact">💬 Написать</button>
        </div>
    @endif

    @if ($similar->isNotEmpty())
        <section class="section">
            <div class="section__head"><h2>Похожие объявления</h2></div>
            <div class="grid">
                @foreach ($similar as $item)
                    <x-listing-card :listing="$item" />
                @endforeach
            </div>
        </section>
    @endif
</div>
