@php
    $__u = auth()->user();
    $active = $active ?? '';
    $__b = \App\Support\NavBadges::for($__u, 'cabinet');
    $__links = [
        ['key' => 'dashboard', 'label' => 'Обзор', 'url' => route('cabinet.dashboard')],
        ['key' => 'chats', 'label' => 'Сообщения', 'url' => route('me.chats'), 'badge' => $__b['chats'] ?? 0],
        ['key' => 'notifications', 'label' => 'Уведомления', 'url' => route('cabinet.notifications'), 'badge' => $__b['notifications'] ?? 0],
        ['key' => 'support', 'label' => 'Поддержка', 'url' => route('cabinet.support'), 'badge' => $__b['support'] ?? 0],
        ['key' => 'company', 'label' => 'Магазин', 'url' => route('cabinet.company')],
        ['key' => 'favorites', 'label' => 'Избранное', 'url' => route('favorites')],
        ['key' => 'mailing', 'label' => 'Рассылка', 'url' => route('mailing')],
        ['key' => 'account', 'label' => 'Аккаунт', 'url' => route('account')],
    ];
@endphp
@include('partials.subnav', ['active' => $active, 'scope' => 'cabinet', 'links' => $__links])
