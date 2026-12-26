{{-- Выбор цветовой темы. Две темы (светлая и тёмная) — переключатель «солнце / луна», иначе — кружки с цветами --}}
@php
    $__ths = \App\Support\Themes::enabled();
    $__light = collect($__ths)->firstWhere('mode', 'light');
    $__dark = collect($__ths)->firstWhere('mode', 'dark');
@endphp
@if(count($__ths) > 1 && \App\Support\SiteSettings::themePickerOn())
    @if(count($__ths) === 2 && $__light && $__dark)
        <button type="button" class="tswitch" id="theme-slider" role="switch" aria-checked="false"
                data-light="{{ $__light['slug'] }}" data-dark="{{ $__dark['slug'] }}" aria-label="Тёмная тема" title="Светлая или тёмная тема">
            <span class="tsw-knob" aria-hidden="true"></span>
            <svg class="tsw-ic tsw-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2" fill="currentColor"/><g stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6"/></g></svg>
            <svg class="tsw-ic tsw-moon" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20.5 14.6A8.6 8.6 0 0 1 9.4 3.5a.6.6 0 0 0-.8-.7A9.6 9.6 0 1 0 21.2 15.4a.6.6 0 0 0-.7-.8z"/></svg>
        </button>
    @else
        <div class="tdots" id="theme-slider" role="radiogroup" aria-label="Цветовая тема">
            @foreach($__ths as $__th)
                @php($__sw = \App\Support\Themes::swatch($__th))
                <button type="button" role="radio" data-theme-set="{{ $__th['slug'] }}" class="tdot" style="--sw1:{{ $__sw[0] }};--sw2:{{ $__sw[1] }}" aria-label="{{ $__th['name'] }}" title="{{ $__th['name'] }}"></button>
            @endforeach
        </div>
    @endif
@endif
