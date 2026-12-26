{{-- Шапка писем: как на главной сайта — тёмный градиент (фиолетовый → зелёный), логотип и зелёная подпись.
     Где градиенты не поддерживаются (Outlook и др.), остаётся ровный тёмно-фиолетовый фон. --}}
@props(['label' => ''])
@php
    $p = \App\Support\MailPalettes::current();
    $f = "Manrope,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
@endphp
<tr><td align="center" bgcolor="{{ $p['head'] }}" style="background:{{ $p['head'] }};background-image:linear-gradient(120deg,{{ $p['head2'] }} 0%,{{ $p['head'] }} 55%,{{ $p['head3'] }} 100%);border-radius:18px 18px 0 0;padding:30px 24px 26px;text-align:center;">
    <a href="{{ config('app.url') }}" style="font-family:{{ $f }};font-size:28px;line-height:32px;font-weight:800;color:#ffffff;letter-spacing:-.6px;text-decoration:none;">мела<span style="color:{{ $p['p2'] }};">.рф</span></a>
    <div style="font-family:{{ $f }};font-size:12px;line-height:18px;font-weight:700;color:{{ $p['p2'] }};letter-spacing:2px;text-transform:uppercase;margin-top:6px;">{{ $label !== '' ? $label : 'Доска объявлений' }}</div>
    <table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin:12px auto 0;"><tr><td width="44" height="2" bgcolor="{{ $p['p2'] }}" style="width:44px;height:2px;line-height:2px;font-size:0;background:{{ $p['p2'] }};">&nbsp;</td></tr></table>
</td></tr>
