@php($pageName = $paginator->getPageName())
@if ($paginator->hasPages())
    <nav class="pagination" x-data>
        @if ($paginator->onFirstPage())
            <span class="page page--wide disabled">‹ Назад</span>
        @else
            <button type="button" class="page page--wide" wire:click="previousPage('{{ $pageName }}')" x-on:click="window.scrollTo({ top: 0 })">‹ Назад</button>
        @endif

        <span class="page is-active">{{ $paginator->currentPage() }}</span>

        @if ($paginator->hasMorePages())
            <button type="button" class="page page--wide" wire:click="nextPage('{{ $pageName }}')" x-on:click="window.scrollTo({ top: 0 })">Дальше ›</button>
        @else
            <span class="page page--wide disabled">Дальше ›</span>
        @endif
    </nav>
@endif
