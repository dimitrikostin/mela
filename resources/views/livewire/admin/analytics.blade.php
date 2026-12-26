<div>
    @include('admin._nav', ['active' => 'analytics'])
    <h1>Аналитика@if($company) · {{ $company->name }}@endif</h1>

    <livewire:admin.online-now />

    <div class="card" style="margin-bottom:18px">
        <div class="actions" style="margin-bottom:14px">
            <button type="button" class="btn btn-ghost btn-sm" wire:click="preset('7')">7 дней</button>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="preset('30')">30 дней</button>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="preset('90')">90 дней</button>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="preset('year')">Этот год</button>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="preset('all')">Всё время</button>
        </div>
        <div class="row">
            <div class="field">
                <label for="from">С даты</label>
                <input id="from" type="date" class="input" wire:model.live="from">
                @error('from')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="to">По дату</label>
                <input id="to" type="date" class="input" wire:model.live="to">
                @error('to')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="group">Графики</label>
                <select id="group" class="input" wire:model.live="group">
                    <option value="day">По дням</option>
                    <option value="week">По неделям</option>
                    <option value="month">По месяцам</option>
                </select>
                @error('group')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="companyId">Компания</label>
                <select id="companyId" class="input" wire:model.live="companyId">
                    <option value="">Весь сайт</option>
                    @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }} · ИНН {{ $c->inn }}</option>@endforeach
                </select>
            </div>
        </div>
        @if($forced)<p class="muted small" style="margin:0">Период слишком длинный — графики показаны по месяцам.</p>@endif
    </div>

    @php
        $names = [
            'visits' => 'Визиты', 'unique' => 'Уникальные посетители', 'users' => 'Пользователи (вошли в аккаунт)',
            'views' => 'Просмотры вакансий', 'clicks' => 'Переходы к работодателю',
            'placements' => 'Размещения вакансий', 'registrations' => 'Регистрации компаний',
            'revenue' => 'Выручка (оплаты − возвраты)',
        ];
        $m = $summary['money'];
    @endphp

    @if($company)
        <div class="alert alert-warn small">Показаны данные только по компании «{{ $company->name }}». Визиты — это входы под аккаунтом компании: анонимных посетителей к компании привязать нельзя. Просмотры и переходы — по всем её вакансиям, включая удалённые.</div>
    @endif

    <h3 class="muted" style="margin:18px 0 10px">Посещения {{ $company ? 'аккаунта компании' : 'сайта' }}</h3>
    <div class="grid grid-4">
        <div class="card stat"><b>{{ $summary['visits'] }}</b><span>визитов (повторные тоже)</span></div>
        <div class="card stat"><b>{{ $summary['unique'] }}</b><span>уникальных посетителей (браузеров)</span></div>
        <div class="card stat"><b>{{ $summary['users'] }}</b><span>вошли в аккаунт</span></div>
        <div class="card stat"><b>{{ $summary['pages'] }}</b><span>просмотров страниц</span></div>
    </div>

    <h3 class="muted" style="margin:24px 0 10px">Вакансии{{ $company ? '' : ' и компании' }}</h3>
    <div class="grid grid-4">
        <div class="card stat"><b>{{ $summary['views'] }}</b><span>просмотров страниц вакансий</span></div>
        <div class="card stat"><b>{{ $summary['viewers'] }}</b><span>разных посетителей смотрели вакансии</span></div>
        <div class="card stat"><b>{{ $summary['clicks'] }}</b><span>переходов к работодателю</span></div>
        <div class="card stat"><b>{{ $summary['placements'] }}</b><span>размещений вакансий</span></div>
        @unless($company)<div class="card stat"><b>{{ $summary['registrations'] }}</b><span>новых компаний</span></div>@endunless
    </div>

    <h3 class="muted" style="margin:24px 0 10px">Финансы</h3>
    <div class="grid grid-4">
        <div class="card stat"><b>{{ \App\Support\Money::format($m['net']) }}</b><span>выручка (оплаты − возвраты)</span></div>
        <div class="card stat"><b>{{ \App\Support\Money::format($m['pending']) }}</b><span>из неё в ожидании</span></div>
        <div class="card stat"><b>{{ \App\Support\Money::format($m['refunded']) }}</b><span>возвращено</span></div>
        <div class="card stat"><b>{{ $m['count'] }}</b><span>оплат</span></div>
    </div>

    <p class="muted small" style="margin-top:14px">
        Новых посетителей в визитах: {{ $summary['new'] }}, вернувшихся: {{ $summary['visits'] - $summary['new'] }}.
        «Уникальный посетитель» — один браузер за выбранный период, сколько бы раз он ни заходил. «Визит» — серия просмотров с паузой не дольше 30 минут.
        «Просмотры страниц вакансий» — сколько раз открывали вакансии (один браузер считается раз в час на вакансию), «разных посетителей» — сколько браузеров их смотрело.
        Админы, боты и собственные просмотры компаний не учитываются.
    </p>

    <div style="margin-top:24px"></div>
    @include('partials.bar-chart', ['series' => $series, 'keys' => ['visits', 'unique', 'users'], 'names' => $names, 'title' => 'Посещения', 'effectiveGroup' => $effectiveGroup])
    @include('partials.bar-chart', ['series' => $series, 'keys' => ['views', 'clicks'], 'names' => $names, 'title' => 'Вакансии: просмотры и переходы', 'effectiveGroup' => $effectiveGroup])
    @include('partials.bar-chart', ['series' => $series, 'keys' => $company ? ['placements'] : ['placements', 'registrations'], 'names' => $names, 'title' => $company ? 'Размещения вакансий' : 'Размещения вакансий и регистрации компаний', 'effectiveGroup' => $effectiveGroup])
    @include('partials.bar-chart', ['series' => $series, 'keys' => ['revenue'], 'names' => $names, 'title' => 'Выручка', 'money' => ['revenue'], 'effectiveGroup' => $effectiveGroup])

    @if($company)
        <div class="card table-wrap" style="margin-bottom:18px">
            <h3>Вакансии компании за период</h3>
            <table>
                <thead><tr><th>Вакансия</th><th>Статус</th><th>Просмотры</th><th>Разных посетителей</th><th>Переходы</th></tr></thead>
                <tbody>
                @forelse($vacancies as $v)
                    <tr wire:key="v{{ $v->id }}">
                        <td>{{ $v->title }}@if($v->deleted_at) <span class="badge badge-muted">в корзине</span>@endif
                            @if($v->published_at)<div class="muted small">опубликована {{ $v->published_at->format('d.m.Y') }}</div>@endif</td>
                        <td>{{ \App\Models\Vacancy::STATUSES[$v->status] ?? $v->status }}</td>
                        <td>{{ $v->views }}</td><td>{{ $v->viewers }}</td><td>{{ $v->clicks }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">У компании пока нет вакансий.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div class="card table-wrap">
        <h3>Данные {{ ['day' => 'по дням', 'week' => 'по неделям', 'month' => 'по месяцам'][$effectiveGroup] }}</h3>
        <table>
            <thead><tr>
                <th>{{ ['day' => 'День', 'week' => 'Неделя', 'month' => 'Месяц'][$effectiveGroup] }}</th><th>Визиты</th><th>Уникальные</th><th>Вошли в аккаунт</th>
                <th>Просм. вакансий</th><th>Переходы</th><th>Размещения</th>@unless($company)<th>Регистрации</th>@endunless<th>Выручка</th>
            </tr></thead>
            <tbody>
            @foreach(array_reverse($series, true) as $key => $r)
                <tr wire:key="a{{ $key }}">
                    <td>{{ $effectiveGroup === 'day' ? $key : $r['label'] }}</td><td>{{ $r['visits'] }}</td><td>{{ $r['unique'] }}</td><td>{{ $r['users'] }}</td>
                    <td>{{ $r['views'] }}</td><td>{{ $r['clicks'] }}</td><td>{{ $r['placements'] }}</td>@unless($company)<td>{{ $r['registrations'] }}</td>@endunless
                    <td>{{ \App\Support\Money::format($r['revenue']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
