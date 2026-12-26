<div class="card">
    <h1>Регистрация магазина</h1>
    <p class="muted">Для магазинов и компаний: организаций и ИП. После подтверждения email мы проверим магазин, затем можно публиковать объявления.</p>
    @include('partials.no-commission', ['kind' => 'company'])
    <form wire:submit="register">
        <p class="req-note"><span class="req">*</span> — обязательное поле</p>
        <h3>Контактное лицо</h3>
        <div class="row">
            <x-input req label="Ваше имя" name="name" wire:model.blur="name" autocomplete="name" />
            <x-input req label="Email" name="email" type="email" wire:model.blur="email" autocomplete="email" hint="Если у магазина есть сайт, укажите почту на его домене (например, info@вашсайт.ru)" />
        </div>
        <div class="row">
            <x-input req label="Пароль" name="password" type="password" wire:model.blur="password" autocomplete="new-password" hint="Не менее 8 символов, буквы и цифры" />
            <x-input req label="Повторите пароль" name="password_confirmation" type="password" wire:model.blur="password_confirmation" autocomplete="new-password" />
        </div>

        <h3 style="margin-top:8px">Магазин</h3>
        <x-input req label="Название магазина" name="company_name" wire:model.blur="company_name" />
        <div class="row">
            <x-select req label="Организационная форма" name="company_type_id" wire:model.live="company_type_id">
                <option value="">Выберите…</option>
                @foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
            </x-select>
            <x-select req label="Сфера деятельности" name="industry_id" wire:model.live="industry_id">
                <option value="">Выберите…</option>
                @foreach($industries as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach
            </x-select>
        </div>
        @if($typeOther || $industryOther)
            <div class="row">
                @if($typeOther)<x-input req label="Укажите форму" name="company_type_other" wire:model.blur="company_type_other" maxlength="100" placeholder="Например: товарищество, кооператив, учреждение" />@endif
                @if($industryOther)<x-input req label="Укажите сферу деятельности" name="industry_other" wire:model.blur="industry_other" maxlength="100" placeholder="Например: коворкинг, ателье" />@endif
            </div>
        @endif
        <x-input req label="ИНН" name="inn" wire:model.blur="inn" inputmode="numeric" maxlength="12" hint="10 цифр для организаций, 12 для ИП" />
        <div class="row">
            <x-input label="Город (необязательно)" name="city" wire:model.blur="city" />
            <x-input label="Сайт магазина (необязательно)" name="website" type="text" inputmode="url" wire:model.blur="website" placeholder="example.ru" />
        </div>
        <div class="alert alert-warn small">Если у магазина есть сайт, <b>email для регистрации должен быть на домене этого сайта</b> (например, info@вашсайт.ru). Это ускорит проверку и подтверждение магазина.</div>

        <label class="check"><input type="checkbox" wire:model.live="consent"> <span>Даю согласие на @include('partials.doc', ['key' => 'consent', 'text' => 'обработку персональных данных']) (с @include('partials.doc', ['key' => 'privacy', 'text' => 'политикой конфиденциальности']) ознакомлен)</span></label>
        @error('consent')<p class="err" style="margin-top:-10px">{{ $message }}</p>@enderror
        <label class="check"><input type="checkbox" wire:model.live="consentPublic"> <span>Даю @include('partials.doc', ['key' => 'distribution', 'text' => 'согласие на распространение персональных данных']) (имя контактного лица на странице магазина)</span></label>
        @error('consentPublic')<p class="err" style="margin-top:-10px">{{ $message }}</p>@enderror
        <label class="check"><input type="checkbox" wire:model.live="mailing"> <span>Хочу получать письма с предложениями платформы: скидки, новости (@include('partials.doc', ['key' => 'mailing', 'text' => 'согласие на рассылку']); необязательно, отказаться можно в любой момент)</span></label>
        <label class="check"><input type="checkbox" wire:model.live="agree"> <span>Принимаю @include('partials.doc', ['key' => 'terms', 'text' => 'пользовательское соглашение']), @include('partials.doc', ['key' => 'offer', 'text' => 'оферту на размещение объявлений']) и @include('partials.doc', ['key' => 'listing_rules', 'text' => 'правила размещения'])</span></label>
        @error('agree')<p class="err" style="margin-top:-10px">{{ $message }}</p>@enderror

        <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Зарегистрироваться</button>
    </form>
    <p class="muted small" style="margin-top:16px">Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a></p>
</div>
