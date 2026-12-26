<div class="card">
    <h1>Регистрация частного лица</h1>
    <p class="muted">Для собственников и тех, кто ищет жильё или помещение. Магазиным — <a href="{{ route('register.company') }}">регистрация магазина</a>.</p>
    @include('partials.no-commission', ['kind' => 'person'])

    <div class="alert alert-info small">Регистрация доступна только с <b>российской почтой</b> (адрес в зоне .ru, .рф или .su).</div>

    <form wire:submit="register">
        <p class="req-note"><span class="req">*</span> — обязательное поле</p>
        <h3>Аккаунт</h3>
        <div class="row">
            <x-input req label="Ваше имя" name="name" wire:model.blur="name" autocomplete="name" />
            <x-input req label="Email" name="email" type="email" wire:model.blur="email" autocomplete="email" />
        </div>
        <div class="row">
            <x-input req label="Пароль" name="password" type="password" wire:model.blur="password" autocomplete="new-password" hint="Не менее 8 символов, буквы и цифры" />
            <x-input req label="Повторите пароль" name="password_confirmation" type="password" wire:model.blur="password_confirmation" autocomplete="new-password" />
        </div>

        <label class="check"><input type="checkbox" wire:model.live="consent"> <span>Даю согласие на @include('partials.doc', ['key' => 'consent', 'text' => 'обработку персональных данных']) (с @include('partials.doc', ['key' => 'privacy', 'text' => 'политикой конфиденциальности']) ознакомлен)</span></label>
        @error('consent')<p class="err" style="margin-top:-10px">{{ $message }}</p>@enderror
        <label class="check"><input type="checkbox" wire:model.live="mailing"> <span>Хочу получать письма с предложениями платформы: скидки, новости (@include('partials.doc', ['key' => 'mailing', 'text' => 'согласие на рассылку']); необязательно, отказаться можно в любой момент)</span></label>
        <label class="check"><input type="checkbox" wire:model.live="agree"> <span>Принимаю @include('partials.doc', ['key' => 'terms', 'text' => 'пользовательское соглашение']) и @include('partials.doc', ['key' => 'safety', 'text' => 'правила безопасного общения'])</span></label>
        @error('agree')<p class="err" style="margin-top:-10px">{{ $message }}</p>@enderror

        <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Зарегистрироваться</button>
    </form>
    <p class="muted small" style="margin-top:16px">Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a> · <a href="{{ route('register') }}">Другой тип аккаунта</a></p>
</div>
