{{-- Карточка объявления. $l — App\Models\Listing с photos, city, company, category; $list — строка списка --}}
@php
    $__cover = $l->photos->first();
    $__url = $l->url();
    $__fav = \App\Models\Favorite::has('listing', (string) $l->id);
@endphp
<article class="pcard {{ ! empty($list) ? 'pcard-row' : '' }}">
    <a class="pcard-img" href="{{ $__url }}" tabindex="-1" aria-hidden="true" @if($__cover) style="background-image:url('{{ $__cover->thumbUrl() }}')" @endif>
        @if($l->delivery)<span class="ptag ptag-av">Есть доставка</span>
        @elseif($l->oldPriceText())<span class="ptag ptag-av ptag-down">Цена снижена</span>@endif
    </a>
    <div class="pcard-tags">
        <span class="ptag ptag-num">№{{ $l->number }}</span>
        @if($l->isNew())<span class="ptag ptag-new">Новое</span>@endif
        @if($l->isBusiness())<span class="ptag ptag-agency">Магазин</span>@endif
    </div>
    <div class="pcard-fav">
        <button type="button" class="fs-btn {{ $__fav ? 'on' : '' }}" data-fav-type="listing" data-fav-id="{{ $l->id }}" aria-pressed="{{ $__fav ? 'true' : 'false' }}" aria-label="В избранное" title="В избранное">
            <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-9.3-9.2C1.4 7.9 3.4 5 6.4 5c1.9 0 3.5 1 4.3 2.5h.6C12.1 6 13.7 5 15.6 5c3 0 5 2.9 3.7 6.3-1.8 4.6-9.3 9.2-9.3 9.2z" transform="translate(1 0)" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        </button>
    </div>
    <div class="pcard-body">
        <a class="pcard-title" href="{{ $__url }}">{{ $l->title }}</a>
        <div class="pcard-addr">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/></svg>
            {{ $l->city?->name ?: 'Город не указан' }}
        </div>
        @if(! empty($list) && $l->description)
            <p class="pcard-desc">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $l->description), 320) }}</p>
        @endif
        @if($__specs = $l->cardSpecs())
            <dl class="pcard-specs">
                @foreach($__specs as [$__v, $__lb])
                    <div><dd>{{ $__v }}</dd><dt>{{ $__lb }}</dt></div>
                @endforeach
            </dl>
        @endif
        <div class="{{ ! empty($list) ? 'pcard-foot' : '' }}" @if(empty($list)) style="display:contents" @endif>
            <div class="pcard-price">
                <b>{{ $l->priceText() }}</b>
                @if($__old = $l->oldPriceText())<s>{{ $__old }}</s>@endif
            </div>
            @if(! empty($list))<a class="btn btn-primary pcard-more" href="{{ $__url }}">Подробнее</a>@endif
        </div>
    </div>
</article>
