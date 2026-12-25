<div class="city-picker">
    <button type="button" class="city-btn" wire:click="openPicker" title="Где искать">
        <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
        <span>{{ $city?->name ?? 'Город' }}</span>
    </button>

    {{-- Всплывающий вопрос в шапке: «Ваш город — …?» --}}
    @if ($city && ! $confirmed && ! $open)
        <div class="city-confirm" role="dialog" aria-live="polite">
            @unless ($detected)
                <p class="muted small">Не удалось определить ваш город автоматически.</p>
            @endunless
            <p class="city-confirm__q">Ваш город — <b>{{ $city->name }}</b>?</p>
            <div class="row">
                <button type="button" class="btn btn-primary btn-sm" wire:click="confirm">Да, верно</button>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="openPicker">Выбрать другой</button>
            </div>
        </div>
    @endif

    {{-- Модалка выбора города --}}
    @if ($open)
        <div class="modal-backdrop" wire:click.self="$set('open', false)" x-data @keydown.escape.window="$wire.set('open', false)">
            <div class="modal" role="dialog" aria-modal="true">
                <div class="modal__head">
                    <h3>Выберите город</h3>
                    <button type="button" class="modal__close" wire:click="$set('open', false)" aria-label="Закрыть">×</button>
                </div>

                <input type="search" class="input" placeholder="Начните вводить название города…"
                       wire:model.live.debounce.300ms="search" x-init="$nextTick(() => $el.focus())" autocomplete="off">

                @if (mb_strlen(trim($search)) >= 2)
                    <div class="city-results">
                        @foreach ($local as $c)
                            <button type="button" wire:key="lc-{{ $c->id }}" wire:click="choose({{ $c->id }})">
                                {{ $c->name }} @if ($c->region)<small>{{ $c->region }}</small>@endif
                            </button>
                        @endforeach

                        @foreach ($suggestions as $i => $s)
                            <button type="button" wire:key="sg-{{ $i }}-{{ $s['fias_id'] }}" wire:click="chooseSuggestion({{ $i }})">
                                {{ $s['name'] }} <small>{{ $s['region'] }}</small>
                            </button>
                        @endforeach

                        @if ($local->isEmpty() && empty($suggestions))
                            <p class="muted" style="padding: 10px">Ничего не нашлось 🤷</p>
                        @endif
                    </div>
                @else
                    <p class="muted small" style="margin-top: 14px">Популярные города</p>
                    <div class="city-list">
                        @foreach ($popular as $c)
                            <button type="button" wire:key="pc-{{ $c->id }}" wire:click="choose({{ $c->id }})"
                                    class="{{ $city?->id === $c->id ? 'is-current' : '' }}">{{ $c->name }}</button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
