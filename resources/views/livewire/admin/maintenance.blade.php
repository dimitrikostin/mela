<div>
    @include('admin._nav', ['active' => 'maintenance'])
    <h1>Технические работы</h1>
    @include('partials.flash')

    <div class="card" style="max-width:720px">
        <p class="muted">Когда режим включён, посетители видят только главную страницу-заглушку, а любые другие ссылки ведут на неё. Администратор, который уже вошёл, и разрешённые IP попадают только в /admin и на страницу входа; публичные страницы им тоже показывают заглушку, чтобы можно было проверить, что видят посетители. Чтобы увидеть сайт целиком, выключите режим.</p>

        <form wire:submit="save">
            <label class="switch"><input type="checkbox" role="switch" wire:model.live="enabled"><i></i><span>Включить режим технических работ</span><em>{{ $enabled ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>

            <div class="field" style="margin-top:14px">
                <label for="until">Когда работы закончатся (по времени сайта, МСК)</label>
                <input id="until" class="input" type="datetime-local" wire:model="until">
                <p class="muted small">Необязательно. Если указать и не отключить показ ниже, посетители увидят это время на заглушке.</p>
                <label class="check" style="margin-top:6px"><input type="checkbox" wire:model="showUntil"> <span>Показывать время окончания посетителям <span class="muted small">— снимите галочку, если работы без срока (например, «сайт в разработке»)</span></span></label>
                @error('until')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="message">Текст на заглушке</label>
                <input id="message" class="input" type="text" wire:model="message" maxlength="300" placeholder="Мы обновляем сайт, чтобы он работал лучше. Возвращайтесь скоро.">
                @error('message')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="m-i">Изображение (по центру, над текстом)</label>
                <input id="m-i" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp">
                <div wire:loading wire:target="image" class="small muted">Загружается…</div>
                @error('image')<p class="err">{{ $message }}</p>@enderror
                <p class="muted small">JPG, PNG или WebP до 4 МБ. Прозрачность PNG не сохраняется: фон станет белым.</p>
                @if($previewUrl)<img src="{{ $previewUrl }}" alt="" style="display:block;max-width:100%;max-height:200px;margin:8px 0;border-radius:10px">@endif
                @if($saved && ! $image)<button type="button" class="btn btn-ghost btn-sm" wire:click="removeImage" data-confirm="Удалить изображение?">Удалить текущее изображение</button>@endif
            </div>

            <div class="field">
                <label for="ips">Разрешённые IP-адреса (по одному в строке)</label>
                <textarea id="ips" class="input" style="min-height:90px" wire:model="ips" placeholder="203.0.113.10&#10;198.51.100.0/24"></textarea>
                <p class="muted small">С этих адресов доступны /admin и вход (а при галочке ниже ещё и весь сайт). Ваш текущий адрес: <b>{{ $myIp }}</b>
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="addMyIp">Добавить мой IP</button></p>
                @error('ips')<p class="err">{{ $message }}</p>@enderror
                <label class="check" style="margin-top:8px"><input type="checkbox" wire:model="ipFull"> <span>Показывать сайт целиком с этих IP <span class="muted small">— для финальной проверки перед снятием заглушки; остальные посетители по-прежнему видят заглушку</span></span></label>
            </div>

            <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="save,image">Сохранить</button>
        </form>
    </div>
</div>
