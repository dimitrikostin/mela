<?php

namespace App\Support;

/**
 * Права администраторов. Суперадмин может всё. Остальным администраторам суперадмин отмечает галочками, какие разделы им доступны.
 * Раздел «Администраторы» доступен только суперадмину (его ключа в списке прав нет).
 */
class AdminPermissions
{
    /** ключ права => название */
    public const LIST = [
        'companies' => 'Компании и правки профилей',
        'vacancies' => 'Вакансии и корзина',
        'executors' => 'Исполнители',
        'services' => 'Услуги и работы исполнителей',
        'requests' => 'Заявки',
        'reviews' => 'Отзывы',
        'complaints' => 'Жалобы',
        'support' => 'Поддержка',
        'chats' => 'Просмотр переписки пользователей',
        'content' => 'Категории услуг, города и приветственное окно',
        'tariffs' => 'Тарифы и промокоды',
        'subscribers' => 'Рассылка (адреса подписчиков)',
        'finance' => 'Финансы, счета и сводка',
        'analytics' => 'Аналитика и трафик',
        'logs' => 'Журналы: доступ, ПДн, ошибки',
        'users' => 'Удалённые пользователи: выгрузка и уничтожение данных',
        'system' => 'Техработы и тестовый режим',
    ];

    /** пункт меню / первый сегмент имени маршрута => право */
    public const NAV = [
        'companies' => 'companies', 'profile-changes' => 'companies',
        'vacancies' => 'vacancies', 'trash' => 'vacancies',
        'executors' => 'executors',
        'services' => 'services', 'works' => 'services',
        'requests' => 'requests', 'reviews' => 'reviews', 'complaints' => 'complaints', 'support' => 'support',
        'chats' => 'chats',
        'categories' => 'content', 'job-categories' => 'content', 'cities' => 'content',
        'tariffs' => 'tariffs', 'vacancy-tariffs' => 'tariffs', 'promo' => 'tariffs', 'features' => 'tariffs',
        'subscribers' => 'subscribers',
        'finance' => 'finance', 'summary' => 'finance',
        'analytics' => 'analytics', 'traffic' => 'analytics', 'ad-links' => 'analytics', 'welcome' => 'content', 'styles' => 'content', 'seo' => 'content',
        'deleted-users' => 'users',
        'access-log' => 'logs', 'journals' => 'logs', 'errors' => 'logs', 'logs' => 'logs',
        'maintenance' => 'system', 'mail-domains' => 'system', 'coming-soon' => 'system', 'test-mode' => 'system', 'geo' => 'system',
        'admins' => 'super', 'admin-access' => 'super',
    ];

    /** Livewire-компоненты (короткое имя класса) => право. Проверяется и при обновлениях компонента. */
    public const CLASSES = [
        'Companies' => 'companies', 'ProfileChanges' => 'companies',
        'Vacancies' => 'vacancies', 'VacancyEdit' => 'vacancies', 'Trash' => 'vacancies',
        'Executors' => 'executors',
        'ExecutorServicesAdmin' => 'services', 'WorksAdmin' => 'services',
        'RequestsAdmin' => 'requests', 'ReviewsAdmin' => 'reviews', 'Complaints' => 'complaints', 'Support' => 'support',
        'Chats' => 'chats', 'DeletedUsers' => 'users',
        'ServiceCategories' => 'content', 'JobCategories' => 'content', 'Cities' => 'content',
        'ExecutorTariffs' => 'tariffs', 'VacancyTariffs' => 'tariffs', 'TermDays' => 'tariffs', 'PromoCodes' => 'tariffs', 'Features' => 'tariffs',
        'Subscribers' => 'subscribers',
        'Finance' => 'finance', 'Summary' => 'finance',
        'Analytics' => 'analytics', 'AdLinks' => 'analytics', 'WelcomePopup' => 'content', 'Styles' => 'content', 'Seo' => 'content', 'Blog' => 'content', 'Traffic' => 'analytics', 'TrafficLive' => 'analytics', 'DashboardCharts' => 'analytics', 'OnlineNow' => 'analytics',
        'AccessLogView' => 'logs', 'UserLogs' => 'logs', 'UserLogShow' => 'logs', 'Journals' => 'logs', 'ErrorLog' => 'logs',
        'Maintenance' => 'system', 'MailDomains' => 'system', 'ComingSoon' => 'system', 'TestModePage' => 'system', 'GeoAccess' => 'system',
        'Admins' => 'super', 'AdminAccessPage' => 'super',
    ];

    /** Право для маршрута админки; null — доступен любому администратору (обзор, уведомления). */
    public static function forRoute(?string $name): ?string
    {
        if (! $name || ! str_starts_with($name, 'admin.')) {
            return null;
        }

        $rest = substr($name, 6);

        // admin.journals.pdf → journals; admin.vacancies.edit → vacancies; admin.subscribers.csv → subscribers
        return self::NAV[$rest] ?? self::NAV[explode('.', $rest)[0]] ?? null;
    }

    public static function forClass(string $class): ?string
    {
        return self::CLASSES[class_basename($class)] ?? null;
    }
}
