{{-- Крутилка на фото в переписках, пока они загружаются (в том числе у сообщений, пришедших через Livewire) --}}
<script>
(function () {
    var SEL = 'img.msg-img';
    function done(img) { img.classList.remove('img-loading'); }
    function watch(img) {
        if (img.complete && img.naturalWidth > 0) { done(img); return; }
        if (img.complete) { done(img); return; }
        img.classList.add('img-loading');
        img.addEventListener('load', function () { done(img); }, { once: true });
        img.addEventListener('error', function () { done(img); }, { once: true });
    }
    function scan(root) {
        if (!root || root.nodeType !== 1) return;
        if (root.matches && root.matches(SEL)) watch(root);
        [].forEach.call(root.querySelectorAll ? root.querySelectorAll(SEL) : [], watch);
    }
    function init() {
        scan(document.body);
        new MutationObserver(function (list) {
            list.forEach(function (m) { [].forEach.call(m.addedNodes, scan); });
        }).observe(document.body, { childList: true, subtree: true });
    }
    if (document.body) init(); else document.addEventListener('DOMContentLoaded', init);
})();
</script>
