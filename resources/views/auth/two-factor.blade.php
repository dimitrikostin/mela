<x-layouts.auth title="Код для входа">
    <div class="card">
        <h1>Подтвердите вход</h1>
        <p class="muted">Мы отправили 4-значный код на {{ $email }}. Он действует 10 минут.</p>

        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

        <form method="POST" action="{{ route('two-factor.verify') }}">
            @csrf
            <div class="field">
                <label for="code">Код из письма</label>
                <input id="code" name="code" class="input" inputmode="numeric" autocomplete="one-time-code" maxlength="4" pattern="[0-9]{4}" autofocus style="font-size:1.6rem;letter-spacing:.5em;text-align:center;max-width:12rem">
                @error('code')<p class="err">{{ $message }}</p>@enderror
            </div>
            <label class="check"><input type="checkbox" name="trust" value="1" @checked($trust)> Доверять этому браузеру 30 дней</label>
            <button class="btn btn-primary" type="submit">Войти</button>
        </form>

        <form method="POST" action="{{ route('two-factor.resend') }}" style="margin-top:14px">
            @csrf
            <button class="btn btn-ghost btn-sm" type="submit" @disabled($wait > 0)>Отправить код ещё раз@if($wait > 0) (через {{ $wait }} с)@endif</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" style="margin-top:10px">
            @csrf
            <button class="btn btn-ghost btn-sm" type="submit">Выйти</button>
        </form>
    </div>
</x-layouts.auth>
