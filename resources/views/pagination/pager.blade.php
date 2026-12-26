@if ($paginator->hasPages())
    @php
        $cur = $paginator->currentPage();
        $last = $paginator->lastPage();
        $name = $paginator->getPageName();
        // Окно номеров: первая, последняя и по две страницы вокруг текущей
        $pages = collect([1, $last])->merge(range(max(1, $cur - 2), min($last, $cur + 2)))->unique()->sort()->values();
        $toTop = "document.getElementById('results')?.scrollIntoView({behavior:'smooth',block:'start'})";
    @endphp
    <nav class="pager" aria-label="Страницы">
        @if ($paginator->onFirstPage())
            <span class="btn btn-ghost btn-sm disabled">←</span>
        @else
            <button type="button" class="btn btn-ghost btn-sm" wire:click="previousPage('{{ $name }}')" onclick="{{ $toTop }}" aria-label="Предыдущая страница">←</button>
        @endif

        @php $prev = 0; @endphp
        @foreach ($pages as $n)
            @if ($n - $prev > 1)<span class="muted">…</span>@endif
            @if ($n === $cur)
                <span class="btn btn-primary btn-sm" aria-current="page">{{ $n }}</span>
            @else
                <button type="button" class="btn btn-ghost btn-sm" wire:click="gotoPage({{ $n }}, '{{ $name }}')" onclick="{{ $toTop }}">{{ $n }}</button>
            @endif
            @php $prev = $n; @endphp
        @endforeach

        @if ($paginator->hasMorePages())
            <button type="button" class="btn btn-ghost btn-sm" wire:click="nextPage('{{ $name }}')" onclick="{{ $toTop }}" aria-label="Следующая страница">→</button>
        @else
            <span class="btn btn-ghost btn-sm disabled">→</span>
        @endif
    </nav>
@endif
