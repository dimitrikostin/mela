{{-- Переключатель темы: мгновенно меняет data-theme и сохраняет выбор в cookie на год --}}
<div class="theme-menu"
     x-data="{
        open: false,
        theme: document.documentElement.dataset.theme,
        set(t) {
            this.theme = t;
            document.documentElement.dataset.theme = t;
            document.cookie = 'theme=' + t + ';path=/;max-age=31536000;samesite=lax';
            this.open = false;
        }
     }"
     @click.outside="open = false"
     @keydown.escape.window="open = false">
    <button type="button" class="theme-menu__btn" @click="open = !open" title="Цветовая тема" aria-label="Цветовая тема">🎨</button>

    <div class="theme-menu__list" x-show="open" x-transition.origin.top.right x-cloak>
        @foreach ($themes as $key => $label)
            <button type="button" class="theme-option" :class="{ 'is-active': theme === '{{ $key }}' }" @click="set('{{ $key }}')">
                <span class="swatch swatch--{{ $key }}"></span>
                {{ $label }}
            </button>
        @endforeach
    </div>
</div>
