{{-- Служебное письмо (код входа, восстановление пароля): то же оформление, в шапке — назначение письма --}}
@props(['preheader' => '', 'label' => ''])
<x-mail.layout :preheader="$preheader" :label="$label">
    {{ $slot }}
    <x-slot:footer>Служебное письмо. Поддержка — в личном кабинете.</x-slot:footer>
</x-mail.layout>
