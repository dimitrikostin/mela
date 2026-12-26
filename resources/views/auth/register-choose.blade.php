<x-layouts.auth title="Регистрация">
    <div class="card">
        <h1>Регистрация</h1>
        <p class="muted">Выберите тип аккаунта.</p>
        <div class="grid" style="gap:16px">
            <a class="side-card" style="display:block;text-decoration:none;color:inherit" href="{{ route('register.person') }}">
                <h3 style="margin:0 0 6px">Частное лицо</h3>
                <span class="muted small">Продавайте ненужные вещи и покупайте у других. {{ (int) config('mela.free_per_month', 2) }} объявления в месяц — бесплатно. Пишите продавцам в чате на сайте.</span>
            </a>
            <a class="side-card" style="display:block;text-decoration:none;color:inherit" href="{{ route('register.company') }}">
                <h3 style="margin:0 0 6px">Магазин или компания</h3>
                <span class="muted small">Организация или ИП. После проверки объявления показываются с отметкой «Магазин» и названием компании.</span>
            </a>
        </div>
        <p class="muted small" style="margin-top:16px">Когда срок объявления заканчивается, оно снимается с показа, аккаунт не блокируется. <a href="{{ route('login') }}">Уже есть аккаунт? Войти</a></p>
    </div>
</x-layouts.auth>
