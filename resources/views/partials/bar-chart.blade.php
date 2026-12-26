@php
    $money = $money ?? [];
    $raw = max(1, (int) collect($series)->flatMap(fn ($r) => collect($keys)->map(fn ($k) => $r[$k]))->max());
    $p = 10 ** floor(log10($raw));
    $max = $raw;
    foreach ([1, 2, 2.5, 5, 10] as $m) { if ($raw <= $m * $p) { $max = $m * $p; break; } }
    $anyMoney = count(array_intersect($keys, $money)) > 0;
    $fmtAxis = fn ($n) => $anyMoney ? \App\Support\Money::format((int) round($n)) : number_format($n, floor($n) == $n ? 0 : 1, ',', ' ');
    $fmtVal = fn ($k, $n) => in_array($k, $money, true) ? \App\Support\Money::format((int) $n) : number_format($n, 0, ',', ' ');
    $total = count($series);
    $step = $step ?? max(1, (int) ceil($total / 10));
@endphp
<div class="card" style="margin-bottom:18px">
    <div class="between" style="margin-bottom:10px">
        <h3 style="margin:0">{{ $title }}</h3>
        <div class="legend">
            @foreach($keys as $i => $k)<span><i class="lg lg{{ $i + 1 }}"></i>{{ $names[$k] }}</span>@endforeach
        </div>
    </div>
    <div class="chartbox">
        <div class="ay"><span>{{ $fmtAxis($max) }}</span><span>{{ $fmtAxis($max / 2) }}</span><span>{{ $fmtAxis(0) }}</span></div>
        <div class="chartplot">
            <div class="achart">
                @foreach($series as $key => $r)
                    @php($pos = $loop->index < $total / 3 ? 'tl' : ($loop->index >= $total * 2 / 3 ? 'tr' : ''))
                    @php($cap = $effectiveGroup === 'month' ? $r['label'] : ($effectiveGroup === 'week' ? 'Неделя '.$r['label'] : $key))
                    <div class="acol {{ $pos }}">
                        <div class="atip">
                            <b>{{ $cap }}</b>
                            @foreach($keys as $i => $k)<div><i class="lg{{ $i + 1 }}"></i>{{ $names[$k] }}: <b style="display:inline">{{ $fmtVal($k, $r[$k]) }}</b></div>@endforeach
                        </div>
                        @foreach($keys as $i => $k)
                            <div class="ab ab{{ $i + 1 }}" style="height:{{ round(max(0, $r[$k]) / $max * 100) }}%"></div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div class="alabels">
                @foreach($series as $key => $r)
                    <span>@if($loop->index % $step === 0){{ $effectiveGroup === 'week' ? explode('–', $r['label'])[0] : $r['label'] }}@endif</span>
                @endforeach
            </div>
        </div>
    </div>
</div>
