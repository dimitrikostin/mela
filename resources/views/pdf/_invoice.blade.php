@php
    $s = $seller;
    $rub = fn ($k) => \App\Services\InvoiceService::rub((int) $k);
@endphp
@if($__logo = \App\Support\Logo::docDataUri())
    <div style="margin-bottom:10px"><img src="{{ $__logo }}" alt="" style="height:{{ \App\Support\Logo::height('doc') }}px"></div>
@endif
<h1>{{ $title }} № {{ $number }}</h1>
<div class="muted">от {{ $date->format('d.m.Y') }} · {{ $s['site'] }}</div>

<table class="parties" style="margin-top:14px">
    <tr>
        <td>
            <div class="muted small">ИСПОЛНИТЕЛЬ</div>
            <div class="box">
                <b>{{ $s['name'] }}</b><br>
                {{ $s['status'] }}<br>
                @if($s['inn'])ИНН {{ $s['inn'] }}<br>@endif
                @if($s['email'])E-mail: {{ $s['email'] }}@endif
            </div>
        </td>
        <td>
            <div class="muted small">ЗАКАЗЧИК</div>
            <div class="box">
                <b>{{ $buyer['name'] }}</b><br>
                @if(! empty($buyer['inn']))ИНН {{ $buyer['inn'] }}<br>@endif
                @if(! empty($buyer['email']))E-mail: {{ $buyer['email'] }}@endif
            </div>
        </td>
    </tr>
</table>

<h2>Услуги</h2>
<table>
    <thead>
        <tr><th style="width:24px">№</th><th>Наименование</th><th class="right" style="width:70px">Кол-во</th><th class="right" style="width:90px">Цена</th><th class="right" style="width:90px">Сумма</th></tr>
    </thead>
    <tbody>
        @foreach($lines as $i => $l)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $l['name'] }}@if(! empty($l['note']))<div class="muted small">{{ $l['note'] }}</div>@endif</td>
                <td class="right">{{ $l['qty'] }}</td>
                <td class="right">{{ $rub($l['price']) }}</td>
                <td class="right">{{ $rub($l['sum']) }}</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="4" class="right">Итого</td><td class="right">{{ $rub($payment->amount_kopecks) }}</td></tr>
    </tbody>
</table>
<p class="small muted" style="margin-top:6px">НДС не облагается: исполнитель применяет специальный налоговый режим «Налог на профессиональный доход».</p>

<h2>Статус</h2>
<p>
    @if($paid)
        Оплачено {{ $payment->paid_at?->format('d.m.Y H:i') }}.
    @elseif($payment->status === 'pending')
        Ожидает оплаты.
    @else
        Не оплачен (отменён).
    @endif
    @if($payment->refunded_kopecks > 0)
        <br>Возвращено: {{ $rub($payment->refunded_kopecks) }}.
        @foreach($refunds as $r)<div class="small muted">{{ $r->created_at->format('d.m.Y') }} · {{ $rub($r->amount_kopecks) }}@if($r->reason) · {{ $r->reason }}@endif</div>@endforeach
    @endif
</p>

<div class="foot">
    Документ подтверждает факт оплаты услуг на платформе. Чек плательщика НПД формируется исполнителем в приложении «Мой налог».
</div>
