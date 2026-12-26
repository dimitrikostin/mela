{{-- Плавный график. $labels, $tips (подсказки), $series: [ключ => ['name','color','values','fill'?]] --}}
@php
    $n = count($labels);
    $W = 760; $H = 260; $L = 40; $R = 10; $T = 12; $B = 26;
    $raw = max(1, (int) collect($series)->flatMap(fn ($s) => $s['values'])->max());
    $p = 10 ** floor(log10($raw)); $max = $raw;
    foreach ([1, 2, 2.5, 5, 10] as $m) { if ($raw <= $m * $p) { $max = $m * $p; break; } }
    $x = fn ($i) => $L + ($n > 1 ? ($W - $L - $R) * $i / ($n - 1) : 0);
    $y = fn ($v) => $T + ($H - $T - $B) * (1 - $v / $max);
    $ticks = max(1, (int) ceil($n / 8));
    $yMin = $y(0);

    // Кривая Безье через точки; контрольные точки не выходят за соседние значения, чтобы линия не «проседала» ниже нуля
    $path = function (array $vals) use ($x, $y, $n) {
        $pts = [];
        foreach ($vals as $i => $v) { $pts[] = [$x($i), $y($v)]; }
        if ($n < 2) { return 'M'.round($pts[0][0], 1).','.round($pts[0][1], 1); }
        $d = 'M'.round($pts[0][0], 1).','.round($pts[0][1], 1);
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $pts[max(0, $i - 1)]; $p1 = $pts[$i]; $p2 = $pts[$i + 1]; $p3 = $pts[min($n - 1, $i + 2)];
            $lo = min($p1[1], $p2[1]); $hi = max($p1[1], $p2[1]);
            $c1y = min($hi, max($lo, $p1[1] + ($p2[1] - $p0[1]) / 6));
            $c2y = min($hi, max($lo, $p2[1] - ($p3[1] - $p1[1]) / 6));
            $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
            $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
            $d .= ' C'.round($c1x, 1).','.round($c1y, 1).' '.round($c2x, 1).','.round($c2y, 1).' '.round($p2[0], 1).','.round($p2[1], 1);
        }
        return $d;
    };
@endphp
<svg viewBox="0 0 {{ $W }} {{ $H }}" class="lcsvg cvsvg" role="img" aria-label="{{ $ariaLabel ?? 'График' }}">
    @foreach([0, .25, .5, .75, 1] as $g)
        <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ round($y($max * $g), 1) }}" y2="{{ round($y($max * $g), 1) }}" stroke="var(--border)" stroke-width="1"/>
        <text x="{{ $L - 6 }}" y="{{ round($y($max * $g) + 4, 1) }}" text-anchor="end" font-size="10" fill="var(--muted)">{{ number_format($max * $g, $max < 4 && $g > 0 && $g < 1 ? 1 : 0, ',', ' ') }}</text>
    @endforeach
    @foreach($labels as $i => $lb)
        @if($i % $ticks === 0)<text x="{{ round($x($i), 1) }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="10" fill="var(--muted)">{{ $lb }}</text>@endif
    @endforeach
    @foreach($series as $k => $s)
        @if(! empty($s['fill']))
            <path d="{{ $path($s['values']) }} L{{ round($x($n - 1), 1) }},{{ round($yMin, 1) }} L{{ round($x(0), 1) }},{{ round($yMin, 1) }} Z" fill="{{ $s['color'] }}" fill-opacity=".12" stroke="none"/>
        @endif
        <path d="{{ $path($s['values']) }}" fill="none" stroke="{{ $s['color'] }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
    @endforeach
    @php $w = ($W - $L - $R) / max(1, $n - 1); @endphp
    @foreach($labels as $i => $lb)
        <rect x="{{ round($x($i) - $w / 2, 1) }}" y="{{ $T }}" width="{{ round($w, 2) }}" height="{{ $H - $T - $B }}" fill="transparent">
            <title>{{ $tips[$i] ?? $lb }}@foreach($series as $s) · {{ $s['name'] }}: {{ $s['values'][$i] }}@endforeach</title>
        </rect>
    @endforeach
</svg>
