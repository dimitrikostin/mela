{{-- Фирменный шрифт TD Afisha. Файл шрифта кладётся в public/fonts/td-afisha/ (td-afisha.woff2, .woff, .otf или .ttf).
     Применяется только к заголовку и подзаголовку главной. Если файла нет, ничего не подключается и сайт остаётся на обычном шрифте. --}}
@php
    $__bf = null;
    foreach (['woff2' => 'woff2', 'woff' => 'woff', 'otf' => 'opentype', 'ttf' => 'truetype'] as $__ext => $__fmt) {
        if (is_file(public_path('fonts/td-afisha/td-afisha.'.$__ext))) { $__bf = [$__ext, $__fmt]; break; }
    }
@endphp
@if ($__bf)
<style>
@font-face{font-family:"TD Afisha";src:url('{{ asset('fonts/td-afisha/td-afisha.'.$__bf[0]) }}') format('{{ $__bf[1] }}');font-weight:100 900;font-style:normal;font-display:swap}
:root{--font-display:"TD Afisha"}
html body .hero :is(h1,.hero-lead){font-family:var(--font-display),var(--site-font)!important;font-weight:400;letter-spacing:.01em}
html .hero h1{line-height:1.05}
html body .hero .hero-lead{font-size:clamp(1.4rem,2.6vw,2.1rem)!important;letter-spacing:.03em;line-height:1.15}
</style>
@endif
