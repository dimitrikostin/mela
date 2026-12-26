<script>
// Цветовые темы: светлые и тёмная. Выбор хранится в cookie slj_theme только в этом браузере.
(function () {
    var box = document.getElementById('theme-slider');
    if (!box) return;

    function save(name) {
        document.cookie = 'slj_theme=' + name + '; path=/; max-age=31536000; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
    }

    // Переключатель «солнце / луна»: влево — светлая, вправо — тёмная
    if (box.classList.contains('tswitch')) {
        var light = box.getAttribute('data-light'), dark = box.getAttribute('data-dark');
        var paintSw = function () {
            var isDark = document.documentElement.getAttribute('data-theme') === dark;
            box.setAttribute('aria-checked', isDark ? 'true' : 'false');
        };
        var set = function (name) {
            var d = document.documentElement;
            d.setAttribute('data-theme', name);
            d.setAttribute('data-mode', name === dark ? 'dark' : 'light');
            paintSw();
            save(name);
        };
        box.addEventListener('click', function () { set(box.getAttribute('aria-checked') === 'true' ? light : dark); });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { e.preventDefault(); set(light); }
            if (e.key === 'ArrowRight') { e.preventDefault(); set(dark); }
        });
        paintSw();
        return;
    }

    var dots = Array.prototype.slice.call(box.querySelectorAll('[data-theme-set]'));

    function paint(name) {
        dots.forEach(function (b) {
            var on = b.getAttribute('data-theme-set') === name;
            b.setAttribute('aria-checked', on ? 'true' : 'false');
            b.tabIndex = on ? 0 : -1;
        });
    }

    function apply(name, doSave) {
        var d = document.documentElement;
        d.setAttribute('data-theme', name);
        d.setAttribute('data-mode', (window.SLJ_THEMES && window.SLJ_THEMES[name]) || 'light');
        paint(name);
        if (doSave) {
            save(name);
        }
    }

    dots.forEach(function (b) {
        b.addEventListener('click', function () { apply(b.getAttribute('data-theme-set'), true); });
    });

    box.addEventListener('keydown', function (e) {
        var cur = dots.findIndex(function (b) { return b.getAttribute('aria-checked') === 'true'; });
        var next = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? cur + 1 : (e.key === 'ArrowLeft' || e.key === 'ArrowUp' ? cur - 1 : null);
        if (next === null) return;
        e.preventDefault();
        next = (next + dots.length) % dots.length;
        apply(dots[next].getAttribute('data-theme-set'), true);
        dots[next].focus();
    });

    paint(document.documentElement.getAttribute('data-theme') || 'cream');
})();
</script>
