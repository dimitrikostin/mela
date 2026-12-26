@php
    $b = fn ($v) => \App\Support\ServerStats::bytes($v);
    $bar = function ($pct) {
        $pct = max(0, min(100, (float) $pct));
        $c = $pct >= 90 ? 'var(--danger,#c0392b)' : ($pct >= 70 ? 'var(--warn,#b7791f)' : 'var(--primary)');
        return '<div class="srv-bar"><i style="width:'.$pct.'%;background:'.$c.'"></i></div>';
    };
    $cpu = $s['cpu']; $mem = $s['mem']; $disk = $s['disk']; $pg = $s['pg']; $r = $s['redis']; $php = $s['php']; $pr = $s['procs'];
@endphp
{{-- Обновление раз в 2 с. Пока открыт список или поле ввода в фокусе, обновление на паузе: иначе перерисовка закрывает выпадающий список и сбивает ввод даты --}}
<div data-poll="{{ $poll ? 1 : 0 }}"
     x-data="{ busy: false, t: null,
        init() { this.t = setInterval(() => { if (! this.busy && ! document.hidden && this.$el.dataset.poll === '1') this.$wire.$refresh() }, 2000) },
        destroy() { clearInterval(this.t) } }"
     x-on:focusin="if ($event.target.matches('select, textarea, input:not([type=checkbox])')) busy = true"
     x-on:focusout="busy = false"
     x-on:change="if ($event.target.tagName === 'SELECT') { busy = false; $event.target.blur() }">
    @include('admin._nav', ['active' => 'server'])
    <div class="between">
        <h1>Сервер</h1>
        <label class="check"><input type="checkbox" wire:model.live="live"> <span>Обновлять каждые 2 секунды</span></label>
    </div>

    <div class="row" style="align-items:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:10px">
        <div class="field" style="margin:0"><label for="srv-r">Графики за</label>
            <select id="srv-r" class="input" wire:model.live="range">@foreach(\App\Livewire\Admin\ServerMonitor::RANGES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        </div>
        @if($range === 'custom')
            <div class="field" style="margin:0"><label for="srv-f">С</label><input id="srv-f" type="datetime-local" class="input" wire:model.live.debounce.600ms="from"></div>
            <div class="field" style="margin:0"><label for="srv-t">По</label><input id="srv-t" type="datetime-local" class="input" wire:model.live.debounce.600ms="to"></div>
        @endif
        <span class="small muted" style="padding-bottom:10px">{{ $wFrom->format('d.m.Y H:i:s') }} — {{ $wTo->format('d.m.Y H:i:s') }} · точка = {{ $hist['step'] }} с</span>
    </div>
    @if(isset($hist['error']))<div class="alert alert-info small">Истории пока нет: выполните <code>php artisan migrate</code>, замеры пишет планировщик каждые 10 секунд.</div>@endif

    <div class="grid grid-2 srv-charts" style="margin-bottom:16px">
        @include('admin._linechart', ['title' => 'CPU', 'unit' => '%', 'rows' => $hist['rows'], 'from' => $wFrom, 'to' => $wTo, 'max' => 100, 'series' => ['cpu' => ['CPU', '#5eac12']]])
        @include('admin._linechart', ['title' => 'Память', 'unit' => '%', 'rows' => $hist['rows'], 'from' => $wFrom, 'to' => $wTo, 'max' => 100, 'series' => ['mem' => ['занято', '#7c5cff']]])
        @include('admin._linechart', ['title' => 'Диск, КБ/с', 'unit' => '', 'rows' => $hist['rows'], 'from' => $wFrom, 'to' => $wTo, 'max' => null, 'series' => ['disk_read' => ['чтение', '#2b9be0'], 'disk_write' => ['запись', '#e0752b']]])
        @include('admin._linechart', ['title' => 'Сеть, КБ/с', 'unit' => '', 'rows' => $hist['rows'], 'from' => $wFrom, 'to' => $wTo, 'max' => null, 'series' => ['net_tx' => ['отдача', '#5eac12'], 'net_rx' => ['приём', '#2b9be0']]])
        @include('admin._linechart', ['title' => 'PostgreSQL', 'unit' => '', 'rows' => $hist['rows'], 'from' => $wFrom, 'to' => $wTo, 'max' => null, 'series' => ['pg_conn' => ['соединений', '#7c5cff'], 'pg_active' => ['активных', '#e0752b'], 'pg_tps' => ['транз./с', '#5eac12']]])
        @include('admin._linechart', ['title' => 'PHP-FPM и Redis', 'unit' => '', 'rows' => $hist['rows'], 'from' => $wFrom, 'to' => $wTo, 'max' => null, 'series' => ['fpm' => ['процессов PHP', '#5eac12'], 'redis_ms' => ['Redis, мс', '#e0752b']]])
    </div>
    <p class="muted small">Замер {{ $s['at']->format('H:i:s') }}. Скорости (CPU, диск, сеть) считаются между двумя замерами — первые цифры появятся через пару секунд. Показатели всего сервера; PostgreSQL — по базе этого сайта.</p>

    <div class="grid grid-4" style="margin-bottom:14px">
        <div class="card stat">
            <b>{{ $cpu['pct'] !== null ? $cpu['pct'].'%' : '…' }}</b><span>CPU{{ $cpu['cores'] ? ' · ядер: '.$cpu['cores'] : '' }}</span>
            {!! $bar($cpu['pct'] ?? 0) !!}
            @if($cpu['load'])<div class="small muted">нагрузка: {{ implode(' · ', array_map(fn ($x) => number_format($x, 2, ',', ''), $cpu['load'])) }}</div>@endif
        </div>
        <div class="card stat">
            @if($mem)
                @php $used = $mem['total'] - $mem['available']; $mp = $mem['total'] ? 100 * $used / $mem['total'] : 0; @endphp
                <b>{{ round($mp) }}%</b><span>Память: {{ $b($used) }} из {{ $b($mem['total']) }}</span>
                {!! $bar($mp) !!}
                @if($mem['swap_total'])<div class="small {{ $mem['swap_total'] - $mem['swap_free'] > 0 ? '' : 'muted' }}">swap: {{ $b($mem['swap_total'] - $mem['swap_free']) }} из {{ $b($mem['swap_total']) }}</div>@endif
            @else<b>—</b><span>Память: нет доступа к /proc</span>@endif
        </div>
        <div class="card stat">
            @if($disk && $disk['total'])
                @php $dp = 100 * ($disk['total'] - $disk['free']) / $disk['total']; @endphp
                <b>{{ round($dp) }}%</b><span>Диск: свободно {{ $b($disk['free']) }} из {{ $b($disk['total']) }}</span>
                {!! $bar($dp) !!}
            @else<b>—</b><span>Диск</span>@endif
            @foreach($s['io']['disks'] as $dev => $d)
                <div class="small">{{ $dev }}: чтение {{ $b($d['read']) }}/с · запись {{ $b($d['write']) }}/с · занят {{ $d['util'] }}%</div>
            @endforeach
        </div>
        <div class="card stat">
            @if($s['io']['net'])
                <b>{{ $b($s['io']['net']['tx']) }}/с</b><span>Сеть: отдача · приём {{ $b($s['io']['net']['rx']) }}/с</span>
            @else<b>…</b><span>Сеть</span>@endif
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h3 style="margin-top:0">PostgreSQL{{ isset($pg['db']) ? ' · '.$pg['db'] : '' }}</h3>
            @if(isset($pg['error']))
                <p class="err small">{{ \Illuminate\Support\Str::limit($pg['error'], 200) }}</p>
            @else
                <table class="table small">
                    <tr><td>Соединения</td><td><b>{{ $pg['total'] }}</b> из {{ $pg['max'] }} (активных {{ $pg['active'] }}, ждут блокировку {{ $pg['waiting'] }})</td></tr>
                    <tr><td>Транзакций в секунду</td><td>{{ $pg['tps'] ?? '…' }}</td></tr>
                    <tr><td>Попадание в кэш</td><td @class(['err' => ($pg['hit'] ?? 100) < 95])>{{ $pg['hit'] !== null ? $pg['hit'].'%' : '—' }} <span class="muted">(норма — от 99%)</span></td></tr>
                    <tr><td>Размер базы</td><td>{{ $b($pg['size']) }}</td></tr>
                </table>
                <h4 style="margin:10px 0 4px">Выполняются сейчас</h4>
                @forelse($pg['long'] as $q)
                    <div class="small"><b>{{ $q->sec }} с</b> · <code>{{ $q->q }}</code></div>
                @empty
                    <p class="muted small">Запросов в работе нет.</p>
                @endforelse
            @endif
        </div>
        <div class="card">
            <h3 style="margin-top:0">Процессы</h3>
            @if($pr)
                <table class="table small">
                    @foreach(['php-fpm' => 'PHP-FPM', 'postgres' => 'PostgreSQL', 'redis' => 'Redis', 'nginx' => 'nginx'] as $k => $l)
                        <tr><td>{{ $l }}</td><td><b>{{ $pr[$k]['n'] }}</b> проц. · {{ $b($pr[$k]['rss']) }}</td></tr>
                    @endforeach
                </table>
                @if($pr['pools'])
                    <div class="small muted" style="margin-top:6px">Пулы PHP-FPM (процессов): @foreach($pr['pools'] as $pool => $n){{ $pool }} — {{ $n }}@if(! $loop->last) · @endif @endforeach</div>
                @endif
            @else
                <p class="muted small">Нет доступа к списку процессов (/proc).@if($php['open_basedir']) PHP ограничен open_basedir — добавьте <code>/proc</code> в <code>php_admin_value[open_basedir]</code> пула сайта.@endif</p>
            @endif

            <h3>Redis</h3>
            @if(isset($r['error']))
                <p class="err small">{{ \Illuminate\Support\Str::limit($r['error'], 200) }}</p>
            @else
                <p class="small">Ответ на PING: <b @class(['err' => $r['ping_ms'] > 5])>{{ $r['ping_ms'] }} мс</b> <span class="muted">(норма — меньше 1 мс)</span></p>
                @if($r['info'])<p class="small">Операций в секунду: {{ $r['info']['instantaneous_ops_per_sec'] ?? '—' }}</p>@else<p class="muted small">Подробная статистика (INFO) пользователю Redis сайта недоступна — это нормально.</p>@endif
            @endif

            <h3>PHP и приложение</h3>
            <table class="table small">
                <tr><td>PHP</td><td>{{ $php['version'] }} · memory_limit {{ $php['memory_limit'] }}</td></tr>
                @if($php['opcache'])<tr><td>OPcache</td><td>{{ $php['opcache']['on'] ? 'вкл.' : 'выкл.' }} · попаданий {{ $php['opcache']['hit'] ?? '—' }}% · скриптов {{ $php['opcache']['scripts'] ?? '—' }} · памяти {{ $b($php['opcache']['used']) }} / свободно {{ $b($php['opcache']['free']) }}</td></tr>@endif
                <tr><td>Очередь задач</td><td>{{ $s['app']['queue'] ?? '—' }} <span class="muted">· упавших: {{ $s['app']['failed'] ?? '—' }}</span></td></tr>
                <tr><td>Ошибок за 15 минут</td><td @class(['err' => ($s['app']['errors15'] ?? 0) > 0])>{{ $s['app']['errors15'] ?? '—' }}</td></tr>
            </table>
        </div>
    </div>
</div>
