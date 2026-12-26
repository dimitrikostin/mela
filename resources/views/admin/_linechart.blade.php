{{--
  Линейный график без библиотек (SVG). Параметры: $title, $unit, $rows (объекты), $series = [поле => [подпись, цвет]], $from, $to, $max (необязательно).
--}}
@php
    $W = 600; $H = 140; $pl = 40; $pr = 8; $pt = 8; $pb = 20;
    $t0 = $from->getTimestamp(); $t1 = max($t0 + 1, $to->getTimestamp());
    $vals = [];
    foreach ($series as $k => $_) { foreach ($rows as $r) { if ($r->$k !== null) { $vals[] = (float) $r->$k; } } }
    $top = $max ?? (count($vals) ? max($vals) : 1);
    $top = $top > 0 ? $top * ($max ? 1 : 1.15) : 1;
    $x = fn ($ts) => $pl + ($W - $pl - $pr) * (($ts - $t0) / ($t1 - $t0));
    $y = fn ($v) => $pt + ($H - $pt - $pb) * (1 - min(1, $v / $top));
    $fmt = fn ($v) => $v >= 100 ? number_format($v, 0, ',', ' ') : rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
    $last = [];
    foreach ($series as $k => $_) { foreach (array_reverse($rows) as $r) { if ($r->$k !== null) { $last[$k] = (float) $r->$k; break; } } }
    $timeFmt = ($t1 - $t0) > 86400 ? 'd.m H:i' : 'H:i' . (($t1 - $t0) <= 900 ? ':s' : '');
@endphp
<div class="card srv-chart">
    <div class="between" style="margin-bottom:4px">
        <b>{{ $title }}</b>
        <span class="small">
            @foreach($series as $k => [$label, $color])
                <span style="color:{{ $color }}">●</span> {{ $label }}: <b>{{ isset($last[$k]) ? $fmt($last[$k]).($unit ? ' '.$unit : '') : '—' }}</b>@if(! $loop->last) &nbsp;@endif
            @endforeach
        </span>
    </div>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none" role="img" aria-label="{{ $title }}" style="width:100%;height:{{ $H }}px">
        @foreach([0, 0.5, 1] as $g)
            @php $gy = $pt + ($H - $pt - $pb) * (1 - $g); @endphp
            <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="currentColor" stroke-opacity=".12"/>
            <text x="{{ $pl - 4 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="10" fill="currentColor" fill-opacity=".6">{{ $fmt($top * $g) }}</text>
        @endforeach
        <text x="{{ $pl }}" y="{{ $H - 4 }}" font-size="10" fill="currentColor" fill-opacity=".6">{{ $from->format($timeFmt) }}</text>
        <text x="{{ $W - $pr }}" y="{{ $H - 4 }}" text-anchor="end" font-size="10" fill="currentColor" fill-opacity=".6">{{ $to->format($timeFmt) }}</text>
        @foreach($series as $k => [$label, $color])
            @php
                $pts = [];
                foreach ($rows as $r) { if ($r->$k !== null) { $pts[] = round($x(\Illuminate\Support\Carbon::parse($r->b)->getTimestamp()), 1).','.round($y((float) $r->$k), 1); } }
            @endphp
            @if(count($pts) > 1)
                <polyline points="{{ implode(' ', $pts) }}" fill="none" stroke="{{ $color }}" stroke-width="1.8" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
            @elseif(count($pts) === 1)
                @php [$cx, $cy] = explode(',', $pts[0]); @endphp
                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3" fill="{{ $color }}"/>
            @endif
        @endforeach
        @if(! count($vals))
            <text x="{{ $W / 2 }}" y="{{ $H / 2 }}" text-anchor="middle" font-size="12" fill="currentColor" fill-opacity=".5">Нет данных за период</text>
        @endif
    </svg>
</div>
