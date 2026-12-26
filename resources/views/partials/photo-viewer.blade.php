@once
{{-- Окно просмотра фото: рамка постоянного размера, меняется только картинка; внизу миниатюры --}}
<dialog id="work-dialog" class="work-dialog" aria-label="Просмотр фото">
    <button type="button" class="work-close" aria-label="Закрыть" onclick="this.closest('dialog').close()">✕</button>
    <div class="work-stage">
        <img id="work-img" alt="">
        <button type="button" class="work-nav work-prev" id="work-prev" aria-label="Назад">‹</button>
        <button type="button" class="work-nav work-next" id="work-next" aria-label="Вперёд">›</button>
    </div>
    <div class="work-thumbs" id="work-thumbs" role="tablist" aria-label="Миниатюры"></div>
    <div class="work-cap"><b id="work-title"></b> <span id="work-pos" class="muted small"></span><div id="work-service" class="muted small"></div><p id="work-desc" class="small" style="white-space:pre-line;margin:6px 0 0"></p></div>
</dialog>
<script>
(function () {
    var list = [], thumbs = [], i = 0;
    var $ = function (id) { return document.getElementById(id); };

    function buildThumbs() {
        var box = $('work-thumbs');
        box.innerHTML = '';
        box.hidden = list.length < 2;
        if (list.length < 2) return;
        list.forEach(function (u, k) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'work-th'; b.dataset.k = k; b.setAttribute('aria-label', 'Фото ' + (k + 1));
            var im = document.createElement('img');
            im.src = thumbs[k] || u; im.alt = ''; im.loading = 'lazy';
            b.appendChild(im); box.appendChild(b);
        });
    }

    function show() {
        $('work-img').src = list[i];
        $('work-pos').textContent = list.length > 1 ? (i + 1) + ' / ' + list.length : '';
        $('work-prev').hidden = $('work-next').hidden = list.length < 2;
        var box = $('work-thumbs');
        box.querySelectorAll('.work-th').forEach(function (b, k) {
            b.classList.toggle('on', k === i);
            // Прокручиваем только ленту миниатюр, не само окно (scrollIntoView сдвигал окно и прятал ленту)
            if (k === i) box.scrollLeft = b.offsetLeft - (box.clientWidth - b.offsetWidth) / 2;
        });
    }

    function open(l, th, idx, title, service, desc) {
        list = l; thumbs = th || []; i = idx || 0;
        $('work-title').textContent = title || '';
        $('work-service').textContent = service ? 'Услуга: ' + service : '';
        $('work-desc').textContent = desc || '';
        buildThumbs(); show();
        $('work-dialog').showModal();
    }
    window.slonjViewer = open;

    document.addEventListener('click', function (e) {
        var t = e.target.closest('.work-tile');
        var th = e.target.closest('.work-th');
        var z = e.target.closest('.chat-zoom');
        if (z) {
            // Фото в переписке: открываем здесь же, листаем все фото открытого чата
            var all = [].slice.call(document.querySelectorAll('.chat-zoom')), urls = all.map(function (x) { return x.dataset.src || x.src; });
            e.preventDefault();
            open(urls, urls, Math.max(0, all.indexOf(z)), '', '', '');
        } else if (t) {
            open(JSON.parse(t.dataset.photos || '[]'), JSON.parse(t.dataset.thumbs || '[]'), parseInt(t.dataset.index || '0', 10) || 0, t.dataset.title, t.dataset.service, t.dataset.desc);
        } else if (th) { i = parseInt(th.dataset.k, 10) || 0; show(); }
        else if (e.target.id === 'work-prev') { i = (i + list.length - 1) % list.length; show(); }
        else if (e.target.id === 'work-next') { i = (i + 1) % list.length; show(); }
        else if (e.target.id === 'work-dialog') { e.target.close(); }
    });
    document.addEventListener('keydown', function (e) {
        var d = $('work-dialog');
        if (!d || !d.open || list.length < 2) return;
        if (e.key === 'ArrowLeft') { i = (i + list.length - 1) % list.length; show(); }
        if (e.key === 'ArrowRight') { i = (i + 1) % list.length; show(); }
    });
})();
</script>
@endonce
