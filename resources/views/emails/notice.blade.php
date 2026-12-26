@php $p = \App\Support\MailPalettes::current(); @endphp
<x-mail.layout :preheader="$text">
    <h1 style="margin:0 0 14px;font-size:24px;line-height:30px;font-weight:800;color:{{ $p['ink'] }};">{{ $heading }}</h1>
    <p style="margin:0 0 4px;">{{ $text }}</p>
    <x-mail.button :url="$actionUrl">{{ $actionText }}</x-mail.button>
    <p style="margin:20px 0 0;font-size:13px;line-height:20px;color:{{ $p['muted'] }};">Если кнопка не нажимается, скопируйте адрес в браузер:<br><a href="{{ $actionUrl }}" style="word-break:break-all;color:{{ $p['p'] }};">{{ $actionUrl }}</a></p>
</x-mail.layout>
