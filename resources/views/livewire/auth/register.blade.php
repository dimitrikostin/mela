<div class="auth panel">
    <h1>Регистрация</h1>
    <form wire:submit="register">
        <div class="field">
            <label class="label" for="name">Имя</label>
            <input id="name" class="input" wire:model="name" autocomplete="name" autofocus>
            @error('name') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="email">Email</label>
            <input id="email" type="email" class="input" wire:model="email" autocomplete="email">
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="phone">Телефон <span class="muted">(необязательно)</span></label>
            <input id="phone" class="input" wire:model="phone" inputmode="tel" placeholder="+7 900 000-00-00">
            @error('phone') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="password">Пароль</label>
            <input id="password" type="password" class="input" wire:model="password" autocomplete="new-password">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label class="label" for="password_confirmation">Повторите пароль</label>
            <input id="password_confirmation" type="password" class="input" wire:model="password_confirmation" autocomplete="new-password">
        </div>
        <button class="btn btn-primary btn-block btn-lg" wire:loading.attr="disabled">Создать аккаунт</button>
    </form>
    <p class="muted" style="margin-top: 16px; text-align: center">
        Уже есть аккаунт? <a href="{{ route('login') }}" style="color: var(--primary)">Войти</a>
    </p>
</div>
