<header class="header">
    <div class="container header__row">
        <a href="{{ route('home') }}" class="logo" aria-label="{{ config('app.name') }}">
            <span class="logo__mark">М</span>
            <span class="logo__text">{{ config('app.name') }}</span>
        </a>

        {{-- Поиск «Что / Где», как на leboncoin. Выбор города — отдельный Livewire-компонент вне <form> --}}
        <div class="searchbar">
            <form id="hdr-search" action="{{ route('listings.index') }}" method="GET" class="searchbar__what" role="search">
                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" placeholder="Что ищете?" value="{{ request('q') }}" aria-label="Что ищете?" enterkeyhint="search">
            </form>
            <div class="searchbar__where"><livewire:city-picker /></div>
            <button form="hdr-search" class="btn btn-primary searchbar__go">Найти</button>
        </div>

        <nav class="header__nav">
            @auth
                <a href="{{ route('searches') }}" class="icon-link" title="Сохранённые поиски">
                    <svg class="ico" viewBox="0 0 24 24"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
                    <span>Поиски</span>
                </a>
                <a href="{{ route('favorites') }}" class="icon-link" title="Избранное">
                    <svg class="ico" viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-9.5-9.3C1.2 8.4 3.3 5 6.7 5c2 0 3.6 1.1 4.3 2.6h2C13.7 6.1 15.3 5 17.3 5c3.4 0 5.5 3.4 4.2 6.7C19.5 16.4 12 21 12 21z"/></svg>
                    <span>Избранное</span>
                </a>
                <a href="{{ route('messages') }}" class="icon-link" title="Сообщения">
                    <svg class="ico" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.7 7.1L3 21l1.9-6.3A8 8 0 1 1 21 12z"/></svg>
                    @if ($unread) <b class="dot">{{ $unread > 99 ? '99+' : $unread }}</b> @endif
                    <span>Сообщения</span>
                </a>
                <a href="{{ route('listings.mine') }}" class="icon-link" title="Мои объявления">
                    <svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    <span>Профиль</span>
                </a>
            @else
                <a href="{{ route('login') }}" class="icon-link">
                    <svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    <span>Войти</span>
                </a>
            @endauth
            @include('partials.theme-switcher')
        </nav>

        <a href="{{ route('listings.create') }}" class="btn btn-accent btn-post">
            <svg class="ico" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg><span>Подать объявление</span>
        </a>
    </div>
</header>
