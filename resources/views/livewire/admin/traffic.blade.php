<div>
    @include('admin._nav', ['active' => 'traffic'])
    <h1>Трафик</h1>
    <p class="muted small">Откуда приходят посетители. Город и регион определяются по IP-адресу при первом визите; сам адрес в статистике не хранится. <b>Новый</b> посетитель — первый визит с этого браузера, <b>повторный</b> — браузер уже заходил раньше. Администраторы не учитываются. Боты, скрипты и подозрительные клиенты (по User-Agent и заголовкам запроса) в статистику посетителей не попадают — они на вкладке «Боты и скрипты». <b>Только люди</b> — визиты, где браузер выполнил скрипт страницы: так отсекаются загрузчики, которые притворяются браузером. Устройство сохраняется обезличенно: тип, семейство браузера и системы, без версий и полной строки User-Agent.</p>

    <livewire:admin.traffic-live />

    <h2>Статистика за период</h2>
    <div class="card" style="margin-bottom:16px">
        <div class="row" style="align-items:flex-end">
            <div class="field"><label for="tf">С</label><input id="tf" type="date" class="input" wire:model.live="from"></div>
            <div class="field"><label for="tt">По</label><input id="tt" type="date" class="input" wire:model.live="to"></div>
            <div class="field"><label for="tw">Посетители</label>
                <select id="tw" class="input" wire:model.live="who"><option value="all">Все</option><option value="new">Только новые</option><option value="returning">Только повторные</option></select>
            </div>
            <div class="field"><label for="tr">Учитывать</label>
                <select id="tr" class="input" wire:model.live="real"><option value="people">Только людей (подтверждено браузером)</option><option value="all">Все визиты из браузеров</option></select>
            </div>
            <div class="actions" style="padding-bottom:6px">
                <button type="button" class="btn btn-ghost btn-sm" wire:click="preset(7)">7 дней</button>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="preset(30)">30 дней</button>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="preset(90)">90 дней</button>
            </div>
        </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:16px">
        <div class="card stat"><b>{{ number_format((int) $totals->visits, 0, '', ' ') }}</b><span>визитов</span></div>
        <div class="card stat"><b>{{ number_format((int) $totals->visitors, 0, '', ' ') }}</b><span>уникальных посетителей</span></div>
        <div class="card stat"><b>{{ number_format((int) $totals->new_visits, 0, '', ' ') }}</b><span>новых</span></div>
        <div class="card stat"><b>{{ number_format((int) $totals->return_visits, 0, '', ' ') }}</b><span>повторных визитов</span></div>
    </div>
    <p class="muted small" style="margin-top:-6px">За период: не подтверждено браузером — {{ number_format($unconfirmed, 0, '', ' ') }} визитов; ботов, скриптов и подозрительных клиентов — {{ number_format((int) $botTotals->agents, 0, '', ' ') }} (IP: {{ number_format((int) $botTotals->ips, 0, '', ' ') }}, запросов: {{ number_format((int) $botTotals->hits, 0, '', ' ') }}). Визиты до появления проверки видны только в режиме «Все визиты из браузеров».</p>

    <div class="actions" style="margin-bottom:12px">
        <button type="button" class="btn btn-sm {{ $tab === 'cities' ? 'btn-primary' : 'btn-ghost' }}" wire:click="$set('tab','cities')">По городам (IP)</button>
        <button type="button" class="btn btn-sm {{ $tab === 'regions' ? 'btn-primary' : 'btn-ghost' }}" wire:click="$set('tab','regions')">По регионам</button>
        <button type="button" class="btn btn-sm {{ $tab === 'chosen' ? 'btn-primary' : 'btn-ghost' }}" wire:click="$set('tab','chosen')">По указанным городам</button>
        <button type="button" class="btn btn-sm {{ $tab === 'devices' ? 'btn-primary' : 'btn-ghost' }}" wire:click="$set('tab','devices')">Устройства</button>
        <button type="button" class="btn btn-sm {{ $tab === 'visits' ? 'btn-primary' : 'btn-ghost' }}" wire:click="$set('tab','visits')">Последние визиты</button>
        <button type="button" class="btn btn-sm {{ $tab === 'bots' ? 'btn-primary' : 'btn-ghost' }}" wire:click="$set('tab','bots')">Боты и скрипты</button>
    </div>

    @if($tab === 'visits')
        <div class="table-wrap"><table>
            <thead><tr><th>Время</th><th>Город по IP</th><th>Указан</th><th>Регион</th><th>Посетитель</th><th>Устройство</th><th>Страница входа</th><th>Откуда</th><th>Просмотров</th><th>Аккаунт</th></tr></thead>
            <tbody>
            @forelse($recent as $v)
                <tr wire:key="v{{ $v->id }}">
                    <td>{{ $v->started_at->format('d.m.Y H:i') }}</td>
                    <td>{{ $v->city ?? 'не определён' }}</td>
                    <td>{{ $v->city_chosen ?? '—' }}</td>
                    <td>{{ $v->region ?? '—' }}</td>
                    <td><span class="badge {{ $v->is_new ? 'badge-ok' : 'badge-muted' }}">{{ $v->is_new ? 'новый' : 'повторный' }}</span></td>
                    <td class="small">@if($v->device){{ \App\Support\UserAgent::DEVICES[$v->device] ?? $v->device }}@if($v->vendor && $v->vendor !== 'Компьютер') · {{ $v->vendor }}@endif · {{ $v->os }} · {{ $v->browser }}@else — @endif @if($v->js_ok === false)<span class="badge badge-muted" title="Браузер не выполнил скрипт страницы">не подтверждён</span>@endif</td>
                    <td class="small">{{ $v->landing_path }}</td>
                    <td class="small">{{ $v->referer_host ?? 'прямой заход' }}</td>
                    <td>{{ $v->pages }}</td>
                    <td class="small">{{ $v->user?->email ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="muted" style="text-align:center">За выбранный период визитов нет.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    @elseif($tab === 'devices')
        <div class="row" style="align-items:flex-end;margin-bottom:10px">
            <div class="field"><label for="dc">Город по IP</label>
                <select id="dc" class="input" wire:model.live="devCity">
                    <option value="">Все города</option>
                    <option value="-">Не определён</option>
                    @foreach($devCities as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                    @if($devCity !== '' && $devCity !== '-' && ! in_array($devCity, $devCities, true))<option value="{{ $devCity }}">{{ $devCity }}</option>@endif
                </select>
            </div>
        </div>
        <div class="grid grid-2">
            @foreach($devices as $label => $list)
                <div class="card">
                    <h3 style="margin-top:0">{{ $label }}</h3>
                    <div class="table-wrap"><table>
                        <thead><tr><th></th><th>Визитов</th><th>Посетителей</th><th>Доля</th></tr></thead>
                        <tbody>
                        @php $__sum = max(1, (int) $list->sum('visits')); @endphp
                        @forelse($list as $r)
                            <tr wire:key="d{{ $label }}{{ $loop->index }}"><td><b>{{ $r->place }}</b></td><td>{{ $r->visits }}</td><td>{{ $r->visitors }}</td><td>{{ number_format($r->visits * 100 / $__sum, 1, ',', '') }}%</td></tr>
                        @empty
                            <tr><td colspan="4" class="muted" style="text-align:center">Нет данных.</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
            @endforeach
        </div>
        <p class="muted small">У визитов до обновления устройство не записывалось — они в строке «Не известно». Производитель — только марка, без модели. Chrome на Android скрывает модель в User-Agent и сообщает её отдельно уже после первой страницы, поэтому у части визитов с Android марка может остаться неопределённой (если посетитель сразу ушёл или браузер не передаёт модель).</p>
    @elseif($tab === 'bots')
        <div class="grid grid-4" style="margin-bottom:12px">
            <div class="card stat"><b>{{ (int) $botTotals->bots }}</b><span>ботов (поиск, превью ссылок, SEO)</span></div>
            <div class="card stat"><b>{{ (int) $botTotals->scripts }}</b><span>скриптов и сканеров</span></div>
            <div class="card stat"><b>{{ (int) $botTotals->suspicious }}</b><span>подозрительных «браузеров»</span></div>
            <div class="card stat"><b>{{ (int) $botTotals->new_ua }}</b><span>новых User-Agent</span></div>
        </div>
        <div class="row" style="align-items:flex-end;margin-bottom:10px">
            <div class="field"><label for="bk">Тип</label>
                <select id="bk" class="input" wire:model.live="botKind"><option value="all">Все</option><option value="bot">Боты</option><option value="script">Скрипты</option><option value="suspicious">Подозрительные</option></select>
            </div>
            <div class="field" style="flex:1"><label for="bq">Поиск по IP, User-Agent, имени</label><input id="bq" class="input" wire:model.live.debounce.400ms="botQ" placeholder="например 45.  или  python"></div>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th>Последний запрос</th><th>Тип</th><th>IP</th><th>Страна / город</th><th>User-Agent</th><th>Запросов</th><th>Последний адрес</th><th>Впервые</th></tr></thead>
            <tbody>
            @forelse($bots as $b)
                <tr wire:key="b{{ $b->id }}">
                    <td class="small">{{ $b->last_seen_at->format('d.m.Y H:i') }}</td>
                    <td><span class="badge {{ $b->kind === 'bot' ? 'badge-muted' : 'badge-warn' }}">{{ $b->kindLabel() }}</span>@if($b->name)<div class="small">{{ $b->name }}</div>@endif @if($b->reason)<div class="small muted">{{ $b->reason }}</div>@endif</td>
                    <td class="small"><code>{{ $b->ip }}</code></td>
                    <td class="small">{{ $b->country_iso ?? '—' }}@if($b->city) · {{ $b->city }}@endif</td>
                    <td class="small" style="max-width:360px;word-break:break-all">{{ $b->user_agent ?? '(пусто)' }} @if($b->ua_new)<span class="badge badge-ok">новый агент</span>@endif</td>
                    <td>{{ $b->hits }}</td>
                    <td class="small">{{ $b->last_method }} {{ $b->last_path }} @if($b->last_status)<span class="muted">→ {{ $b->last_status }}</span>@endif</td>
                    <td class="small">{{ $b->first_seen_at->format('d.m.Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center">За выбранный период ботов и скриптов нет.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="muted small">Одна строка — пара «IP + User-Agent». «Новый агент» — такой User-Agent раньше не встречался ни с одного адреса. Имя бота берётся из его User-Agent и подделывается легко: настоящий Googlebot или YandexBot можно проверить по обратной DNS-записи IP. Страна и город — если адрес уже есть в базе городов (для ботов сервис определения города не вызывается). Записи хранятся 90 дней с последнего запроса.</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>{{ $tab === 'regions' ? 'Регион' : ($tab === 'chosen' ? 'Указанный город' : 'Город по IP') }}</th>@if($tab === 'cities')<th>Регион</th>@endif<th>Визитов</th><th>Посетителей</th><th>Новых</th><th>Повторных</th><th>Просмотров</th><th>Стр. за визит</th><th title="Визиты с компьютера / телефона / планшета">Компьютер / телефон / планшет</th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr wire:key="p{{ $loop->index }}">
                    <td><b>{{ $r->place }}</b></td>
                    @if($tab === 'cities')<td class="small">{{ $r->place_region ?? '—' }}</td>@endif
                    <td>{{ $r->visits }}</td>
                    <td>{{ $r->visitors }}</td>
                    <td>{{ $r->new_visits }}</td>
                    <td>{{ $r->return_visits }}</td>
                    <td>{{ $r->pages }}</td>
                    <td>{{ $r->visits ? number_format($r->pages / $r->visits, 1, ',', '') : '—' }}</td>
                    <td class="small">@php $__dk = (int) $r->d_desktop + (int) $r->d_mobile + (int) $r->d_tablet; @endphp@if($__dk){{ (int) $r->d_desktop }} / {{ (int) $r->d_mobile }} / {{ (int) $r->d_tablet }} <span class="muted">({{ round($r->d_mobile * 100 / $__dk) }}% с телефона)</span>@else — @endif</td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center">За выбранный период визитов нет.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="muted small">«Город по IP» — определён сервисом по адресу (не определён, если IP-сервис не подключён или адрес не из России). «Указанный» — город, который действует у посетителя на сайте: выбранный им или предложенный по умолчанию. Устройства считаются по визитам, где тип устройства известен (визиты до обновления в этот столбец не входят).</p>
    @endif
</div>
