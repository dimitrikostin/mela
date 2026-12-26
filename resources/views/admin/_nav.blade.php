@php
    $__b = \App\Support\NavBadges::for(auth()->user(), 'admin');
    $active = $active ?? '';
@endphp
@php
    $__me = auth()->user();
    $__links = [
    ['key' => 'dashboard', 'label' => 'Обзор', 'url' => route('admin.dashboard')],
    ['key' => 'notifications', 'label' => 'Уведомления', 'url' => route('admin.notifications'), 'badge' => $__b['notifications'] ?? 0],
    ['key' => 'summary', 'label' => 'Сводка', 'url' => route('admin.summary')],
    ['key' => 'companies', 'label' => 'Магазины', 'url' => route('admin.companies'), 'badge' => $__b['companies'] ?? 0],
    ['key' => 'profile-changes', 'label' => 'Правки профилей', 'url' => route('admin.profile-changes'), 'badge' => $__b['profile-changes'] ?? 0],
    ['key' => 'complaints', 'label' => 'Жалобы', 'url' => route('admin.complaints'), 'badge' => $__b['complaints'] ?? 0],
    ['key' => 'support', 'label' => 'Поддержка', 'url' => route('admin.support'), 'badge' => $__b['support'] ?? 0],
    ['key' => 'chats', 'label' => 'Переписки', 'url' => route('admin.chats')],
    ['key' => 'cities', 'label' => 'Города', 'url' => route('admin.cities')],
    ['key' => 'welcome', 'label' => 'Приветственное окно'.(\App\Support\Welcome::on() ? ' ●' : ''), 'url' => route('admin.welcome')],
    ['key' => 'styles', 'label' => 'Оформление', 'url' => route('admin.styles')],
    ['key' => 'seo', 'label' => 'SEO', 'url' => route('admin.seo')],
    ['key' => 'blog', 'label' => 'Блог', 'url' => route('admin.blog')],
    ['key' => 'features', 'label' => 'Функции сайта', 'url' => route('admin.features')],
    ['key' => 'promo', 'label' => 'Промокоды'.(\App\Support\Features::promo() ? '' : ' (выкл.)'), 'url' => route('admin.promo')],
    ['key' => 'subscribers', 'label' => 'Рассылка', 'url' => route('admin.subscribers')],
    ['key' => 'finance', 'label' => 'Финансы', 'url' => route('admin.finance')],
    ['key' => 'analytics', 'label' => 'Аналитика', 'url' => route('admin.analytics')],
    ['key' => 'traffic', 'label' => 'Трафик', 'url' => route('admin.traffic')],
    ['key' => 'ad-links', 'label' => 'Рекламные ссылки', 'url' => route('admin.ad-links')],
    ['key' => 'server', 'label' => 'Сервер', 'url' => route('admin.server')],
    ['key' => 'errors', 'label' => 'Ошибки', 'url' => route('admin.errors'), 'badge' => $__b['errors'] ?? 0],
    ['key' => 'logs', 'label' => 'Пользователи', 'url' => route('admin.logs')],
    ['key' => 'access-log', 'label' => 'Журнал доступа', 'url' => route('admin.access-log')],
    ['key' => 'journals', 'label' => 'Журналы ПДн', 'url' => route('admin.journals')],
    ['key' => 'geo', 'label' => 'Страны и IP'.(\App\Support\SiteSettings::get('geo_redirect_on') === '1' ? ' ●' : ''), 'url' => route('admin.geo')],
    ['key' => 'maintenance', 'label' => 'Техработы'.(\App\Support\SiteSettings::maintenanceOn() ? ' ●' : ''), 'url' => route('admin.maintenance')],
    ['key' => 'mail-domains', 'label' => 'Почтовые домены', 'url' => route('admin.mail-domains')],
    ['key' => 'coming-soon', 'label' => 'Сайт-заглушка'.(\App\Support\SiteSettings::comingSoonOn() ? ' ●' : ''), 'url' => route('admin.coming-soon')],
    ['key' => 'test-mode', 'label' => 'Тестовый режим'.(\App\Support\TestMode::on() ? ' ●' : ''), 'url' => route('admin.test-mode')],
    ['key' => 'trash', 'label' => 'Корзина', 'url' => route('admin.trash')],
    ['key' => 'deleted-users', 'label' => 'Удалённые пользователи', 'url' => route('admin.deleted-users'), 'badge' => $__b['deleted-users'] ?? 0],
    ['key' => 'admins', 'label' => 'Администраторы', 'url' => route('admin.admins')],
    ['key' => 'admin-access', 'label' => 'Вход в админку', 'url' => route('admin.admin-access')],
    ];
    $__links = array_values(array_filter($__links, fn ($l) => $__me && $__me->canAdmin(\App\Support\AdminPermissions::NAV[$l['key']] ?? null)));
    // Группы меню слева: подпись ставится перед первым видимым пунктом группы
    $__groups = [
        'dashboard' => 'Обзор', 'notifications' => 'Обзор', 'summary' => 'Обзор',
        'companies' => 'Модерация', 'profile-changes' => 'Модерация', 'vacancies' => 'Модерация', 'executors' => 'Модерация', 'services' => 'Модерация',
        'works' => 'Модерация', 'requests' => 'Модерация', 'reviews' => 'Модерация', 'complaints' => 'Модерация', 'support' => 'Модерация', 'chats' => 'Модерация',
        'deleted-users' => 'Модерация',
        'categories' => 'Каталог и деньги', 'job-categories' => 'Каталог и деньги', 'cities' => 'Каталог и деньги', 'welcome' => 'Каталог и деньги', 'styles' => 'Каталог и деньги', 'seo' => 'Каталог и деньги', 'blog' => 'Каталог и деньги', 'tariffs' => 'Каталог и деньги', 'vacancy-tariffs' => 'Каталог и деньги',
        'promo' => 'Каталог и деньги', 'features' => 'Каталог и деньги', 'subscribers' => 'Каталог и деньги', 'finance' => 'Каталог и деньги',
        'analytics' => 'Аналитика', 'traffic' => 'Аналитика', 'ad-links' => 'Аналитика', 'server' => 'Аналитика',
    ];
    $__prev = null;
    foreach ($__links as $__i => $__l) {
        $__g = $__groups[$__l['key']] ?? 'Система';
        if ($__g !== $__prev) {
            $__links[$__i]['group'] = $__g;
            $__prev = $__g;
        }
    }
@endphp
@include('partials.subnav', ['active' => $active, 'scope' => 'admin', 'compact' => true, 'links' => $__links])
