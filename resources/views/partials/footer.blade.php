<footer class="footer">
    <div class="container footer__grid">
        <div class="logo"><span class="logo__mark">М</span> {{ config('app.name') }}</div>
        <a href="{{ route('listings.index') }}">Все объявления</a>
        <a href="{{ route('listings.create') }}">Подать объявление</a>
        <span class="spacer"></span>
        <span>© {{ date('Y') }} · Laravel {{ app()->version() }} · Livewire</span>
    </div>
</footer>
