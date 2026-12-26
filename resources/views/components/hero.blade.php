{{-- Шапка страницы (.hero). Если в админке включено изображение шапки, оно показывается и здесь: на главной и в разделах вакансий, услуг и заявок. --}}
@php
    $__hu = \App\Support\Hero::url();
@endphp
<section {{ $attributes->class(['hero', 'hero-img hero-'.\App\Support\Hero::mode() => (bool) $__hu]) }} @if ($__hu) style="--hero-img:url('{{ $__hu }}');--hero-ov:{{ \App\Support\Hero::overlay() / 100 }}" @endif>
    @if ($__hu)
        <span class="hero-layer" aria-hidden="true"></span><span class="hero-layer2" aria-hidden="true"></span><span class="hero-veil" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</section>
