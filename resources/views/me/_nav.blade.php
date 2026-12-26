@if(auth()->user()->isCompany())
    {{-- У магазина один кабинет: те же разделы, что и в кабинете магазина --}}
    @include('cabinet._nav', ['active' => $active ?? ''])
@else
@php
    $__u = auth()->user();
    $active = $active ?? '';
    $__b = \App\Support\NavBadges::for($__u, 'me');
    $__links = [
        ['key' => 'dashboard', 'label' => 'Обзор', 'url' => route('me.dashboard')],
        ['key' => 'notifications', 'label' => 'Уведомления', 'url' => route('me.notifications'), 'badge' => $__b['notifications'] ?? 0],
        ['key' => 'chats', 'label' => 'Сообщения', 'url' => route('me.chats'), 'badge' => $__b['chats'] ?? 0],
        ['key' => 'support', 'label' => 'Поддержка', 'url' => route('me.support'), 'badge' => $__b['support'] ?? 0],
        ['key' => 'favorites', 'label' => 'Избранное', 'url' => route('favorites')],
        ['key' => 'mailing', 'label' => 'Рассылка', 'url' => route('mailing')],
        ['key' => 'account', 'label' => 'Аккаунт', 'url' => route('account')],
    ];
@endphp
@include('partials.subnav', ['active' => $active, 'scope' => 'me', 'links' => $__links])
@endif
