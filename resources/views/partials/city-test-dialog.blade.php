{{-- Тестовый режим → «Окно «Ваш город …?»»: один раз за сессию новому (не подтвердившему город) посетителю. Сначала вопрос «Да / Нет», по «Нет» второе окно с выбором и поиском. --}}
@if(\App\Support\TestMode::cityDialog() && request()->isMethod('GET') && ! session()->has('city_dialog_done') && ! request()->is('admin', 'admin/*', 'login', 'register', 'register/*', 'forgot-password', 'reset-password/*', 'two-factor*') && auth()->guest() && ! request()->cookie(\App\Support\Geo::COOKIE))
@php
    // Спрашиваем один раз за сессию: отмечаем сразу, даже если окно закроют без выбора
    session()->put('city_dialog_done', true);
    $__tCity = app(\App\Support\Geo::class)->city();
    $__tPop = array_values((array) config('slonj.geo.popular', []));
    $__tList = \App\Support\Geo::tree()->flatMap(fn ($__r) => $__r->cities->map(fn ($__c) => ['id' => $__c->id, 'name' => $__c->name, 'region' => $__r->name, 'pos' => ($__p = array_search($__c->name, $__tPop, true)) === false ? 999 : $__p]))
        ->sortBy([['pos', 'asc'], ['name', 'asc']])->values();
@endphp

{{-- Окно 1: «Ваш город …?» --}}
@if($__tCity)
<dialog id="city-test" class="city-modal" aria-labelledby="city-test-h">
    <button type="button" class="cm-x" data-cm-close aria-label="Закрыть">×</button>
    <h2 id="city-test-h" class="cm-h">Ваш город {{ $__tCity->name }}?</h2>
    <div class="cm-act">
        <form method="POST" action="{{ route('city.set') }}">@csrf
            <input type="hidden" name="city_id" value="{{ $__tCity->id }}">
            <button class="cm-btn cm-yes" type="submit" autofocus>Да</button>
        </form>
        <button type="button" class="cm-btn cm-no" id="city-test-no">Нет</button>
    </div>
</dialog>
@endif

{{-- Окно 2: «Выберите город» с поиском --}}
<dialog id="city-test-pick" class="city-modal city-modal-pick" aria-labelledby="city-pick-h">
    <button type="button" class="cm-x" data-cm-close aria-label="Закрыть">×</button>
    <h2 id="city-pick-h" class="cm-h">Выберите город</h2>
    <input type="search" id="city-q" class="cm-search" placeholder="Ваш город" autocomplete="off" aria-label="Поиск города">
    <form method="POST" action="{{ route('city.set') }}" class="cm-list" id="city-list">@csrf
        @foreach($__tList as $__i)
            <button type="submit" name="city_id" value="{{ $__i['id'] }}" data-n="{{ \Illuminate\Support\Str::lower(str_replace('ё', 'е', $__i['name'])) }}" @class(['cm-top' => $__i['pos'] < 999])>{{ $__i['name'] }}<span>{{ $__i['region'] }}</span></button>
        @endforeach
        <p class="cm-empty" hidden>Такого города нет в списке</p>
    </form>
</dialog>

<script>
(function () {
    var ask = document.getElementById('city-test'), pick = document.getElementById('city-test-pick');
    if (!pick || !pick.showModal) return;
    var q = document.getElementById('city-q'), list = document.getElementById('city-list'), empty = list.querySelector('.cm-empty');
    function norm(s) { return s.toLowerCase().replace(/ё/g, 'е').trim(); }
    function filter() {
        var v = norm(q.value), shown = 0, items = list.querySelectorAll('button');
        for (var i = 0; i < items.length; i++) {
            var b = items[i], ok = v ? b.getAttribute('data-n').indexOf(v) !== -1 : b.classList.contains('cm-top');
            if (ok && v && shown >= 60) ok = false;
            b.hidden = !ok;
            if (ok) shown++;
        }
        empty.hidden = shown !== 0;
    }
    function openPick() { if (ask && ask.open) ask.close(); filter(); pick.showModal(); q.focus(); }
    [].forEach.call(document.querySelectorAll('[data-cm-close]'), function (x) { x.addEventListener('click', function () { var d = x.closest('dialog'); if (d) d.close(); }); });
    var no = document.getElementById('city-test-no');
    if (no) no.addEventListener('click', openPick);
    q.addEventListener('input', filter);
    function start() { if (ask) { ask.showModal(); } else { openPick(); } }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
</script>
@endif
