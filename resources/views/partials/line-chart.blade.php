{{-- Линейный график. $title, $data (labels + серии), $lines: [ключ => [подпись, css-цвет]] --}}
@php
    $labels = $data['labels'];
    $n = count($labels);
    $W = 640; $H = 200; $L = 34; $R = 8; $T = 10; $B = 22;
    $raw = max(1, (int) collect($lines)->keys()->flatMap(fn ($k) => $data[$k])->max());
    $p = 10 ** floor(log10($raw)); $max = $raw;
    foreach ([1, 2, 2.5, 5, 10] as $m) { if ($raw <= $m * $p) { $max = $m * $p; break; } }
    $x = fn ($i) => $L + ($n > 1 ? ($W - $L - $R) * $i / ($n - 1) : 0);
    $y = fn ($v) => $T + ($H - $T - $B) * (1 - $v / $max);
    $ticks = max(1, (int) floor($n / 6));
@endphp
<div class="card lc">
    <div class="between" style="margin-bottom:6px;flex-wrap:wrap;gap:6px">
        <h3 style="margin:0">{{ $title }}</h3>
        <div class="legend">@foreach($lines as $k => [$name, $color])<span><i class="lg" style="background:{{ $color }}"></i>{{ $name }}: <b>{{ ($data['kind'] ?? '') === 'level' ? end($data[$k]) : array_sum($data[$k]) }}</b></span>@endforeach</div>
    </div>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="lcsvg" role="img" aria-label="{{ $title }}">
        @foreach([0, .5, 1] as $g)
            <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $y($max * $g) }}" y2="{{ $y($max * $g) }}" stroke="var(--border)" stroke-width="1"/>
            <text x="{{ $L - 5 }}" y="{{ $y($max * $g) + 4 }}" text-anchor="end" font-size="10" fill="var(--muted)">{{ number_format($max * $g, 0, ',', ' ') }}</text>
        @endforeach
        @foreach($labels as $i => $lb)
            @if($i % $ticks === 0)<text x="{{ $x($i) }}" y="{{ $H - 6 }}" text-anchor="middle" font-size="10" fill="var(--muted)">{{ $lb }}</text>@endif
        @endforeach
        @foreach($lines as $k => [$name, $color])
            <polyline fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" points="{{ collect($data[$k])->map(fn ($v, $i) => round($x($i), 1).','.round($y($v), 1))->implode(' ') }}"/>
        @endforeach
        @foreach($labels as $i => $lb)
            <rect x="{{ $x($i) - ($W - $L - $R) / max(1, $n - 1) / 2 }}" y="{{ $T }}" width="{{ ($W - $L - $R) / max(1, $n - 1) }}" height="{{ $H - $T - $B }}" fill="transparent">
                <title>{{ $lb }}@foreach($lines as $k => [$name, $color]) · {{ $name }}: {{ $data[$k][$i] }}@endforeach</title>
            </rect>
        @endforeach
    </svg>
</div>
