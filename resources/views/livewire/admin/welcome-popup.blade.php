<div>
    @include('admin._nav', ['active' => 'welcome'])
    <h1>Приветственное окно</h1>
    <p class="muted">Всплывающее окно на главной странице при первом визите гостя: например, «Мы запустились, зарегистрируйтесь и будьте среди первых». Показывается один раз в браузере и только тем, кто не вошёл в аккаунт. Пока на сайте мало данных, это способ объяснить, зачем приходить сейчас. Когда понадобится, просто выключите.</p>
    @include('partials.flash')

    <div class="grid grid-2" style="align-items:start">
        <div class="card">
            <form wire:submit="save">
                <label class="switch" style="margin-bottom:14px"><input type="checkbox" role="switch" wire:model.live="enabled"><i></i><span>Показывать окно на главной</span><em>{{ $enabled ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>

                <div class="field"><label for="w-t">Заголовок</label><input id="w-t" class="input" wire:model.live.debounce.400ms="title" maxlength="120" placeholder="Мы запустились!">@error('title')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="w-x">Текст</label><textarea id="w-x" class="input" rows="6" wire:model.live.debounce.400ms="text" maxlength="1500" placeholder="Успейте зарегистрироваться и быть среди первых, кто предложит свои услуги."></textarea>@error('text')<p class="err">{{ $message }}</p>@enderror</div>

                <div class="field">
                    <label for="w-i">Изображение (по центру, над текстом)</label>
                    <input id="w-i" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp">
                    <div wire:loading wire:target="image" class="small muted">Загружается…</div>
                    @error('image')<p class="err">{{ $message }}</p>@enderror
                    <p class="muted small">JPG, PNG или WebP до 4 МБ. Прозрачность PNG не сохраняется: фон станет белым.</p>
                    @if($saved && ! $image)<button type="button" class="btn btn-ghost btn-sm" wire:click="removeImage" data-confirm="Удалить изображение?">Удалить текущее изображение</button>@endif
                </div>

                <div class="grid grid-2">
                    <div class="field"><label for="w-b">Текст кнопки (необязательно)</label><input id="w-b" class="input" wire:model.live.debounce.400ms="btnText" maxlength="40" placeholder="Зарегистрироваться"></div>
                    <div class="field"><label for="w-u">Куда ведёт кнопка</label><input id="w-u" class="input" wire:model.live.debounce.400ms="btnUrl" maxlength="300" placeholder="/register">@error('btnUrl')<p class="err">{{ $message }}</p>@enderror</div>
                </div>

                <label style="display:flex;gap:8px;align-items:center;margin:6px 0 14px"><input type="checkbox" wire:model="reshow"> Показать снова всем, кто уже закрывал окно</label>

                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="save,image">Сохранить</button>
                    <a class="btn btn-outline" href="{{ url('/') }}?welcome=preview" target="_blank" rel="noopener">Посмотреть на сайте</a>
                </div>
            </form>
        </div>

        <div>
            <h3 style="margin-top:0">Так увидит посетитель</h3>
            <div class="wp-preview">
                <x-welcome-card :title="$title" :text="$text" :image="$previewUrl" :btn-text="$btnText" :btn-url="$btnUrl" />
                @if(trim($title) === '' && trim($text) === '' && ! $previewUrl)<p class="muted">Заполните поля слева, и здесь появится предпросмотр.</p>@endif
            </div>
            <p class="muted small" style="margin-top:8px">«Посмотреть на сайте» открывает главную с этим окном, даже если оно выключено или вы его уже закрывали. Сохраните изменения перед просмотром.</p>
        </div>
    </div>
</div>
