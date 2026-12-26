{{-- Чаты: при новом сообщении (и при догрузке фото) прокручиваем к низу, если человек и так был внизу или сообщение его --}}
<script>
(function () {
    var NEAR = 90;
    function atBottom(el) { return el.scrollHeight - el.scrollTop - el.clientHeight <= NEAR; }
    function toBottom(el) { el.scrollTop = el.scrollHeight; }

    // Запоминаем, был ли человек внизу до обновления (scroll не всплывает: слушаем на захвате)
    document.addEventListener('scroll', function (e) {
        var el = e.target;
        if (el && el.classList && el.classList.contains('chat')) el._stick = atBottom(el);
    }, true);

    // Фото догрузилось и высота выросла: если были внизу, остаёмся внизу
    document.addEventListener('load', function (e) {
        var el = e.target && e.target.closest ? e.target.closest('.chat') : null;
        if (el && el._stick !== false) toBottom(el);
    }, true);

    function init() {
        new MutationObserver(function (list) {
            var seen = [];
            list.forEach(function (m) {
                if (!m.addedNodes.length) return;
                var host = m.target.nodeType === 1 ? m.target.closest('.chat') : null;
                if (host && seen.indexOf(host) < 0) seen.push(host);
            });
            seen.forEach(function (el) {
                var last = el.lastElementChild;
                var mine = last && last.classList && last.classList.contains('mine');
                if (el._stick !== false || mine) { toBottom(el); el._stick = true; }
                else { el.dataset.hasNew = '1'; }
            });
        }).observe(document.body, { childList: true, subtree: true });
    }
    if (document.body) init(); else document.addEventListener('DOMContentLoaded', init);
})();
</script>
