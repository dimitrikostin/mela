<x-layouts.auth title="Восстановление пароля">
    <div class="card">
        @if($sentEmail)
            <h1>Проверьте почту</h1>
            <div class="alert alert-ok">Если адрес <b>{{ $sentEmail }}</b> зарегистрирован, мы отправили на него ссылку для смены пароля. Письмо может прийти в течение пары минут. Проверьте и папку «Спам».</div>

            @if($limitReached)
                <p class="muted">Вы исчерпали лимит: 5 запросов в час. Новую ссылку можно будет запросить примерно через {{ max(1, $limitMinutes) }} мин.</p>
            @else
                <p class="muted" id="resend-wait" data-seconds="{{ $seconds }}" @if($seconds <= 0) hidden @endif>Не получили ссылку? Новую можно запросить через <b id="resend-timer">{{ sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60) }}</b></p>
                <p id="resend-ready" @if($seconds > 0) hidden @endif>
                    <span class="muted">Не получили ссылку?</span>
                    <a class="btn btn-primary btn-sm" href="{{ route('password.request', ['again' => 1]) }}">Запросить ссылку снова</a>
                </p>
                <p class="muted small">Осталось запросов в этот час: {{ $left }} из 5.</p>
                <script>
                (function () {
                    var wait = document.getElementById('resend-wait');
                    var s = parseInt(wait.getAttribute('data-seconds'), 10) || 0;
                    if (s <= 0) return;
                    var out = document.getElementById('resend-timer'), ready = document.getElementById('resend-ready');
                    var end = Date.now() + s * 1000;
                    (function tick() {
                        var left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
                        out.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
                        if (left <= 0) { wait.hidden = true; ready.hidden = false; return; }
                        setTimeout(tick, 250);
                    })();
                })();
                </script>
            @endif
        @else
            <h1>Забыли пароль?</h1>
            <p class="muted">Укажите email, с которым регистрировались. Мы пришлём ссылку для создания нового пароля.</p>
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" class="input" value="{{ $prefill ?? old('email') }}" autocomplete="email" autofocus required>
                    @error('email')<p class="err">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary" type="submit">Отправить ссылку</button>
            </form>
        @endif
        <p class="muted small" style="margin-top:16px"><a href="{{ route('login') }}">Вернуться ко входу</a></p>
    </div>
</x-layouts.auth>
