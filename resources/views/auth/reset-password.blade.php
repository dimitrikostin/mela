<x-layouts.auth title="Новый пароль">
    <div class="card">
        <h1>Новый пароль</h1>
        <p class="muted">Минимум 8 символов, с буквами и цифрами. После сохранения войдите: код придёт на почту.</p>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email', $email) }}" autocomplete="email" required>
                @error('email')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password">Новый пароль</label>
                <div class="pw-wrap"><input id="password" name="password" type="password" class="input pw-input" autocomplete="new-password" required autofocus><x-pw-eye for="password" /></div>
                @error('password')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Повторите пароль</label>
                <div class="pw-wrap"><input id="password_confirmation" name="password_confirmation" type="password" class="input pw-input" autocomplete="new-password" required><x-pw-eye for="password_confirmation" /></div>
            </div>
            <button class="btn btn-primary" type="submit">Сохранить пароль</button>
        </form>
    </div>
</x-layouts.auth>
