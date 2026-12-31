<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><title>{{ $title }}</title>@include('pdf._style')
<style>td, th { font-size: 8.5px; } th { font-size: 8.5px; }</style></head>
<body>
<h1>{{ $title }}</h1>
<div class="muted">Сайт мена.рф{{ '' }}@if($operator !== ''), оператор: {{ $operator }}@endif · период: {{ $periodLabel }} · записей: {{ $total }} · сформирован {{ now()->format('d.m.Y H:i') }}</div>
@if($truncated)<p class="muted small">В файл попали первые {{ count($rows) }} записей из {{ $total }}: сузьте период.</p>@endif

<table style="margin-top:10px">
    <thead><tr><th style="width:4%">№</th>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($rows as $i => $r)
        <tr><td>{{ $i + 1 }}</td>@foreach($r['cells'] as $c)<td>{{ $c }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($headers) + 1 }}" class="muted">За период записей нет.</td></tr>
    @endforelse
    </tbody>
</table>

<div class="foot">Подпись ответственного: ______________ / ______________ · Дата: ______________</div>
</body></html>
