<div class="catalog" x-data="{ filters: false }">
    <div wire:loading.delay class="loading-bar"></div>

    {{-- Горизонтальные «чипсы» категорий, как на Kufar --}}
    <div class="chips-row">
        <button type="button" wire:click="setCategory('')" class="chip-btn {{ ! $current ? 'is-active' : '' }}">Все</button>
        @foreach ($tree as $cat)
            <button type="button" wire:key="chip-{{ $cat->id }}" wire:click="setCategory('{{ $cat->slug }}')"
                    class="chip-btn {{ $root?->id === $cat->id ? 'is-active' : '' }}">{{ $cat->icon }} {{ $cat->name }}</button>
        @endforeach
    </div>
    @if ($root && $root->children->isNotEmpty())
        <div class="chips-row chips-row--sub">
            @foreach ($root->children as $child)
                <button type="button" wire:key="sub-{{ $child->id }}" wire:click="setCategory('{{ $current?->id === $child->id ? $root->slug : $child->slug }}')"
                        class="chip-btn chip-btn--sm {{ $current?->id === $child->id ? 'is-active' : '' }}">{{ $child->name }}</button>
            @endforeach
        </div>
    @endif

    <div class="catalog__body">
        <aside class="filters" :class="filters && 'is-open'">
            <div class="filters__head">
                <b>Фильтры</b>
                <button type="button" class="link-btn" @click="filters = false">Готово</button>
            </div>

            <div class="field">
                <span class="label">Где искать</span>
                <select class="select" wire:model.live="where">
                    <option value="">{{ $myCity ? 'Мой город — '.$myCity->name : 'Мой город' }}</option>
                    <option value="all">Вся Россия</option>
                    @if ($where !== '' && $where !== 'all' && $city)
                        <option value="{{ $where }}">{{ $city->name }}</option>
                    @endif
                </select>
            </div>

            <div class="field">
                <span class="label">Цена, ₽</span>
                <div class="price-range">
                    <input type="number" min="0" inputmode="numeric" class="input" placeholder="от" wire:model.live.debounce.600ms="min">
                    <input type="number" min="0" inputmode="numeric" class="input" placeholder="до" wire:model.live.debounce.600ms="max">
                </div>
            </div>

            <div class="field">
                <span class="label">Состояние</span>
                <div class="segmented">
                    <label><input type="radio" value="" wire:model.live="condition"> Любое</label>
                    <label><input type="radio" value="new" wire:model.live="condition"> Новое</label>
                    <label><input type="radio" value="used" wire:model.live="condition"> Б/у</label>
                </div>
            </div>

            <div class="stack">
                <label class="check"><input type="checkbox" wire:model.live="photo"> Только с фото</label>
                <label class="check"><input type="checkbox" wire:model.live="delivery"> 🚚 С доставкой</label>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="resetFilters">Сбросить</button>
            </div>
        </aside>

        <section class="results">
            <div class="toolbar">
                <h1 class="results__title">
                    {{ $current?->name ?? ($q ? '«'.$q.'»' : 'Все объявления') }}
                    <small>{{ $city ? 'в г. '.$city->name : 'по всей России' }}</small>
                </h1>
                <span class="spacer"></span>

                <button type="button" class="btn btn-ghost btn-sm only-mobile" @click="filters = true">⚙ Фильтры</button>

                <select class="select select--sm" wire:model.live="sort" aria-label="Сортировка">
                    <option value="new">Сначала новые</option>
                    <option value="cheap">Дешевле</option>
                    <option value="expensive">Дороже</option>
                    <option value="popular">Популярные</option>
                </select>

                <div class="view-toggle" role="group" aria-label="Вид">
                    <button type="button" wire:click="$set('display', 'grid')" class="{{ $display === 'grid' ? 'is-active' : '' }}" title="Плиткой">▦</button>
                    <button type="button" wire:click="$set('display', 'list')" class="{{ $display === 'list' ? 'is-active' : '' }}" title="Списком">☰</button>
                </div>

                @if ($saved)
                    <span class="btn btn-sm btn-ghost is-done">✓ Поиск сохранён</span>
                @else
                    <button type="button" class="btn btn-sm btn-primary" wire:click="saveSearch">🔔 Сохранить поиск</button>
                @endif
            </div>

            @if ($listings->isEmpty())
                <div class="empty">
                    <div class="empty__icon">🔎</div>
                    <p>Ничего не нашлось. Попробуйте изменить фильтры.</p>
                    @if ($where !== 'all')
                        <button type="button" class="btn btn-primary" wire:click="$set('where', 'all')">Искать по всей России</button>
                    @endif
                </div>
            @else
                <div class="{{ $display === 'list' ? 'list' : 'grid grid--3' }}">
                    @foreach ($listings as $listing)
                        <x-listing-card :listing="$listing" :row="$display === 'list'" :eager="$loop->index < 3" />
                    @endforeach
                </div>

                {{ $listings->links() }}
            @endif
        </section>
    </div>
</div>
