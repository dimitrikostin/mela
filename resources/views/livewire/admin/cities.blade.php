<div>
    @include('admin._nav', ['active' => 'cities'])
    <h1>Города и регионы</h1>
    @include('partials.flash')

    <div class="card" style="margin-bottom:16px">
        <div class="between" style="gap:16px;flex-wrap:wrap">
            <div>
                <h3 style="margin:0 0 4px">Объявления по всей России</h3>
                <p class="muted small" style="margin:0">@if(\App\Support\SiteSettings::geoAll())<b>Включено:</b> все посетители видят вакансии, услуги и заявки по всей стране, независимо от своего города; переключатели «Рядом / Вся Россия» в списках скрыты.@else<b>Выключено:</b> сначала объявления региона посетителя и удалённые; если рядом мало — вся Россия.@endif</p>
            </div>
            <button type="button" class="btn {{ \App\Support\SiteSettings::geoAll() ? 'btn-outline' : 'btn-primary' }} btn-sm" wire:click="toggleGeoAll">{{ \App\Support\SiteSettings::geoAll() ? 'Выключить' : 'Включить' }}</button>
        </div>
    </div>
    <p class="muted small">Справочник используется в профилях исполнителей, заявках и выборе города. Регионы с одинаковой «зоной» видят объявления друг друга (например, Москва и Московская область).</p>

    <div class="card">
        <h3 style="margin-top:0">Добавить город</h3>
        <div class="row">
            <select class="input" wire:model="newRegion"><option value="">Регион…</option>@foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
            <input class="input" type="text" placeholder="Название города" wire:model="newName" wire:keydown.enter="addCity" maxlength="120">
            <label class="check" style="margin:0"><input type="checkbox" wire:model="newCenter"> <span>Региональный центр</span></label>
            <button type="button" class="btn btn-primary" wire:click="addCity">Добавить</button>
        </div>
        @error('newName')<div class="alert alert-danger" style="margin-top:10px">{{ $message }}</div>@enderror
        @error('newRegion')<div class="alert alert-danger" style="margin-top:10px">{{ $message }}</div>@enderror

        <h4 style="margin:18px 0 8px">Добавить регион</h4>
        <div class="row">
            <input class="input" type="text" placeholder="Название региона" wire:model="newRegionName" maxlength="120">
            <input class="input" type="text" placeholder="Зона (необязательно, латиницей)" wire:model="newRegionZone" maxlength="40">
            <button type="button" class="btn btn-outline" wire:click="addRegion">Добавить регион</button>
        </div>
        @error('newRegionName')<div class="alert alert-danger" style="margin-top:10px">{{ $message }}</div>@enderror
    </div>

    <div class="row" style="margin:18px 0">
        <input class="input" type="search" placeholder="Поиск города" wire:key="search-cities" wire:model.live.debounce.400ms="search">
        <select class="input" wire:model.live="regionFilter"><option value="">Все регионы</option>@foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
        <label class="check" style="margin:0"><input type="checkbox" wire:model.live="autoOnly"> <span>Только добавленные по IP ({{ $autoCount }})</span></label>
    </div>

    <div class="card table-wrap">
        <table>
            <thead><tr><th>Город</th><th>Регион</th><th></th></tr></thead>
            <tbody>
            @forelse($cities as $c)
                <tr wire:key="city{{ $c->id }}">
                    @if($editingId === $c->id)
                        <td>
                            <input class="input" type="text" wire:model="editName" maxlength="120" wire:keydown.enter="saveEdit">
                            <label class="check" style="margin-top:6px"><input type="checkbox" wire:model="editCenter"> <span>Региональный центр</span></label>
                            @error('editName')<p class="err">{{ $message }}</p>@enderror
                            <input class="input" type="text" wire:model="editIn" maxlength="140" style="margin-top:6px" placeholder="{{ \App\Support\CityName::in($editName ?: 'город') }}" aria-label="В городе">
                            <p class="muted small" style="margin:2px 0 0">«В городе» для страницы /rabota/{{ \App\Models\GeoCity::find($editingId)?->slug }}: пусто — как в подсказке.</p>
                            @error('editIn')<p class="err">{{ $message }}</p>@enderror
                        </td>
                        <td><select class="input" wire:model="editRegion">@foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></td>
                        <td class="right" style="white-space:nowrap">
                            <button type="button" class="btn btn-primary btn-sm" wire:click="saveEdit">Сохранить</button>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelEdit">Отмена</button>
                        </td>
                    @else
                        <td>{{ $c->name }}@if($c->is_center) <span class="badge badge-muted">центр</span>@endif @if($c->auto_added_at)<span class="badge badge-muted" title="Добавлен автоматически по ответу DaData {{ $c->auto_added_at->format('d.m.Y H:i') }}">по IP</span>@endif</td>
                        <td class="small">{{ $c->region?->name }}</td>
                        <td class="right" style="white-space:nowrap">
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="startEdit('{{ $c->id }}')">Изменить</button>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="deleteCity('{{ $c->id }}')" data-confirm="Удалить город?">Удалить</button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Ничего не найдено.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $cities->links() }}

    <div class="card" style="margin-top:22px">
        <h3 style="margin-top:0">Город по IP: Россия, регион не распознан</h3>
        <p class="muted small">Ответы DaData по России, для которых не нашёлся регион справочника: добавьте регион или поправьте его название, затем «Пересопоставить адреса». Города России в известных регионах добавляются в справочник сами (отметка «по IP»). Названия сравниваются без учёта регистра, ё/е и дефисов.</p>
        <button type="button" class="btn btn-outline btn-sm" wire:click="rematchIp" wire:loading.attr="disabled" data-confirm="Заново сопоставить все сохранённые адреса со справочником? Запросов к DaData не будет.">Пересопоставить адреса</button>
        @if($missing->isEmpty())
            <p class="muted" style="margin-bottom:0">Всё привязано.</p>
        @else
            <div class="table-wrap" style="margin-top:12px">
                <table>
                    <thead><tr><th>Населённый пункт</th><th>Регион (DaData)</th><th>Страна</th><th class="right">Адресов</th><th>Последний</th></tr></thead>
                    <tbody>
                    @foreach($missing as $m)
                        <tr><td>{{ $m->city ?? '—' }}</td><td class="small">{{ $m->region ?? '—' }}</td><td>{{ $m->country_iso ?? '—' }}</td><td class="right">{{ $m->n }}</td><td class="small">{{ $m->last_at ? \Illuminate\Support\Carbon::parse($m->last_at)->format('d.m.Y H:i') : '' }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card" style="margin-top:22px">
        <h3 style="margin-top:0">Город по IP: другие страны</h3>
        <p class="muted small">Посетители не из России по данным DaData. В справочник городов не добавляются, им предлагается город по умолчанию. Для перенаправления по странам — раздел «Доступ по странам».</p>
        @if($foreign->isEmpty())
            <p class="muted" style="margin-bottom:0">Пока нет.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Страна</th><th>Населённый пункт</th><th>Регион</th><th class="right">Адресов</th><th>Последний</th></tr></thead>
                    <tbody>
                    @foreach($foreign as $m)
                        <tr><td>{{ $m->country_iso }}</td><td>{{ $m->city ?? '—' }}</td><td class="small">{{ $m->region ?? '—' }}</td><td class="right">{{ $m->n }}</td><td class="small">{{ $m->last_at ? \Illuminate\Support\Carbon::parse($m->last_at)->format('d.m.Y H:i') : '' }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
