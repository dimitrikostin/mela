@props(['listing', 'keyPrefix' => '', 'eager' => false, 'row' => false])
@php
    $img = $listing->cover;
    $vip = $listing->isVip();
@endphp

<article class="card {{ $vip ? 'card--vip' : '' }} {{ $row ? 'card--row' : '' }}" wire:key="{{ $keyPrefix }}card-{{ $listing->id }}">
    <a href="{{ $listing->url() }}" class="card__media" @if ($img?->color) style="background:{{ $img->color }}" @endif>
        @if ($img)
            {{-- WebP нужного размера по srcset; цветная заглушка = средний цвет фото, пока грузится --}}
            <img src="{{ $img->url('sm') }}" srcset="{{ $img->srcset() }}"
                 sizes="{{ $row ? '200px' : '(max-width: 720px) 50vw, (max-width: 1100px) 33vw, 280px' }}"
                 width="{{ $img->width }}" height="{{ $img->height }}" alt="{{ $listing->title }}"
                 @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
        @else
            <span class="card__placeholder">{{ \App\Models\Category::rootIcon($listing->cachedCategory()) }}</span>
        @endif

        <span class="card__badges">
            @if ($vip) <span class="badge badge--vip">VIP</span>
            @elseif ($listing->isTop()) <span class="badge badge--top">ТОП</span>
            @endif
        </span>
    </a>

    <button type="button" class="fav" x-data :class="$store.favs.has({{ $listing->id }}) && 'is-on'"
            @click.prevent="$store.favs.toggle({{ $listing->id }})" aria-label="В избранное">
        <svg viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-9.5-9.3C1.2 8.4 3.3 5 6.7 5c2 0 3.6 1.1 4.3 2.6h2C13.7 6.1 15.3 5 17.3 5c3.4 0 5.5 3.4 4.2 6.7C19.5 16.4 12 21 12 21z"/></svg>
    </button>

    <a href="{{ $listing->url() }}" class="card__body">
        <span class="card__price">{{ $listing->priceLabel() }}</span>
        <span class="card__title">{{ $listing->title }}</span>
        <span class="card__meta">
            @if ($listing->delivery) <span class="chip">🚚 Доставка</span> @endif
            {{ $listing->city?->name }} · {{ $listing->bumped_at?->diffForHumans(short: true) }}
        </span>
    </a>
</article>
