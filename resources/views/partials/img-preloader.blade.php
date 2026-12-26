{{-- Прелоадер для картинок: пока изображение не загрузилось, на его месте показывается мерцающая заглушка (и крутилка на плитках и в просмотрщике). --}}
<script>
(function () {
    var root = document.documentElement;
    root.classList.add('js-img');

    function mark(img) {
        if (img.complete && img.naturalWidth > 0) { img.setAttribute('data-ready', ''); }
        else if (img.complete) { img.setAttribute('data-ready', ''); } // битая картинка: заглушку не держим
    }

    function scan(node) {
        if (!node || node.nodeType !== 1) return;
        if (node.tagName === 'IMG') { mark(node); return; }
        var list = node.querySelectorAll ? node.querySelectorAll('img') : [];
        for (var i = 0; i < list.length; i++) mark(list[i]);
    }

    // load и error не всплывают, поэтому слушаем на этапе перехвата
    function done(e) { if (e.target && e.target.tagName === 'IMG') e.target.setAttribute('data-ready', ''); }
    document.addEventListener('load', done, true);
    document.addEventListener('error', done, true);

    // Новые картинки (Livewire, просмотрщик) и смена адреса: заглушка показывается заново
    new MutationObserver(function (muts) {
        muts.forEach(function (m) {
            if (m.type === 'attributes' && m.target.tagName === 'IMG' && m.attributeName === 'src') {
                m.target.removeAttribute('data-ready');
                if (m.target.complete) mark(m.target);
            } else {
                m.addedNodes.forEach(scan);
            }
        });
    }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['src'] });

    document.addEventListener('DOMContentLoaded', function () { scan(document.body); });
    window.addEventListener('load', function () { scan(document.body); });
})();
</script>
