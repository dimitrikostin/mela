@php $p = \App\Support\MailPalettes::current(); @endphp
<x-mail.layout preheader="Подтвердите адрес почты, чтобы завершить регистрацию на мела.рф">
    <h1 style="margin:0 0 14px;font-size:24px;line-height:30px;font-weight:800;color:{{ $p['ink'] }};">Подтвердите почту</h1>
    <p style="margin:0 0 4px;">Здравствуйте{{ $name ? ', '.$name : '' }}! Вы зарегистрировались на мела.рф. Нажмите кнопку, чтобы подтвердить адрес почты.</p>
    <x-mail.button :url="$url">Подтвердить почту</x-mail.button>
    <x-mail.steps :steps="[['Подтвердите почту', 'кнопкой выше'], ['Войдите', 'email, пароль и код из письма'], ['Начните', 'разместите вакансию, услугу или заявку']]" />
    <p style="margin:20px 0 0;font-size:13px;line-height:20px;color:{{ $p['muted'] }};">Ссылка действует {{ $hours }} ч. Если кнопка не нажимается, скопируйте адрес в браузер:<br><a href="{{ $url }}" style="word-break:break-all;color:{{ $p['p'] }};">{{ $url }}</a></p>
    <p style="margin:14px 0 0;font-size:13px;line-height:20px;color:{{ $p['muted'] }};">Если вы не регистрировались, просто проигнорируйте письмо: без подтверждения аккаунт работать не будет.</p>
</x-mail.layout>
