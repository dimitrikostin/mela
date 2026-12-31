@props(['title' => null])
<!doctype html>
@php
    $__c = request()->cookie('slj_theme'); $__t = $__c === null ? null : \App\Support\Themes::resolve((string) $__c);
@endphp
<html lang="ru"@if($__t) data-theme="{{ $__t['slug'] }}" data-mode="{{ $__t['mode'] }}"@endif>
<head>
<meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $__seo = \App\Support\Seo::head($title);
    @endphp
    <title>{{ $__seo['title'] }}</title>
    @if($__seo['description'])<meta name="description" content="{{ $__seo['description'] }}">@endif
    @if($__seo['keywords'])<meta name="keywords" content="{{ $__seo['keywords'] }}">@endif
    @if($__seo['robots'])<meta name="robots" content="{{ $__seo['robots'] }}">@endif
    @if($__seo['canonical'])<link rel="canonical" href="{{ $__seo['canonical'] }}">@endif
    @if($__seo['verification'])<meta name="yandex-verification" content="{{ $__seo['verification'] }}">@endif
    @foreach($__seo['og'] as $__k => $__v)<meta property="{{ $__k }}" content="{{ $__v }}">
    @endforeach
    @foreach($__seo['jsonld'] as $__j)<script type="application/ld+json">{!! json_encode(array_filter($__j, fn ($v) => $v !== null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    @include('partials.theme-head')
    @if(is_file(public_path('css/retro-fonts.css')))<link rel="stylesheet" href="{{ asset('css/retro-fonts.css') }}">@endif
    <link rel="stylesheet" href="{{ asset('css/app.css').'?v='.(@filemtime(public_path('css/app.css')) ?: '') }}">
    <link rel="stylesheet" href="{{ asset('css/kv.css').'?v='.(@filemtime(public_path('css/kv.css')) ?: '') }}">
    @include('partials.theme-css')
    @include('partials.brand-font')
    @livewireStyles
</head>
<body>
@if(\App\Support\TestMode::on() && ($__tmBanner = \App\Support\TestMode::bannerText()))<div style="background:var(--warn);color:#fff;text-align:center;font-size:13px;padding:4px 8px">{{ $__tmBanner }}</div>@endif
@if(\App\Support\PayWhitelist::on() && \App\Support\PayWhitelist::allows(auth()->user()))<div style="background:var(--info);color:#fff;text-align:center;font-size:13px;padding:4px 8px">Dev-платежи: вам оплата доступна — {{ \App\Support\PaymentDriver::robokassa() ? (\App\Payments\Robokassa::testMode() ? 'Robokassa, тестовые платежи' : 'Robokassa, реальные платежи') : (\App\Support\PaymentDriver::name() === 'fake' ? 'тестовая кнопка' : 'оплата не подключена') }}</div>@endif
@php
    $__u = auth()->user();
    $__place = ! $__u ? route('register') : ($__u->isCompany() ? route('cabinet.dashboard') : (($__u->isCustomer() || $__u->isExecutor()) ? route('me.dashboard') : null));
@endphp
{{-- Шапка по образцу: тонкая строка с разделами и аккаунтом, ниже — логотип, поиск по номеру объявления и главная кнопка --}}
<div class="topbar">
    <div class="container topbar-in">
        @include('partials.theme-switcher')
        <nav class="tb-nav" aria-label="Разделы">
            <a class="{{ request()->routeIs('catalog') && ! request()->route('section') ? 'on' : '' }}" href="{{ route('catalog') }}">Все объявления</a>
            @foreach(\App\Models\Category::tree()->take(5) as $__cat)
                <a class="{{ request()->route('section') === $__cat->slug ? 'on' : '' }}" href="{{ route('catalog', $__cat->slug) }}">{{ $__cat->name }}</a>
            @endforeach
            @if(\App\Support\Blog::hasPosts())<a class="{{ request()->routeIs('blog.*') ? 'on' : '' }}" href="{{ route('blog.index') }}">Блог</a>@endif
            <a class="{{ request()->routeIs('tariffs') ? 'on' : '' }}" href="{{ route('tariffs') }}">Тарифы</a>
        </nav>
        <span class="header-sp"></span>
        @include('partials.city-bar', ['inline' => true])
        <nav class="tb-acc" id="site-nav" aria-label="Аккаунт">
            @if($__place)<a class="tb-add" href="{{ $__place }}">+ Подать объявление</a>@endif
            @auth
                @if(auth()->user()->isAdmin())
                    <a href="{{ auth()->user()->homeUrl() }}">Админка</a>
                @else
                    <a class="nav-fav {{ request()->routeIs('favorites') ? 'on' : '' }}" href="{{ route('favorites') }}">Избранное</a>
                    <a href="{{ auth()->user()->homeUrl() }}">Кабинет</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-btn" type="submit">Выйти</button></form>
            @else
                <a href="{{ route('login') }}">Вход</a>
                <a href="{{ route('register') }}">Регистрация</a>
            @endauth
        </nav>
    </div>
</div>
<header class="header" id="site-header">
    <div class="container header-in">
        <a class="brand" href="{{ route('home') }}">@if($__logoH = \App\Support\Logo::url('header'))<img class="brand-logo" src="{{ $__logoH }}" alt="" style="height:{{ \App\Support\Logo::height('header') }}px">@endif мена<span>.рф</span></a>
        <span class="header-sp"></span>
        <form class="hd-search" method="GET" action="{{ route('listing.find') }}" role="search">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg>
            <input type="text" name="n" inputmode="numeric" maxlength="12" placeholder="Номер объявления" aria-label="Номер объявления" value="{{ request()->routeIs('listing.find') ? request('n') : '' }}">
        </form>
        <span class="hd-note"><i aria-hidden="true"></i>Два объявления в месяц — бесплатно</span>
        <a class="btn btn-primary hd-cta" href="{{ $__place ?: route('catalog') }}">{{ $__place ? 'Подать объявление' : 'Смотреть объявления' }}</a>
        <button type="button" class="nav-burger" aria-label="Меню" aria-expanded="false" aria-controls="site-nav" onclick="var o=document.body.classList.toggle('menu-open');this.setAttribute('aria-expanded',o)"><span class="burger" aria-hidden="true"><i></i><i></i><i></i></span></button>
    </div>
</header>
<script>(function(){var b=document.querySelector('.nav-burger');function c(){document.body.classList.remove('menu-open');b&&b.setAttribute('aria-expanded','false')}document.addEventListener('keydown',function(e){if(e.key==='Escape')c()});addEventListener('resize',function(){if(innerWidth>1000)c()});document.addEventListener('click',function(e){if(e.target.closest('.tb-nav a,.tb-acc a'))c()})})();</script>
@include('partials.city-bar')
@include('partials.city-test-dialog')

<main class="container main">
    @if(session('status'))<div class="alert alert-ok">{{ session('status') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    {{ $slot }}
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                @if($__logoF = \App\Support\Logo::url('footer'))
                    <a class="brand-logo-foot" href="{{ route('home') }}"><img src="{{ $__logoF }}" alt="мена.рф" style="height:{{ \App\Support\Logo::height('footer') }}px"></a>
                @else
                    <a class="brand" href="{{ route('home') }}">мена<span>.рф</span></a>
                @endif
                <p class="small" style="max-width:340px;margin-top:12px">Доска объявлений: вещи, техника, транспорт, товары для дома и детей, животные и услуги. Связь с продавцом — в чате на сайте.</p>
            </div>
            <div>
                <h4>Разделы</h4>
                <ul class="small">
                    <li><a href="{{ route('home') }}">Главная</a></li>
                    <li><a href="{{ route('catalog') }}">Все объявления</a></li>
                    @foreach(\App\Models\Category::tree()->take(4) as $__cat)<li><a href="{{ route('catalog', $__cat->slug) }}">{{ $__cat->name }}</a></li>@endforeach
                    <li><a href="{{ route('faq') }}">Вопросы и ответы</a></li>
                </ul>
            </div>
            <div>
                <h4>Кабинет</h4>
                <ul class="small">
                    @auth
                        <li><a href="{{ auth()->user()->homeUrl() }}">Личный кабинет</a></li>
                    @else
                        <li><a href="{{ route('register.person') }}">Подать объявление</a></li>
                        <li><a href="{{ route('register.company') }}">Для бизнеса</a></li>
                        <li><a href="{{ route('login') }}">Войти</a></li>
                    @endauth
                </ul>
            </div>
        </div>
        <div class="footer-links small">
            <a href="{{ route('legal') }}">Правовые документы</a>
            <a href="{{ route('tariffs') }}">Тарифы</a>
            @if(\App\Support\Blog::hasPosts())<a href="{{ route('blog.index') }}">Блог</a>@endif
        </div>
        <div class="footer-bottom">© {{ date('Y') }} мена.рф <span class="footer-credit">· <a href="{{ route('credits') }}">Материалы и благодарности</a></span></div>
    </div>
</footer>

@include('partials.img-preloader')
@include('partials.cookie-banner')
@include('partials.confirm-dialog')
<script src="{{ asset('js/editor.js').'?v='.(@filemtime(public_path('js/editor.js')) ?: '') }}"></script>
@livewireScripts
<script src="{{ asset('js/dropdown.js').'?v='.(@filemtime(public_path('js/dropdown.js')) ?: '') }}" defer></script>
@include('partials.theme-script')
@include('partials.img-loader')
@include('partials.chat-scroll')
@include('partials.subnav-script')
<script>
// Livewire просит прокрутить к началу, чтобы показать сообщение вверху страницы
// Сервер закрыл нецензурные слова звёздочками: объясняем пользователю, что произошло
window.addEventListener('censored', function () {
    var old = document.getElementById('censor-note'); if (old) old.remove();
    var el = document.createElement('div');
    el.id = 'censor-note'; el.setAttribute('role', 'alert');
    el.innerHTML = '<b>В тексте найдены нецензурные выражения.</b> Они заменены на «***». Пожалуйста, соблюдайте правила общения на сайте: проверьте текст и при необходимости отредактируйте его.<button type="button" aria-label="Закрыть">×</button>';
    el.querySelector('button').onclick = function () { el.remove(); };
    document.body.appendChild(el);
    setTimeout(function () { if (el.parentNode) el.remove(); }, 12000);
});
window.addEventListener('scroll-top', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
// Открыта форма (изменить работу, услугу): прокручиваем к ней и ставим курсор в первое поле
window.addEventListener('scroll-to-form', function (e) {
    var id = (e.detail && (e.detail.id || (e.detail[0] && e.detail[0].id))) || '';
    setTimeout(function () {
        var el = document.getElementById(id);
        if (!el) return;
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        var f = el.querySelector('input:not([type=hidden]):not([type=file]),select,textarea');
        if (f) setTimeout(function () { try { f.focus({ preventScroll: true }); } catch (_) {} }, 350);
    }, 60);
});
</script>
<script>
// Шапка одна и всегда на месте; при прокрутке становится компактнее
(function () {
    var h = document.getElementById('site-header');
    if (!h) return;
    var on = false;
    function upd() {
        // Гистерезис: включаем тень ниже 24 px, выключаем выше 4 px (размеры шапки не меняются, иначе страница «дребезжит»)
        var y = on ? window.scrollY > 4 : window.scrollY > 24;
        if (y !== on) { on = y; h.classList.toggle('compact', y); }
    }
    window.addEventListener('scroll', upd, { passive: true });
    upd();
})();
</script>
<script>
(function () {
    // Выбор города: форма поверх страницы (не двигает вёрстку), закрывается кликом вне её и по Esc
    var d = document.querySelector('.city-pick');
    if (!d) return;
    var f = d.querySelector('.city-form'), sm = d.querySelector('summary');
    function place() { var r = sm.getBoundingClientRect(); f.style.top = (r.bottom + 6) + 'px'; f.style.left = Math.max(8, Math.min(r.left, window.innerWidth - f.offsetWidth - 8)) + 'px'; }
    d.addEventListener('toggle', function () { if (d.open) place(); });
    document.addEventListener('click', function (e) { if (d.open && !d.contains(e.target)) d.open = false; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') d.open = false; });
    window.addEventListener('resize', function () { if (d.open) place(); });
    window.addEventListener('scroll', function () { if (d.open) place(); }, { passive: true });
})();
</script>

<div id="share-modal" class="share-modal" hidden role="dialog" aria-modal="true" aria-label="Поделиться">
    <div class="share-box">
        <div class="between"><b>Поделиться ссылкой</b><button type="button" class="link-btn" data-share-close aria-label="Закрыть">✕</button></div>
        <div class="share-row">
            <input id="share-url" class="input" type="text" readonly>
            <button type="button" class="btn btn-primary" id="share-copy" aria-label="Копировать ссылку" title="Копировать">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></g></svg>
            </button>
        </div>
        <p class="muted small" id="share-note" style="margin:8px 0 0">Ссылку можно скопировать кнопкой или выделить и нажать Ctrl+C.</p>
    </div>
</div>
<script>
(function(){
  var m=document.getElementById('share-modal'),inp=document.getElementById('share-url'),note=document.getElementById('share-note');
  var authed={{ auth()->check() ? 'true' : 'false' }};
  {{-- Визит записывается уже после отрисовки страницы, поэтому проверяем только «ещё не подтверждён»; к моменту выполнения скрипта визит в сессии есть --}}
  @if(empty(session('slj_visit')['js'] ?? null))
  try{var vt=document.querySelector('meta[name="csrf-token"]');fetch('{{ route('visit.ok') }}',{method:'POST',keepalive:true,credentials:'same-origin',headers:{'X-CSRF-TOKEN':vt?vt.content:'','X-Requested-With':'XMLHttpRequest'}})}catch(e){}
  @endif
  function close(){m.hidden=true}
  document.addEventListener('click',function(e){
    var f=e.target.closest('[data-fav-type]');
    if(f){
      e.preventDefault();
      if(!authed){location.href='{{ route('login') }}';return}
      var tk=document.querySelector('meta[name="csrf-token"]');
      fetch('{{ route('favorites.toggle') }}',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':tk?tk.content:''},body:JSON.stringify({type:f.dataset.favType,id:f.dataset.favId})})
        .then(function(r){return r.json()}).then(function(j){
          if(typeof j.on==='boolean'){document.querySelectorAll('[data-fav-type="'+f.dataset.favType+'"][data-fav-id="'+f.dataset.favId+'"]').forEach(function(b){b.classList.toggle('on',j.on);b.setAttribute('aria-pressed',j.on)})}
        });
      return;
    }
    var s=e.target.closest('[data-share-url]');
    if(s){e.preventDefault();inp.value=s.dataset.shareUrl;note.textContent='Ссылку можно скопировать кнопкой или выделить и нажать Ctrl+C.';m.hidden=false;inp.focus();inp.select();return}
    if(e.target.closest('#share-copy')){
      inp.select();
      var ok=function(){note.textContent='Ссылка скопирована.'};
      if(navigator.clipboard){navigator.clipboard.writeText(inp.value).then(ok,function(){document.execCommand('copy');ok()})}else{document.execCommand('copy');ok()}
      return;
    }
    if(e.target===m||e.target.closest('[data-share-close]'))close();
  });
  document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});
})();
</script>
</body>
</html>
