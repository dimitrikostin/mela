@if(\App\Support\Welcome::shouldShow(request()))
    <div class="wp-back" id="wp-back" role="dialog" aria-modal="true" aria-label="Приветствие" hidden>
        <div class="wp-card">
            <button type="button" class="wp-x" id="wp-x" aria-label="Закрыть">×</button>
            <x-welcome-card :title="\App\Support\Welcome::title()" :text="\App\Support\Welcome::text()" :image="\App\Support\Welcome::imageUrl()" :btn-text="\App\Support\Welcome::buttonText()" :btn-url="\App\Support\Welcome::buttonUrl()" />
        </div>
    </div>
    <script>
    (function () {
        var back = document.getElementById('wp-back');
        if (!back) { return; }
        var preview = {{ request()->query('welcome') === 'preview' ? 'true' : 'false' }};
        function close() {
            back.hidden = true;
            document.documentElement.style.overflow = '';
            if (!preview) {
                try { document.cookie = 'slj_welcome=' + @js(\App\Support\Welcome::version()) + '; path=/; max-age=31536000; samesite=lax'; } catch (e) {}
            }
        }
        setTimeout(function () {
            back.hidden = false;
            document.documentElement.style.overflow = 'hidden';
            var x = document.getElementById('wp-x'); if (x) { x.focus(); }
        }, 700);
        document.getElementById('wp-x').addEventListener('click', close);
        back.addEventListener('click', function (e) { if (e.target === back) { close(); } });
        back.querySelectorAll('[data-wp-close]').forEach(function (a) { a.addEventListener('click', close); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !back.hidden) { close(); } });
    })();
    </script>
@endif
