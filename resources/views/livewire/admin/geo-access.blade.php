<div>
    @include('admin._nav', ['active' => 'geo'])
    <h1>Страны и IP</h1>
    @include('partials.flash')
    <p class="muted small">Посетителей из других стран можно отправлять на другой адрес. Администраторы, страницы входа и админки, платёжные уведомления и поисковые роботы не перенаправляются.</p>

    <div class="card" style="max-width:640px">
        <label class="switch"><input type="checkbox" role="switch" wire:model.live="enabled"><i></i><span>Перенаправлять посетителей не из разрешённых стран</span><em>{{ $enabled ? 'включено' : 'выключено' }} · применится после «Сохранить»</em></label>
        <x-input label="Разрешённые страны (код из двух букв)" name="allowed" wire:model="allowed" placeholder="RU" hint="Один код или несколько через запятую: RU, BY, KZ. Это коды ISO: для Великобритании GB (не UK)." />
        <x-input label="Куда отправлять остальных" name="url" type="url" wire:model="url" placeholder="https://example.com/" />
        <label class="check" style="display:block;margin:12px 0"><input type="checkbox" wire:model="unknown"> <span>Отправлять и тех, чью страну определить не удалось</span></label>
        <p class="muted small" style="margin-top:0">
            Страна берётся из заголовка CDN/прокси (<code>CF-IPCountry</code>, <code>X-Country-Code</code>), если он есть, иначе из DaData.
            DaData определяет только российские адреса, а для зарубежных ответа нет: без заголовка CDN такие посетители попадают в «страну не определена».
            Поэтому, чтобы перенаправлять зарубежных посетителей, отметьте этот пункт; цена — российские адреса, которых нет в базе DaData, тоже уйдут по ссылке.
            @unless($ipCity)<br><b>Сейчас определение по IP выключено (IP_CITY), поэтому страна доступна только из заголовка CDN.</b>@endunless
        </p>
        <button type="button" class="btn btn-primary" wire:click="save">Сохранить</button>
    </div>

    <h2 style="margin-top:28px">Исключения по IP: свой город</h2>
    <p class="muted small">Для указанного IP сайт всегда показывает выбранный город, независимо от определения по IP, cookie и города в профиле. Удобно, если вы заходите с разных адресов или проверяете другие города и регионы (в том числе с localhost: 127.0.0.1). Такие записи не удаляются автоматически.@unless($ipCity)<br><b>Определение по IP выключено (IP_CITY), исключения не действуют.</b>@endunless</p>
    <div class="card" style="max-width:640px;margin-bottom:14px">
        <x-input label="IP-адрес" name="ovIp" wire:model="ovIp" placeholder="127.0.0.1" hint="Подставлен адрес, с которого вы сейчас открыли админку." />
        <div class="field" style="position:relative">
            <label for="ovQuery">Город</label>
            <input id="ovQuery" class="input" type="text" autocomplete="off" wire:key="search-geo-access" wire:model.live.debounce.400ms="ovQuery" placeholder="Начните вводить название">
            @error('ovQuery')<div class="error">{{ $message }}</div>@enderror
            @if($matches->isNotEmpty())
                <div class="card" style="padding:6px;margin-top:4px">
                    @foreach($matches as $m)
                        <button type="button" class="btn btn-ghost btn-sm" style="display:block;width:100%;text-align:left" wire:click="pickCity('{{ $m->id }}')">{{ $m->name }} <span class="muted small">{{ $m->region?->name }}</span></button>
                    @endforeach
                </div>
            @endif
        </div>
        <x-input label="Заметка (необязательно)" name="ovNote" wire:model="ovNote" placeholder="Мой домашний IP" />
        <button type="button" class="btn btn-primary" wire:click="addOverride">Добавить исключение</button>
    </div>
    @if($overrides->isNotEmpty())
        <div class="table-wrap" style="max-width:640px"><table>
            <thead><tr><th>IP</th><th>Город</th><th>Заметка</th><th></th></tr></thead>
            <tbody>
            @foreach($overrides as $o)
                <tr wire:key="o{{ $o->ip }}">
                    <td><b>{{ $o->ip }}</b></td>
                    <td>{{ $o->forcedCity?->name ?? '—' }} <span class="muted small">{{ $o->forcedCity?->region?->name }}</span></td>
                    <td class="small">{{ $o->note ?? '—' }}</td>
                    <td class="right"><button type="button" class="btn btn-ghost btn-sm" wire:click="removeOverride('{{ $o->ip }}')" data-confirm="Снять исключение для {{ $o->ip }}?">Снять</button></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif

    <p class="muted small" style="margin-top:14px">Перенаправлено сегодня: {{ $today }}, вчера: {{ $yesterday }} (счётчик может обнуляться при очистке кэша).</p>
</div>
