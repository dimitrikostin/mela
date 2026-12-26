<x-layouts.app title="Подтверждение email">
    <div class="card form-narrow">
        <h1>Подтвердите email</h1>
        <p>Мы отправили письмо со ссылкой на <b>{{ auth()->user()->email }}</b>. Перейдите по ссылке, чтобы завершить регистрацию. После этого откроется страница входа, а код для входа придёт на почту.</p>
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if(auth()->user()->isCompany())<p class="muted small">После подтверждения email компания попадёт в очередь на проверку администратором.</p>@endif
        <p class="muted small">Письма нет несколько минут? Проверьте папку «Спам» и правильность адреса выше. Если адрес с ошибкой — исправьте его ниже, новую регистрацию делать не нужно.</p>
        @if(config('mail.default') === 'log')
            <div class="alert alert-warn small">Локальный режим: письма пишутся в файл <code>storage/logs/laravel.log</code> — найдите там ссылку подтверждения.</div>
        @endif
        <div class="actions">
            <form method="POST" action="{{ route('verification.send') }}">@csrf
                <button class="btn btn-primary" type="submit">Отправить письмо ещё раз</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn btn-ghost" type="submit">Выйти</button>
            </form>
        </div>

        <details style="margin-top:18px" @if($errors->has('email')) open @endif>
            <summary>Ошиблись в адресе? Изменить почту</summary>
            <form method="POST" action="{{ route('verification.change') }}" style="margin-top:10px">@csrf
                <div class="field">
                    <label for="new-email">Правильный адрес</label>
                    <input id="new-email" class="input" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="ivan@mail.ru">
                    @error('email')<p class="err">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-outline" type="submit">Сохранить и отправить письмо</button>
            </form>
        </details>
    </div>
</x-layouts.app>
