@php
    $rub = fn ($k) => \App\Services\InvoiceService::rub((int) $k);
    $kinds = ['all' => 'Все операции', 'purchases' => 'Покупки', 'refunds' => 'Возвраты', 'unpaid' => 'Неоплаченные и отменённые'];
@endphp
<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><title>Операции</title>@include('pdf._style')</head>
<body>
<h1>Потранзакционный отчёт</h1>
<div class="muted">Период: {{ $periodLabel }} · {{ $kinds[$kind] ?? $kinds['all'] }}@if(($purpose ?? 'all') !== 'all') · {{ \App\Models\Payment::PURPOSES[$purpose] ?? $purpose }}@endif @if(($status ?? 'all') !== 'all') · {{ \App\Models\Payment::STATUSES[$status] ?? $status }}@endif @if($search) · поиск: {{ $search }}@endif · сформирован {{ now()->format('d.m.Y H:i') }}</div>

@php
    $src = $allRows ?? $rows;
    $paidSt = ['paid', 'partially_refunded', 'refunded'];
    $fPaid = (int) $src->filter(fn ($r) => $r->kind === 'payment' && in_array($r->status, $paidSt, true))->sum('amount');
    $fRefunds = (int) $src->where('kind', 'refund')->sum('amount');
    $fPending = (int) $src->filter(fn ($r) => $r->kind === 'payment' && $r->status === 'pending')->sum('amount');
    $fCount = $src->filter(fn ($r) => $r->kind === 'payment' && in_array($r->status, $paidSt, true))->count();
    $filtered = $kind !== 'all' || $search !== '' || ($purpose ?? 'all') !== 'all' || ($status ?? 'all') !== 'all';
@endphp
<h2>Итого по операциям в отчёте</h2>
<table style="width:auto">
    <tr><td>Оплачено</td><td class="right">{{ $rub($fPaid) }}</td><td style="width:30px"></td><td>Возвращено</td><td class="right">{{ $rub($fRefunds) }}</td></tr>
    <tr><td>Итого за вычетом возвратов</td><td class="right"><b>{{ $rub($fPaid - $fRefunds) }}</b></td><td></td><td>Ждут оплаты</td><td class="right">{{ $rub($fPending) }}</td></tr>
    <tr><td>Оплаченных платежей</td><td class="right">{{ $fCount }}</td><td></td><td></td><td></td></tr>
</table>
<p class="muted">Суммы посчитаны только по операциям, попавшим в этот отчёт (с учётом выбранных фильтров).</p>

@if(! $filtered)
<h2>Итоги по всему сайту за период</h2>
<table style="width:auto">
    <tr><td>Получено</td><td class="right">{{ $rub($totals['gross']) }}</td><td style="width:30px"></td><td>Возвращено</td><td class="right">{{ $rub($totals['refunded']) }}</td></tr>
    <tr><td>Чистый доход за период</td><td class="right"><b>{{ $rub($totals['available']) }}</b></td><td></td><td>В ожидании сейчас</td><td class="right">{{ $rub($totals['pending']) }}</td></tr>
    <tr><td>Оплаченных платежей</td><td class="right">{{ $totals['count'] }}</td><td></td><td></td><td></td></tr>
</table>
@endif

<h2>Операции ({{ $rows->count() }})</h2>
<table>
    <thead>
        <tr><th style="width:80px">Дата</th><th style="width:78px">Инвойс</th><th>Плательщик</th><th>Операция</th><th class="right" style="width:90px">Сумма</th><th style="width:100px">Статус</th></tr>
    </thead>
    <tbody>
    @forelse($rows as $r)
        @php
            $isRefund = $r->kind === 'refund';
            $label = \App\Models\Payment::PURPOSES[$r->purpose] ?? $r->purpose;
        @endphp
        <tr>
            <td>{{ \Illuminate\Support\Carbon::parse($r->at)->format('d.m.Y H:i') }}</td>
            <td>{{ $isRefund ? '' : 'SL-'.\Illuminate\Support\Carbon::parse($r->at)->format('Y').'-'.($r->source === 'executor' ? 'E' : '').str_pad((string) ($r->payment_number ?? $r->payment_id), 6, '0', STR_PAD_LEFT) }}</td>
            <td>{{ $r->company_name }}<div class="muted small">ИНН {{ $r->inn }}</div></td>
            <td>{{ $isRefund ? 'Возврат: ' : '' }}{{ $label }}@if($r->source === 'executor' && ! $isRefund && str_ends_with((string) $r->period, 'm')) · {{ rtrim($r->period, 'm') }} мес.@endif @if($isRefund && $r->note)<div class="muted small">{{ $r->note }}</div>@endif</td>
            <td class="right">{{ $isRefund ? '−' : '' }}{{ $rub($r->amount) }}@if(! $isRefund && $r->refunded)<div class="muted small">возвращено {{ $rub($r->refunded) }}</div>@endif</td>
            <td>{{ $isRefund ? 'возврат' : (\App\Models\Payment::STATUSES[$r->status] ?? $r->status) }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">Операций за период нет.</td></tr>
    @endforelse
    </tbody>
</table>
@if($truncated)<p class="small muted">Показаны первые {{ $rows->count() }} операций, сузьте период или фильтр.</p>@endif
</body></html>
