<div class="card" style="margin-bottom:16px" @if($live) wire:poll.{{ in_array($range, ['1m', '3m', '5m'], true) ? '5s' : '15s' }} @endif>
    <div class="between" style="flex-wrap:wrap;gap:10px;margin-bottom:12px">
        <h2 style="margin:0">Трафик в реальном времени</h2>
        <span class="muted small">{{ $live ? (in_array($range, ['1m', '3m', '5m'], true) ? 'обновляется каждые 5 секунд' : 'обновляется каждые 15 секунд') : 'выбранный период, без обновления' }}</span>
    </div>

    <div class="row" style="gap:28px;flex-wrap:wrap;margin-bottom:14px">
        <div><div class="muted small">Сейчас на сайте</div><div style="font-size:2rem;font-weight:700;line-height:1.1">{{ $nowTotal }}</div><div class="muted small">за последние {{ \App\Livewire\Admin\TrafficLive::WINDOW_MIN }} мин.</div></div>
        <div><div class="muted small">Вошли в аккаунт</div><div style="font-size:1.6rem;font-weight:700">{{ $nowAuth }}</div></div>
        <div><div class="muted small">Без входа</div><div style="font-size:1.6rem;font-weight:700">{{ max(0, $nowTotal - $nowAuth) }}</div></div>
        @if($nowCities->isNotEmpty())
            <div><div class="muted small">Где сейчас (указанный город)</div>
                <div class="small">@foreach($nowCities as $c)<span style="margin-right:12px">{{ $c->place }}: <b>{{ $c->people }}</b></span>@endforeach</div>
            </div>
        @endif
    </div>

    <div class="actions" style="margin-bottom:10px;flex-wrap:wrap">
        @foreach($ranges as $key => [$name])
            <button type="button" class="btn btn-sm {{ $range === $key ? 'btn-primary' : 'btn-ghost' }}" wire:click="setRange('{{ $key }}')">{{ $name }}</button>
        @endforeach
        <button type="button" class="btn btn-sm {{ $range === 'custom' ? 'btn-primary' : 'btn-ghost' }}" wire:click="setRange('custom')">Свой период</button>
    </div>
    @if($range === 'custom')
        <div class="row" style="align-items:flex-end;margin-bottom:10px">
            <div class="field"><label for="lf">С</label><input id="lf" type="datetime-local" class="input" wire:model.live.debounce.600ms="cFrom"></div>
            <div class="field"><label for="lt">По</label><input id="lt" type="datetime-local" class="input" wire:model.live.debounce.600ms="cTo"></div>
        </div>
    @endif

    <div class="legend" style="margin:0 0 6px">
        <span><i class="lg" style="background:var(--chart1)"></i>На сайте: пик <b>{{ $peak }}</b></span>
        <span><i class="lg" style="background:var(--chart2)"></i>Просмотры страниц: <b>{{ number_format($sumViews, 0, '', ' ') }}</b></span>
        <span><i class="lg" style="background:var(--chart3)"></i>Новые визиты: <b>{{ number_format($sumNew, 0, '', ' ') }}</b></span>
        <span class="muted">шаг: {{ $step >= 86400 ? 'сутки' : ($step >= 3600 ? ($step / 3600).' ч' : ($step / 60).' мин') }}</span>
    </div>
    <div class="lc" wire:loading.class="muted">
        @include('partials.curve-chart', ['labels' => $labels, 'tips' => $tips, 'ariaLabel' => 'Трафик', 'series' => [
            'online' => ['name' => 'На сайте', 'color' => 'var(--chart1)', 'values' => $online, 'fill' => true],
            'views' => ['name' => 'Просмотры', 'color' => 'var(--chart2)', 'values' => $views],
            'new' => ['name' => 'Новые визиты', 'color' => 'var(--chart3)', 'values' => $newVisits],
        ]])
    </div>
    <p class="muted small" style="margin:8px 0 0">Посетитель считается «на сайте» с начала визита и ещё {{ \App\Livewire\Admin\TrafficLive::WINDOW_MIN }} минут после последнего открытого раздела. Просмотры и новые визиты считаются по минутам с момента этого обновления; данные за более ранние даты в графике просмотров будут нулевыми. Администраторы и боты не учитываются.</p>
</div>
