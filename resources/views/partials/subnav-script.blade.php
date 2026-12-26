<script>
(function () {
    var wraps = document.querySelectorAll('[data-subnav]');
    if (!wraps.length) return;
    wraps.forEach(function (w) {
        var nav = w.querySelector('.subnav'), btn = w.querySelector('.subnav-toggle');
        w.classList.add('js');
        function update() {
            w.classList.remove('is-burger');
            var over = nav.scrollWidth > nav.clientWidth + 1;
            w.classList.toggle('is-burger', over);
            if (!over) { w.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
        }
        btn.addEventListener('click', function () {
            var open = !w.classList.contains('open');
            w.classList.toggle('open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (w.classList.contains('open') && !w.contains(e.target)) { w.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
        });
        window.addEventListener('resize', update);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(update);
        update();
        // Livewire обновляет содержимое страницы: перепроверяем после обновления
        document.addEventListener('livewire:navigated', update);
    });

    // Счётчик в меню обновляется сразу после действий в компоненте (меню не перерисовывается Livewire)
    function setBadge(key, count) {
        wraps.forEach(function (w) {
            var link = w.querySelector('.subnav a[data-key="' + key + '"]');
            if (!link) return;
            var b = link.querySelector('.nbadge');
            if (count > 0) {
                if (!b) {
                    link.appendChild(document.createTextNode(' '));
                    b = document.createElement('span');
                    b.className = 'nbadge';
                    link.appendChild(b);
                }
                b.textContent = count;
            } else if (b) {
                if (b.previousSibling && b.previousSibling.nodeType === 3) b.previousSibling.remove();
                b.remove();
            }

            var total = 0;
            w.querySelectorAll('.subnav .nbadge').forEach(function (x) { total += parseInt(x.textContent, 10) || 0; });
            var toggle = w.querySelector('.subnav-toggle'), t = toggle.querySelector('[data-total]');
            if (total > 0) {
                if (!t) { t = document.createElement('span'); t.className = 'nbadge'; t.setAttribute('data-total', ''); toggle.appendChild(t); }
                t.textContent = total;
            } else if (t) {
                t.remove();
            }
        });
    }

    // Живое обновление значков. Нагрузку на сервер снижаем тремя способами:
    //  1) одна вкладка опрашивает за все вкладки браузера (результат делится через localStorage);
    //  2) пока ничего не меняется, интервал растёт с 30 секунд до 2 минут, любое действие возвращает 30 секунд;
    //  3) на скрытой вкладке запросов нет, при возврате на вкладку — один запрос.
    var badgeUrl = @json(auth()->check() ? route('nav.badges') : null);
    var scope = wraps[0].getAttribute('data-scope');
    if (badgeUrl && scope) badgeUrl += '?scope=' + encodeURIComponent(scope);
    var SHARE = 'slj_badges', MIN = 30000, MAX = 120000;
    var badgeTimer = null, badgeBusy = false, delay = MIN, same = 0, lastJson = '';

    function applyBadges(d) { Object.keys(d || {}).forEach(function (k) { setBadge(k, parseInt(d[k], 10) || 0); }); }
    function shared() {
        try {
            var o = JSON.parse(localStorage.getItem(SHARE) || 'null');
            if (o && o.scope === scope && Date.now() - o.t < delay - 3000) return o.d;
        } catch (e) {}
        return null;
    }
    function share(d) { try { localStorage.setItem(SHARE, JSON.stringify({ t: Date.now(), scope: scope, d: d })); } catch (e) {} }
    function plan() { clearTimeout(badgeTimer); badgeTimer = setTimeout(tick, delay * (0.9 + Math.random() * 0.2)); }
    function tick() { refreshBadges(false); plan(); }

    // fresh=true — сразу после действия пользователя: в обход серверного кэша
    function refreshBadges(fresh) {
        if (!badgeUrl || badgeBusy || document.hidden) return;
        if (!fresh) { var s = shared(); if (s) { applyBadges(s); return; } }
        badgeBusy = true;
        fetch(badgeUrl + (fresh ? (badgeUrl.indexOf('?') > -1 ? '&' : '?') + 'fresh=1' : ''),
            { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                var j = JSON.stringify(d);
                same = (j === lastJson) ? same + 1 : 0;
                lastJson = j;
                delay = same >= 4 ? Math.min(MAX, delay * 2) : MIN; // ничего не меняется — реже
                applyBadges(d);
                share(d);
            })
            .catch(function () {})
            .finally(function () { badgeBusy = false; });
    }
    function wake() { delay = MIN; same = 0; }
    function scheduleRefresh() { clearTimeout(badgeTimer); badgeTimer = setTimeout(function () { wake(); refreshBadges(true); plan(); }, 600); }
    if (badgeUrl) {
        plan();
        // Другая вкладка уже получила свежие значки — применяем без запроса
        window.addEventListener('storage', function (e) {
            if (e.key !== SHARE || !e.newValue) return;
            try { var o = JSON.parse(e.newValue); if (o && o.scope === scope) applyBadges(o.d); } catch (x) {}
        });
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { wake(); refreshBadges(false); plan(); } });
        document.addEventListener('livewire:init', function () {
            if (window.Livewire && Livewire.hook) {
                // Автообновление (wire:poll, $refresh, pollTick) — не действие пользователя: значки по нему не пересчитываем,
                // иначе открытая страница с опросом раз в 2 с гоняет полный подсчёт в обход кэша
                var POLL = { '$refresh': 1, 'pollTick': 1, '$commit': 1 };
                Livewire.hook('commit', function (ctx) {
                    var c = ctx.commit || {}, calls = c.calls || [], upd = c.updates || {};
                    var byUser = Object.keys(upd).length > 0 || calls.some(function (x) { return !POLL[x && x.method]; });
                    if (byUser) ctx.succeed(function () { scheduleRefresh(); });
                });
            }
        });
    }

    window.addEventListener('subnav-badge', function (e) {
        var d = e.detail || {};
        if (d[0] && typeof d[0] === 'object') d = d[0];
        if (d.key) setBadge(d.key, parseInt(d.count, 10) || 0);
    });
})();
</script>
