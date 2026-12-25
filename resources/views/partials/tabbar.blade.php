{{-- Нижняя панель на мобильных, как в приложениях Kufar / leboncoin --}}
<nav class="tabbar" aria-label="Навигация">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}">
        <svg class="ico" viewBox="0 0 24 24"><path d="M3 11 12 4l9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>Главная
    </a>
    <a href="{{ route('listings.index') }}" class="{{ request()->routeIs('listings.index') ? 'is-active' : '' }}">
        <svg class="ico" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>Поиск
    </a>
    <a href="{{ route('listings.create') }}" class="tabbar__post">
        <span><svg class="ico" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span>Подать
    </a>
    <a href="{{ route('messages') }}" class="{{ request()->routeIs('messages') ? 'is-active' : '' }}">
        <svg class="ico" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.7 7.1L3 21l1.9-6.3A8 8 0 1 1 21 12z"/></svg>Чаты
        @if ($unread) <b class="dot">{{ $unread > 99 ? '99+' : $unread }}</b> @endif
    </a>
    <a href="{{ auth()->check() ? route('listings.mine') : route('login') }}" class="{{ request()->routeIs('listings.mine', 'favorites', 'searches') ? 'is-active' : '' }}">
        <svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Профиль
    </a>
</nav>
