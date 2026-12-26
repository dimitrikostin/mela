<div>
    @include('admin._nav', ['active' => 'mail-domains'])
    <h1>Почтовые домены</h1>
    <p class="muted">Эти списки заменяют настройки в файлах: правьте их здесь, перезапускать сайт не нужно. По одной записи в строке, регистр не важен, «@» и «https://» можно не убирать.</p>
    @include('partials.flash')

    <form wire:submit="save" class="grid grid-2" style="align-items:start">
        <div class="card">
            <h3 style="margin-top:0">Российская почта</h3>
            <p class="muted small">Заказчики и исполнители регистрируются только с такой почтой. Компаниям домен почты не важен: их проверяют по ИНН.</p>
            <div class="field">
                <label for="md-t">Зоны</label>
                <textarea id="md-t" class="input" rows="4" wire:model="tlds" spellcheck="false" placeholder="ru"></textarea>
                <p class="muted small">Любой адрес в этой зоне считается российским: ru, su, рф.</p>
                @error('tlds')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="md-d">Отдельные домены вне этих зон</label>
                <textarea id="md-d" class="input" rows="4" wire:model="domains" spellcheck="false" placeholder="yandex.com"></textarea>
                <p class="muted small">Российские сервисы не в зоне .ru. Поддомены подходят тоже.</p>
                @error('domains')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <div class="card">
                <h3 style="margin-top:0">Запрещённые домены</h3>
                <p class="muted small">«Двойники» известных сервисов, где почты на самом деле нет: gmail.ru и подобные. Регистрация с такой почтой невозможна для всех, включая компании, и подтверждение сайтом это не меняет.</p>
                <div class="field" style="margin-bottom:0">
                    <textarea id="md-b" class="input" rows="7" wire:model="blocked" spellcheck="false" aria-label="Запрещённые домены" placeholder="gmail.ru"></textarea>
                    @error('blocked')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="card" style="margin-top:16px">
                <h3 style="margin-top:0">Почта общего пользования</h3>
                <p class="muted small">Gmail, Mail.ru, Yandex и подобные. Адрес на них в карточке компании не считается рабочим и не подтверждает компанию, даже если тот же домен указан как её сайт (почта @gmail.com и сайт gmail.com). Регистрацию это не блокирует.</p>
                <div class="field" style="margin-bottom:0">
                    <textarea id="md-s" class="input" rows="9" wire:model="shared" spellcheck="false" aria-label="Почта общего пользования" placeholder="gmail.com"></textarea>
                    @error('shared')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div style="grid-column:1/-1;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="save">Сохранить</button>
            @if($custom)
                <button class="btn btn-ghost" type="button" wire:click="resetDefaults" data-confirm="Вернуть все четыре списка к значениям по умолчанию? Ваши правки пропадут.">Вернуть значения по умолчанию</button>
            @else
                <span class="muted small">Сейчас действуют значения по умолчанию.</span>
            @endif
        </div>
    </form>

    <div class="card" style="margin-top:20px;max-width:720px">
        <h3 style="margin-top:0">Проверить адрес</h3>
        <input class="input" type="email" placeholder="name@example.com" wire:model="check" wire:keydown.enter="$refresh" enterkeyhint="search" aria-label="Адрес для проверки">
        <p class="muted small">Введите адрес и нажмите Enter. Проверяются сохранённые списки.</p>
        @if($result)
            <ul style="margin:8px 0 0;padding-left:18px">
                <li>Домен: <b>{{ $result['domain'] }}</b></li>
                <li>Российская почта: <b>{{ $result['ru'] ? 'да' : 'нет' }}</b></li>
                <li>Запрещённый домен: <b>{{ $result['blocked'] ? 'да, регистрация невозможна' : 'нет' }}</b></li>
                <li>Почта общего пользования: <b>{{ $result['public'] ? 'да, компанию не подтверждает' : 'нет' }}</b></li>
            </ul>
        @endif
    </div>
</div>
