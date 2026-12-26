<div class="card">
    <h1>Вход</h1>
    <form wire:submit="login">
        <x-input label="Email" name="email" type="email" wire:model.blur="email" autocomplete="email" />
        <x-input label="Пароль" name="password" type="password" wire:model="password" autocomplete="current-password" />
        @unless($remembered)
            <label class="check"><input type="checkbox" wire:model="remember"> Запомнить меня</label>
        @endunless
        @unless($trusted)
            <label class="check"><input type="checkbox" wire:model="trust"> Доверять этому браузеру 30 дней (не запрашивать код из письма)</label>
        @endunless
        <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Войти</button>
    </form>
    <p class="muted small" style="margin-top:16px"><a href="{{ route('password.request') }}">Забыли пароль?</a></p>
    <p class="muted small">Нет аккаунта? <a href="{{ route('register') }}">Зарегистрироваться</a></p>
</div>
