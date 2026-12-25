<div class="auth panel">
    <h1>Вход</h1>
    <form wire:submit="login">
        <div class="field">
            <label class="label" for="email">Email</label>
            <input id="email" type="email" class="input" wire:model="email" autocomplete="email" autofocus>
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="password">Пароль</label>
            <input id="password" type="password" class="input" wire:model="password" autocomplete="current-password">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="check"><input type="checkbox" wire:model="remember"> Запомнить меня</label>
        </div>
        <button class="btn btn-primary btn-block btn-lg" wire:loading.attr="disabled">Войти</button>
    </form>
    <p class="muted" style="margin-top: 16px; text-align: center">
        Нет аккаунта? <a href="{{ route('register') }}" style="color: var(--primary)">Зарегистрироваться</a>
    </p>
</div>
