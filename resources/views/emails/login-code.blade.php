@php $p = \App\Support\MailPalettes::current(); @endphp
<x-mail.service label="Вход в аккаунт" preheader="Ваш код для входа: {{ $code }}. Он действует {{ $minutes }} минут.">
    <p style="margin:0 0 6px;font-size:16px;line-height:24px;">Код для входа:</p>
    {{-- Каждая цифра в своей ячейке: светло-зелёный фон, зелёная рамка и цифры --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:12px 0 20px;"><tr><td align="center">
        <table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin:0 auto;"><tr>
            @foreach (mb_str_split((string) $code) as $d)
                <td width="72" height="72" align="center" bgcolor="#f1f6ea" style="width:72px;height:72px;border-radius:12px;background:#f1f6ea;border:1px solid #d6e6c4;text-align:center;font-family:Manrope,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:36px;line-height:72px;font-weight:800;color:{{ $p['p'] }};">{{ $d }}</td>
                @if (! $loop->last)<td width="12" style="width:12px;font-size:0;line-height:0;">&nbsp;</td>@endif
            @endforeach
        </tr></table>
    </td></tr></table>
    <p style="margin:0;">Введите его на странице входа. Код действует {{ $minutes }} минут.</p>
    <p style="margin:16px 0 0;font-size:14px;line-height:22px;color:{{ $p['muted'] }};">Если вы не входили на мела.рф, кто-то знает ваш пароль — смените его в настройках аккаунта.</p>
</x-mail.service>
