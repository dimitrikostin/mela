{{-- Страницы для обычных (не Livewire) списков: ссылки вместо кнопок. Оформление как у pagination.pager --}}
@if ($paginator->hasPages())
    @php
        $cur = $paginator->currentPage();
        $last = method_exists($paginator, 'lastPage') ? $paginator->lastPage() : $cur + ($paginator->hasMorePages() ? 1 : 0);
        $pages = collect([1, $last])->merge(range(max(1, $cur - 2), min($last, $cur + 2)))->unique()->sort()->values();
    @endphp
    <nav class="pager" aria-label="Страницы">
        @if ($paginator->onFirstPage())
            <span class="btn btn-ghost btn-sm disabled" aria-hidden="true">←</span>
        @else
            <a class="btn btn-ghost btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Предыдущая страница">←</a>
        @endif
        @php $prev = 0; @endphp
        @foreach ($pages as $n)
            @if ($n - $prev > 1)<span class="muted">…</span>@endif
            @if ($n === $cur)
                <span class="btn btn-primary btn-sm" aria-current="page">{{ $n }}</span>
            @else
                <a class="btn btn-ghost btn-sm" href="{{ $paginator->url($n) }}">{{ $n }}</a>
            @endif
            @php $prev = $n; @endphp
        @endforeach
        @if ($paginator->hasMorePages())
            <a class="btn btn-ghost btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Следующая страница">→</a>
        @else
            <span class="btn btn-ghost btn-sm disabled" aria-hidden="true">→</span>
        @endif
    </nav>
@endif
