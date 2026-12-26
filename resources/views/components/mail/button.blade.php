@props(['url'])
@php $p = \App\Support\MailPalettes::current(); @endphp
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0 4px;">
<tr><td align="center" bgcolor="{{ $p['p'] }}" style="border-radius:10px;background:{{ $p['p'] }};">
    <a href="{{ $url }}" style="display:inline-block;padding:14px 28px;font-family:Manrope,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:20px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;">{{ $slot }}</a>
</td></tr>
</table>
