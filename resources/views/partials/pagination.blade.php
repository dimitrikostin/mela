@php($pageName = $paginator->getPageName())
@if ($paginator->hasPages())
    <nav class="pagination" x-data>
        @if ($paginator->onFirstPage())
            <span class="page disabled">‹</span>
        @else
            <button type="button" class="page" wire:click="previousPage('{{ $pageName }}')" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })">‹</button>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="page disabled">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="page is-active" wire:key="page-{{ $page }}">{{ $page }}</span>
                    @else
                        <button type="button" class="page" wire:key="page-{{ $page }}" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })">{{ $page }}</button>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <button type="button" class="page" wire:click="nextPage('{{ $pageName }}')" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })">›</button>
        @else
            <span class="page disabled">›</span>
        @endif
    </nav>
@endif
