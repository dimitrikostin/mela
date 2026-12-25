<!DOCTYPE html>
<html lang="ru" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ ['mint' => '#12a07d', 'cream' => '#7b2b5d', 'night' => '#0d1015'][$theme] }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @isset($description)<meta name="description" content="{{ $description }}">@endisset
    @if ($mediaOrigin)
        <link rel="preconnect" href="{{ $mediaOrigin }}" crossorigin>
    @endif
    {{-- Без внешних шрифтов и сборщиков: один CSS-файл, кэшируется по mtime --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @livewireStyles
</head>
<body>
    @include('partials.header')

    <main class="container main">
        @if (session('status'))
            <div class="alert">{{ session('status') }}</div>
        @endif

        {{ $slot }}
    </main>

    @include('partials.footer')
    @include('partials.tabbar')

    <script>
        // Избранное: одно Alpine-хранилище на всю страницу вместо компонента на каждую карточку
        document.addEventListener('alpine:init', () => {
            Alpine.store('favs', {
                ids: new Set(@json($favoriteIds)),
                auth: @json(auth()->check()),
                has(id) { return this.ids.has(id) },
                toggle(id) {
                    if (!this.auth) { location.href = @json(route('login')); return }
                    const was = this.ids.has(id), next = new Set(this.ids);
                    was ? next.delete(id) : next.add(id);
                    this.ids = next;
                    fetch(@json(url('/favorites')) + '/' + id, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                    }).then(r => r.ok ? r.json() : Promise.reject(r)).then(d => {
                        const s = new Set(this.ids); d.active ? s.add(id) : s.delete(id); this.ids = s;
                    }).catch(() => { const s = new Set(this.ids); was ? s.add(id) : s.delete(id); this.ids = s });
                },
            });
        });
    </script>
    @livewireScripts
</body>
</html>
