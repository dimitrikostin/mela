@php $p = \App\Support\MailPalettes::current(); @endphp
<x-mail.layout :preheader="'Оплата '.$amount.' получена. Счёт-квитанция '.$number.' во вложении.'" label="Оплата получена">
    <h1 style="margin:0 0 14px;font-size:24px;line-height:30px;font-weight:800;color:{{ $p['ink'] }};">Спасибо, оплата получена</h1>
    <p style="margin:0 0 6px;">{{ $item }}.</p>
    <p style="margin:0 0 4px;">Сумма: <b>{{ $amount }}</b>. Счёт-квитанция <b>{{ $number }}</b> — во вложении (PDF).</p>
    <x-mail.button :url="$url">Открыть оплаты</x-mail.button>
    <p style="margin:20px 0 0;font-size:13px;line-height:20px;color:{{ $p['muted'] }};">Отдельно придут ещё два письма: квитанция об оплате от платёжного сервиса Robokassa и чек самозанятого из приложения «Мой налог». Это не повторная оплата — так оформляются документы по одному платежу.</p>
</x-mail.layout>
