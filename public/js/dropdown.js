/*
 * Выпадающие списки для настольных Chromium-браузеров (Chrome, Brave, Edge...).
 * Проблема: в формах Livewire системное окно списка закрывается сразу при отпускании кнопки мыши.
 * Решение: рядом с настоящим <select> рисуется свой список; <select> остаётся в форме и получает выбранное значение
 * (события input и change), поэтому Livewire и обычные формы работают как раньше.
 * Длинные списки (8 и больше пунктов: города, категории) получают строку поиска: можно вводить текст и сокращать список.
 * В Firefox и Safari свой список только у длинных; короткие и все списки на сенсорных устройствах остаются системными.
 * Отключить для одного списка: data-native.
 */
(function () {
    'use strict';

    var ua = navigator.userAgent || '';
    var chromium = /Chrome\/|Chromium\/|Edg\//.test(ua) && !/Firefox\//.test(ua);
    var desktop = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (!desktop) return; // на сенсорных устройствах остаются системные списки
    var SEARCH_FROM = 8;   // длинные списки (города, категории) получают строку поиска

    var SELECTOR = 'select.input:not([data-native]):not([multiple]), .searchbar select:not([data-native]):not([multiple])';
    var map = new WeakMap(); // select -> { root, btn, list }
    var uid = 0;
    var openDd = null;

    function labelOf(sel) {
        var o = sel.options[sel.selectedIndex];
        return o ? o.textContent.trim() : '';
    }

    function build(sel) {
        var root = document.createElement('div');
        root.className = 'dd';
        if (sel.style.cssText) root.style.cssText = sel.style.cssText;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'dd-btn ' + sel.className.replace(/\bdd-native\b/g, '');
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        var lab = sel.getAttribute('aria-label') || (sel.id && document.querySelector('label[for="' + sel.id + '"]') ? document.querySelector('label[for="' + sel.id + '"]').textContent : '');
        if (lab) btn.setAttribute('aria-label', lab.trim());

        var txt = document.createElement('span');
        txt.className = 'dd-text';
        btn.appendChild(txt);

        var list = document.createElement('ul');
        list.className = 'dd-list';
        list.setAttribute('role', 'listbox');
        list.id = 'dd-list-' + (++uid);
        list.hidden = true;
        btn.setAttribute('aria-controls', list.id);

        root.appendChild(btn);
        root.appendChild(list);
        sel.insertAdjacentElement('afterend', root);

        var st = { root: root, btn: btn, list: list, txt: txt, active: -1, typed: '', typedAt: 0 };
        map.set(sel, st);

        btn.addEventListener('click', function () { st.list.hidden ? open(sel, st) : close(st); });
        btn.addEventListener('keydown', function (e) { keys(e, sel, st); });
        list.addEventListener('mousedown', function (e) { if (!(e.target && e.target.classList && e.target.classList.contains('dd-search'))) e.preventDefault(); }); // фокус остаётся на кнопке
        list.addEventListener('click', function (e) {
            var li = e.target.closest('li[data-i]');
            if (li && li.getAttribute('aria-disabled') !== 'true') choose(sel, st, parseInt(li.dataset.i, 10));
        });
        // Подпись поля (label for=...) переводит фокус на кнопку
        sel.addEventListener('focus', function () { btn.focus(); });
        sel.addEventListener('change', function () { sync(sel, st); });
        return st;
    }

    function sync(sel, st) {
        st.txt.textContent = labelOf(sel) || ' ';
        st.btn.disabled = sel.disabled;
        st.btn.classList.toggle('is-placeholder', sel.selectedIndex >= 0 && sel.options[sel.selectedIndex].value === '');
    }

    function render(sel, st) {
        st.list.innerHTML = '';
        st.search = null;
        if (sel.options.length >= SEARCH_FROM) {
            var sl = document.createElement('li');
            sl.className = 'dd-sl';
            sl.setAttribute('role', 'presentation');
            var inp = document.createElement('input');
            inp.type = 'text';
            inp.className = 'dd-search';
            inp.placeholder = 'Начните вводить…';
            inp.setAttribute('autocomplete', 'off');
            inp.setAttribute('aria-label', 'Поиск по списку');
            inp.addEventListener('input', function () { filter(st); });
            inp.addEventListener('keydown', function (e) { searchKeys(e, sel, st); });
            sl.appendChild(inp);
            st.list.appendChild(sl);
            st.search = inp;
        }
        var group = null;
        Array.prototype.forEach.call(sel.options, function (o, i) {
            if (o.parentNode && o.parentNode.tagName === 'OPTGROUP' && o.parentNode !== group) {
                group = o.parentNode;
                var g = document.createElement('li');
                g.className = 'dd-group';
                g.setAttribute('role', 'presentation');
                g.textContent = group.label;
                st.list.appendChild(g);
            }
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.dataset.i = i;
            if (o.value === '') li.setAttribute('data-ph', '');
            li.textContent = o.textContent.trim() || ' ';
            if (o.disabled) li.setAttribute('aria-disabled', 'true');
            if (i === sel.selectedIndex) { li.setAttribute('aria-selected', 'true'); }
            st.list.appendChild(li);
        });
    }

    function norm(t) { return (t || '').toLowerCase().replace(/ё/g, 'е').trim(); }

    function filter(st) {
        var q = norm(st.search ? st.search.value : '');
        var groupEl = null, groupHas = false;
        var first = -1;
        Array.prototype.forEach.call(st.list.children, function (li) {
            if (li.classList.contains('dd-sl')) return;
            if (li.classList.contains('dd-group')) {
                if (groupEl) groupEl.hidden = !groupHas;
                groupEl = li; groupHas = false;
                return;
            }
            var ok = q === '' || norm(li.textContent).indexOf(q) !== -1;
            li.hidden = !ok;
            if (ok) { groupHas = true; if (first < 0 && li.getAttribute('aria-disabled') !== 'true' && !li.hasAttribute('data-ph')) first = parseInt(li.dataset.i, 10); }
        });
        if (groupEl) groupEl.hidden = !groupHas;
        // пустой вариант («Выберите город») при поиске не нужен
        if (q !== '') { var ph = st.list.querySelector('li[data-ph]'); if (ph) ph.hidden = true; }
        var none = st.list.querySelector('li.dd-none');
        if (first < 0) {
            if (!none) { none = document.createElement('li'); none.className = 'dd-none'; none.textContent = 'Ничего не найдено'; none.setAttribute('role', 'presentation'); st.list.appendChild(none); }
        } else if (none) none.remove();
        setActive(st, first, true);
    }

    function searchKeys(e, sel, st) {
        var k = e.key;
        var vis = Array.prototype.filter.call(st.list.querySelectorAll('li[data-i]'), function (li) { return !li.hidden && li.getAttribute('aria-disabled') !== 'true'; });
        var pos = vis.findIndex(function (li) { return parseInt(li.dataset.i, 10) === st.active; });
        if (k === 'ArrowDown' || k === 'ArrowUp') {
            e.preventDefault();
            if (!vis.length) return;
            pos = k === 'ArrowDown' ? Math.min(vis.length - 1, pos + 1) : Math.max(0, pos - 1);
            setActive(st, parseInt(vis[pos].dataset.i, 10));
        } else if (k === 'Enter') {
            e.preventDefault();
            if (st.active >= 0 && pos >= 0) choose(sel, st, st.active);
        } else if (k === 'Escape') {
            e.preventDefault(); close(st); st.btn.focus();
        } else if (k === 'Tab') {
            close(st);
        }
    }

    function setActive(st, i, scroll) {
        var items = st.list.querySelectorAll('li[data-i]');
        items.forEach(function (li) { li.classList.remove('is-active'); });
        st.active = i;
        var li = st.list.querySelector('li[data-i="' + i + '"]');
        if (li) {
            li.classList.add('is-active');
            st.btn.setAttribute('aria-activedescendant', '');
            if (scroll !== false) li.scrollIntoView({ block: 'nearest' });
        }
    }

    function open(sel, st) {
        if (sel.disabled) return;
        if (openDd && openDd.st !== st) close(openDd.st);
        render(sel, st);
        st.list.hidden = false;
        st.btn.setAttribute('aria-expanded', 'true');
        // Если места снизу мало, открываем вверх
        st.root.classList.remove('dd-up');
        var r = st.list.getBoundingClientRect();
        if (r.bottom > window.innerHeight - 8 && st.btn.getBoundingClientRect().top > r.height + 16) st.root.classList.add('dd-up');
        setActive(st, Math.max(0, sel.selectedIndex));
        openDd = { sel: sel, st: st };
        if (st.search) st.search.focus({ preventScroll: true });
    }

    function close(st) {
        st.list.hidden = true;
        if (st.search) st.search.value = '';
        st.btn.setAttribute('aria-expanded', 'false');
        if (openDd && openDd.st === st) openDd = null;
    }

    function choose(sel, st, i) {
        var changed = sel.selectedIndex !== i;
        sel.selectedIndex = i;
        sync(sel, st);
        close(st);
        st.btn.focus();
        if (changed) {
            sel.dispatchEvent(new Event('input', { bubbles: true }));
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function enabledFrom(sel, from, step) {
        for (var i = from; i >= 0 && i < sel.options.length; i += step) if (!sel.options[i].disabled) return i;
        return -1;
    }

    function keys(e, sel, st) {
        var isOpen = !st.list.hidden;
        var k = e.key;
        if (k === 'ArrowDown' || k === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) { open(sel, st); return; }
            var n = enabledFrom(sel, st.active + (k === 'ArrowDown' ? 1 : -1), k === 'ArrowDown' ? 1 : -1);
            if (n >= 0) setActive(st, n);
        } else if (k === 'Home' || k === 'End') {
            if (!isOpen) return;
            e.preventDefault();
            var h = k === 'Home' ? enabledFrom(sel, 0, 1) : enabledFrom(sel, sel.options.length - 1, -1);
            if (h >= 0) setActive(st, h);
        } else if (k === 'Enter' || k === ' ') {
            if (isOpen && st.typed === '') { e.preventDefault(); if (st.active >= 0) choose(sel, st, st.active); }
            else if (!isOpen) { e.preventDefault(); open(sel, st); }
        } else if (k === 'Escape') {
            if (isOpen) { e.preventDefault(); close(st); }
        } else if (k === 'Tab') {
            if (isOpen) close(st);
        } else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
            // Быстрый поиск по первым буквам
            var now = Date.now();
            st.typed = (now - st.typedAt > 700 ? '' : st.typed) + k.toLowerCase();
            st.typedAt = now;
            setTimeout(function () { if (Date.now() - st.typedAt >= 700) st.typed = ''; }, 720);
            for (var i = 0; i < sel.options.length; i++) {
                if (!sel.options[i].disabled && sel.options[i].textContent.trim().toLowerCase().indexOf(st.typed) === 0) {
                    if (isOpen) setActive(st, i); else { sel.selectedIndex = i; sync(sel, st); sel.dispatchEvent(new Event('input', { bubbles: true })); sel.dispatchEvent(new Event('change', { bubbles: true })); }
                    break;
                }
            }
        }
    }

    function scan() {
        document.querySelectorAll(SELECTOR).forEach(function (sel) {
            // Firefox и др.: свой список только для длинных (с поиском); в Chromium — для всех (см. описание)
            if (!chromium && sel.options.length < SEARCH_FROM && !map.has(sel)) return;
            var st = map.get(sel);
            // Livewire мог убрать лишние элементы рядом со списком: пересоздаём
            if (st && !(sel.nextElementSibling === st.root && document.contains(st.root))) {
                if (st.root.parentNode) st.root.remove();
                map.delete(sel);
                st = null;
            }
            if (!st) st = build(sel);
            sel.classList.add('dd-native');
            sync(sel, st);
        });
    }

    var queued = false;
    function schedule() {
        if (queued) return;
        queued = true;
        (window.requestAnimationFrame || setTimeout)(function () { queued = false; scan(); });
    }

    document.addEventListener('mousedown', function (e) {
        if (openDd && !openDd.st.root.contains(e.target)) close(openDd.st);
    }, true);
    window.addEventListener('resize', function () { if (openDd) close(openDd.st); });
    document.addEventListener('scroll', function (e) {
        if (openDd && !(e.target && e.target.nodeType === 1 && openDd.st.list.contains(e.target))) close(openDd.st);
    }, true);

    function start() {
        scan();
        new MutationObserver(function (m) {
            // Перерисовка вызвана самим списком: игнорируем
            for (var i = 0; i < m.length; i++) {
                var t = m[i].target;
                if (!(t.nodeType === 1 && t.closest && t.closest('.dd'))) { schedule(); return; }
            }
        }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['selected', 'disabled'] });
        document.addEventListener('livewire:init', function () {
            if (window.Livewire && Livewire.hook) Livewire.hook('commit', function (c) { c.succeed(function () { schedule(); }); });
        });
        document.addEventListener('livewire:navigated', schedule);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
