<div id="cookie-banner" class="cookie-banner" role="dialog" aria-label="Использование cookie" hidden>
    <p>Мы используем файлы cookie, чтобы сайт работал (вход, оформление, выбор города) и считать посещаемость. Продолжая пользоваться сайтом, вы соглашаетесь с @include('partials.doc', ['key' => 'cookies', 'text' => 'политикой использования cookie']).</p>
    <button type="button" class="btn btn-primary btn-sm" id="cookie-accept">Понятно</button>
</div>
<script>
(function () {
    var name = 'slj_cookie_ok';
    var has = document.cookie.split('; ').some(function (c) { return c.indexOf(name + '=') === 0; });
    var el = document.getElementById('cookie-banner');
    if (!el) return;
    if (!has) el.hidden = false;
    document.getElementById('cookie-accept').addEventListener('click', function () {
        document.cookie = name + '=1; max-age=31536000; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        el.hidden = true;
    });
})();
</script>
