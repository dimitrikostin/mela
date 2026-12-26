{{-- Единое оформление писем мела.рф (тема «Неон», вариант B) --}}
@props(['preheader' => '', 'label' => ''])
@php
    $p = \App\Support\MailPalettes::current();
    $f = "Manrope,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'мела.рф';
@endphp
<!doctype html>
<html lang="ru" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $p['bg'] }};-webkit-text-size-adjust:100%;">
{{-- Скрытый текст: показывается в списке писем рядом с темой --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:{{ $p['bg'] }};font-size:1px;line-height:1px;">{{ $preheader }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="{{ $p['bg'] }}" style="background:{{ $p['bg'] }};">
<tr><td align="center" style="padding:28px 14px;">
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;">
        <tr><td style="border:1px solid {{ $p['border'] }};border-radius:18px;background:#ffffff;" bgcolor="#ffffff">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <x-mail.header :label="$label" />
                <tr><td style="padding:30px 34px 32px;font-family:{{ $f }};font-size:16px;line-height:25px;color:{{ $p['text'] }};">
                    {{ $slot }}
                </td></tr>
            </table>
        </td></tr>
        <tr><td style="padding:18px 10px 0;font-family:{{ $f }};font-size:12px;line-height:18px;color:{{ $p['muted'] }};text-align:center;">
            {{ $footer ?? 'Это автоматическое письмо, отвечать на него не нужно.' }}<br>
            <a href="{{ config('app.url') }}" style="color:{{ $p['p'] }};text-decoration:none;font-weight:700;">{{ $host }}</a> · Не сообщайте коды и пароли никому: мы не просим их ни по почте, ни по телефону.
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
