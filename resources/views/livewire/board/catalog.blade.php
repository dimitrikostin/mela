<div>
    @php
        $__h = $child?->name ?? $root?->name ?? 'Все объявления';
        if ($cityModel) { $__h .= ' '.$cityModel->inName(); }
        $__n = $items->total();
        $__list = $view === 'list';
    @endphp

    <div class="kv-crumbs">
        <a href="{{ route('home') }}">Главная</a> /
        @if($root)
            <a href="{{ route('catalog') }}">Объявления</a> /
            @if($child)<a href="{{ route('catalog', $root->slug) }}">{{ $root->name }}</a> / <span>{{ $child->name }}</span>@else<span>{{ $root->name }}</span>@endif
        @else
            <span>Объявления</span>
        @endif
    </div>
    <h1 class="kv-h1">{{ $__h }}</h1>

    @if($root && $root->children->isNotEmpty())
        <div class="mc-chips" role="navigation" aria-label="Подкатегории">
            <button type="button" class="mc-chip {{ ! $child ? 'on' : '' }}" wire:click="goCategory('{{ $root->slug }}')">Все</button>
            @foreach($root->children as $__c)
                <button type="button" class="mc-chip {{ $child?->id === $__c->id ? 'on' : '' }}" wire:click="goCategory('{{ $root->slug }}', '{{ $__c->slug }}')">{{ $__c->name }}</button>
            @endforeach
        </div>
    @endif

    <form class="kv-filters" wire:submit.prevent="$refresh">
        <div class="kv-frow mc-frow-1">
            <div class="kv-sel {{ $root ? 'has' : '' }}">
                <select aria-label="Раздел" onchange="@this.goCategory(this.value)">
                    <option value="" @selected(! $root)>Все разделы</option>
                    @foreach($tree as $__r)<option value="{{ $__r->slug }}" @selected($root?->id === $__r->id)>{{ $__r->name }}</option>@endforeach
                </select>
            </div>
            <div class="kv-sel {{ $city !== '' ? 'has' : '' }}">
                <select wire:model.live="city" aria-label="Город">
                    <option value="">Все города</option>
                    @foreach($cities as $__c)<option value="{{ $__c->slug }}">{{ $__c->name }}</option>@endforeach
                </select>
                @if($city !== '')<button type="button" class="kv-x" wire:click="$set('city', '')" aria-label="Сбросить город">×</button>@endif
            </div>
            <div class="kv-seg kv-seg-soft" role="group" aria-label="Состояние">
                @foreach(['' => 'Любое'] + config('mela.conditions') as $__k => $__lb)
                    <button type="button" class="{{ $condition === $__k ? 'on' : '' }}" wire:click="$set('condition', '{{ $__k }}')" aria-pressed="{{ $condition === $__k ? 'true' : 'false' }}">{{ $__lb }}</button>
                @endforeach
            </div>
        </div>
        <div class="kv-frow mc-frow-2">
            <label class="kv-in"><input type="text" maxlength="80" placeholder="Что ищете? Название или №" aria-label="Поиск" wire:model.live.debounce.600ms="q"></label>
            <label class="kv-in"><input type="number" min="0" step="100" inputmode="numeric" placeholder="Цена от" aria-label="Цена от" wire:model.live.debounce.600ms="price_from"><span>₽</span></label>
            <label class="kv-in"><input type="number" min="0" step="100" inputmode="numeric" placeholder="Цена до" aria-label="Цена до" wire:model.live.debounce.600ms="price_to"><span>₽</span></label>
            <button type="submit" class="btn btn-primary kv-go">Подобрать</button>
        </div>
        <div class="kv-fbar">
            <span class="kv-checks" style="grid-column:auto">
                <label><input type="checkbox" wire:model.live="delivery"> С доставкой</label>
                <label><input type="checkbox" wire:model.live="photo"> Только с фото</label>
            </span>
            <button type="button" class="kv-linkbtn" wire:click="resetFilters">× Сбросить фильтры</button>
        </div>
    </form>

    <div class="kv-toolbar">
        <div class="kv-seg kv-seg-soft kv-views" role="group" aria-label="Вид">
            <button type="button" class="{{ ! $__list ? 'on' : '' }}" wire:click="$set('view', 'grid')" aria-pressed="{{ ! $__list ? 'true' : 'false' }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/></svg> Таблицей
            </button>
            <button type="button" class="{{ $__list ? 'on' : '' }}" wire:click="$set('view', 'list')" aria-pressed="{{ $__list ? 'true' : 'false' }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/></svg> Списком
            </button>
        </div>
        <span class="kv-count">{{ number_format($__n, 0, ',', ' ') }} {{ trans_choice('объявление|объявления|объявлений', $__n) }}</span>
        <span class="header-sp"></span>
        <label class="kv-sort">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M7 4v16M3.5 16.5L7 20l3.5-3.5M14 6h7M14 12h5M14 18h3"/></svg>
            <select wire:model.live="sort" aria-label="Сортировка">
                @foreach(config('mela.sorts') as $__k => $__lb)<option value="{{ $__k }}">{{ $__lb }}</option>@endforeach
            </select>
        </label>
    </div>

    <div id="results" wire:loading.class="kv-loading" style="scroll-margin-top:96px">
        @if($items->isEmpty())
            <div class="kv-empty">
                <p style="font-weight:700;color:var(--kv-ink);margin-bottom:6px">По этим условиям объявлений нет</p>
                <p>Попробуйте убрать часть фильтров или выбрать другой раздел.</p>
                <button type="button" class="btn btn-ghost" wire:click="resetFilters">Сбросить фильтры</button>
            </div>
        @else
            <div class="kv-grid {{ $__list ? 'kv-list' : '' }}">
                @foreach($items as $l)
                    @include('partials.listing-card', ['l' => $l, 'list' => $__list])
                @endforeach
            </div>
            <div style="margin-top:28px">{{ $items->links() }}</div>
        @endif
    </div>
</div>
