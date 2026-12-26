<x-layouts.app :title="$title">
    <livewire:board.catalog :section="$section" :sub="$sub" />
    @include('partials.welcome-popup')
</x-layouts.app>
