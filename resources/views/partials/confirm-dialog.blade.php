{{-- Окно подтверждения вместо системного confirm(): работает и тогда, когда браузер или расширение блокируют диалоги. Кнопки и ссылки с data-confirm="текст". --}}
<div id="confirm-dialog" class="cdlg" hidden>
    <div class="cdlg-back" data-cdlg-cancel></div>
    <div class="cdlg-box" role="alertdialog" aria-modal="true" aria-labelledby="cdlg-title" aria-describedby="cdlg-text">
        <h3 id="cdlg-title">Подтвердите действие</h3>
        <p id="cdlg-text"></p>
        <div class="cdlg-actions">
            <button type="button" class="btn btn-primary" data-cdlg-yes>Да</button>
            <button type="button" class="btn btn-ghost" data-cdlg-cancel>Отмена</button>
        </div>
    </div>
</div>
<script>
(function () {
    var box = document.getElementById('confirm-dialog');
    if (!box) return;
    var text = document.getElementById('cdlg-text');
    var yes = box.querySelector('[data-cdlg-yes]');
    var target = null;
    var opener = null;

    function close() {
        box.hidden = true;
        document.body.classList.remove('cdlg-open');
        if (opener && opener.focus) { try { opener.focus(); } catch (e) {} }
        target = null;
    }

    function open(el) {
        target = el;
        opener = el;
        text.textContent = el.getAttribute('data-confirm') || 'Выполнить действие?';
        box.hidden = false;
        document.body.classList.add('cdlg-open');
        yes.focus();
    }

    // Перехватываем нажатие до Livewire; после «Да» повторяем его уже без запроса
    document.addEventListener('click', function (e) {
        var el = e.target.closest && e.target.closest('[data-confirm]');
        if (!el || el.hasAttribute('data-confirmed')) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        open(el);
    }, true);

    box.addEventListener('click', function (e) {
        if (e.target.closest('[data-cdlg-cancel]')) { close(); return; }
        if (e.target.closest('[data-cdlg-yes]')) {
            var el = target;
            box.hidden = true;
            document.body.classList.remove('cdlg-open');
            if (el) {
                el.setAttribute('data-confirmed', '1');
                el.click();
                setTimeout(function () { el.removeAttribute('data-confirmed'); }, 0);
            }
            target = null;
        }
    });

    document.addEventListener('keydown', function (e) {
        if (box.hidden) return;
        if (e.key === 'Escape') { e.preventDefault(); close(); }
        if (e.key === 'Tab') { // фокус остаётся внутри окна
            var f = box.querySelectorAll('button');
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });
})();
</script>
