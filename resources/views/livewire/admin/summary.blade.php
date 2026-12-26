<div>
    @include('admin._nav', ['active' => 'summary'])
    <h1>Сводка по сайту</h1>
    <p class="muted">Текущее состояние всех разделов. Числа со ссылкой ведут в соответствующий раздел.</p>
    <div class="grid grid-3">
        @foreach($groups as $title => $rows)
            <div class="card">
                <h3 style="margin-top:0">{{ $title }}</h3>
                <table class="table" style="margin:0"><tbody>
                    @foreach($rows as [$label, $value, $url])
                        <tr><td>@if($url)<a href="{{ $url }}">{{ $label }}</a>@else{{ $label }}@endif</td><td style="text-align:right"><b>{{ is_int($value) ? number_format($value, 0, ',', ' ') : $value }}</b></td></tr>
                    @endforeach
                </tbody></table>
            </div>
        @endforeach
    </div>
</div>
