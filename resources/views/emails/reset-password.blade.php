@php $p = \App\Support\MailPalettes::current(); @endphp
<x-mail.service label="Восстановление пароля" preheader="Ссылка для смены пароля на мела.рф">
    <p style="margin:0 0 4px;font-size:16px;line-height:25px;">Мы получили запрос на смену пароля для аккаунта <b>{{ $email }}</b>. Нажмите кнопку и задайте новый пароль.</p>
    <x-mail.button :url="$url">Сменить пароль</x-mail.button>
    <p style="margin:16px 0 0;">Ссылка действует {{ $minutes }} минут и срабатывает один раз.</p>
    <p style="margin:16px 0 0;font-size:13px;line-height:20px;color:{{ $p['muted'] }};">Если кнопка не нажимается, скопируйте адрес в браузер:<br><a href="{{ $url }}" style="word-break:break-all;color:{{ $p['p'] }};">{{ $url }}</a></p>
    <p style="margin:16px 0 0;font-size:14px;line-height:22px;color:{{ $p['muted'] }};">Если вы не запрашивали смену пароля, ничего не делайте: пароль останется прежним.</p>
</x-mail.service>
