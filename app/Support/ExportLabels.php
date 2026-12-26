<?php

namespace App\Support;

/**
 * Человекочитаемое представление данных для выгрузки пользователю.
 * Показываем только перечисленные поля и под русскими подписями: внутренние идентификаторы, связи между
 * таблицами, служебные флаги и техническая информация пользователю не нужны и не выдаются.
 * Полные «сырые» данные получает только администратор (раздел «Удалённые пользователи»).
 */
class ExportLabels
{
    /** Поля, значение которых хранится в копейках: показываем в рублях. */
    private const MONEY = ['amount_kopecks', 'price_from_kopecks', 'price_kopecks', 'budget_kopecks'];

    /** Логические поля: Да / Нет. */
    private const BOOLS = ['works_remote', 'works_onsite', 'is_remote', 'is_hidden', 'auto_renew', 'auto_confirmed', 'is_admin', 'is_blocked'];

    /** Понятные названия кодов статусов и ролей. */
    private const VALUES = [
        'customer' => 'Заказчик', 'executor' => 'Исполнитель', 'company' => 'Компания', 'admin' => 'Администратор',
        'draft' => 'Черновик', 'pending' => 'Ожидает', 'moderation' => 'На проверке', 'published' => 'Опубликовано',
        'approved' => 'Одобрено', 'draft' => 'Заполняет профиль', 'rejected' => 'Отклонено', 'active' => 'Активно', 'blocked' => 'Заблокировано',
        'expired' => 'Истекло', 'archived' => 'В архиве', 'paid' => 'Оплачено', 'canceled' => 'Отменено',
        'cancelled' => 'Отменено', 'refunded' => 'Возврат', 'failed' => 'Не удалось', 'open' => 'Открыта',
        'closed' => 'Закрыта', 'completed' => 'Завершено', 'new' => 'Новое', 'accepted' => 'Принято',
        'declined' => 'Отклонено', 'in_progress' => 'В работе', 'resolved' => 'Решено', 'verified' => 'Проверено',
        'unverified' => 'Не проверено', 'ok' => 'Одобрено', 'review' => 'На проверке', 'hidden' => 'Скрыто',
        'text' => 'Сообщение', 'image' => 'Изображение', 'service' => 'Услуга', 'vacancy' => 'Вакансия',
        'executor_profile' => 'Исполнитель', 'request' => 'Заявка',
    ];

    /** @var array<string,array<string,string>> раздел выгрузки => [колонка => подпись] */
    private const MAP = [
        'account' => [
            'name' => 'Имя', 'email' => 'Почта', 'role' => 'Роль', 'email_verified_at' => 'Почта подтверждена',
            'consent_at' => 'Согласие на обработку данных', 'consent_version' => 'Версия документов при согласии',
            'mailing_consent_at' => 'Согласие на рассылку', 'consent_distribution_at' => 'Согласие на размещение данных',
            'created_at' => 'Дата регистрации',
        ],
        'company' => [
            'name' => 'Название', 'inn' => 'ИНН', 'ogrn' => 'ОГРН', 'website' => 'Сайт', 'contact_email' => 'Почта для связи',
            'phone' => 'Телефон', 'description' => 'Описание', 'verification_status' => 'Статус проверки',
            'verification_note' => 'Комментарий проверки', 'verified_at' => 'Дата проверки', 'created_at' => 'Дата создания',
        ],
        'company_changes' => ['changes' => 'Изменения', 'reviewed_at' => 'Дата проверки', 'created_at' => 'Дата отправки'],
        'vacancies' => [
            'title' => 'Название', 'description' => 'Описание', 'salary_from' => 'Зарплата от', 'salary_to' => 'Зарплата до',
            'currency' => 'Валюта', 'employment_type' => 'Тип занятости', 'work_format' => 'Формат работы', 'city' => 'Город',
            'external_url' => 'Ссылка', 'status' => 'Статус', 'moderation_note' => 'Комментарий проверки',
            'published_at' => 'Опубликовано', 'expires_at' => 'Действует до', 'views_count' => 'Просмотры', 'clicks_count' => 'Переходы',
            'created_at' => 'Создано',
        ],
        'payments' => [
            'purpose' => 'Назначение', 'amount_kopecks' => 'Сумма, руб.', 'currency' => 'Валюта', 'status' => 'Статус',
            'paid_at' => 'Оплачено', 'created_at' => 'Создан',
        ],
        'publication_credits' => ['source' => 'Источник', 'total' => 'Всего публикаций', 'used' => 'Использовано', 'expires_at' => 'Действуют до', 'created_at' => 'Дата'],
        'subscriptions' => [
            'status' => 'Статус', 'auto_renew' => 'Автопродление', 'starts_at' => 'Начало', 'current_period_end' => 'Оплачено до',
            'canceled_at' => 'Отменена', 'created_at' => 'Создана',
        ],
        'executor_profile' => [
            'legal_form' => 'Правовая форма', 'display_name' => 'Название в профиле', 'inn' => 'ИНН', 'city' => 'Город',
            'about' => 'О себе', 'experience_years' => 'Опыт, лет', 'phone' => 'Телефон', 'works_remote' => 'Работает удалённо',
            'works_onsite' => 'Работает на выезде', 'status' => 'Статус', 'rejection_reason' => 'Причина отклонения',
            'rating_avg' => 'Рейтинг', 'reviews_count' => 'Отзывов', 'views_count' => 'Просмотры профиля', 'created_at' => 'Создан',
        ],
        'services' => [
            'title' => 'Название', 'description' => 'Описание', 'price_from_kopecks' => 'Цена от, руб.', 'price_unit' => 'Единица цены',
            'status' => 'Статус', 'is_remote' => 'Удалённо', 'city' => 'Город', 'paid_until' => 'Оплачено до',
            'views_count' => 'Просмотры', 'moderation_note' => 'Комментарий проверки', 'created_at' => 'Создана',
        ],
        'works' => ['title' => 'Название', 'description' => 'Описание', 'is_hidden' => 'Скрыта', 'hidden_reason' => 'Причина скрытия', 'created_at' => 'Добавлена'],
        'work_photos' => ['moderation_status' => 'Статус проверки', 'moderation_note' => 'Комментарий проверки', 'created_at' => 'Загружено'],
        'work_sections' => ['title' => 'Название', 'created_at' => 'Создан'],
        'executor_payments' => ['months' => 'Месяцев', 'amount_kopecks' => 'Сумма, руб.', 'status' => 'Статус', 'paid_at' => 'Оплачено', 'created_at' => 'Создан'],
        'request_responses' => ['message' => 'Сообщение', 'price_kopecks' => 'Цена, руб.', 'status' => 'Статус', 'created_at' => 'Отправлен'],
        'requests' => [
            'title' => 'Название', 'description' => 'Описание', 'budget_kopecks' => 'Бюджет, руб.', 'city' => 'Город',
            'is_remote' => 'Удалённо', 'status' => 'Статус', 'expires_at' => 'Действует до', 'responses_count' => 'Откликов',
            'views_count' => 'Просмотры', 'created_at' => 'Создана',
        ],
        'orders' => [
            'title' => 'Название', 'price_kopecks' => 'Цена, руб.', 'status' => 'Статус', 'accepted_at' => 'Принят',
            'executor_done_at' => 'Исполнитель завершил', 'completed_at' => 'Завершён', 'closed_at' => 'Закрыт', 'created_at' => 'Создан',
        ],
        'reviews_written' => [
            'rating' => 'Оценка', 'comment' => 'Отзыв', 'reply' => 'Ответ исполнителя', 'replied_at' => 'Дата ответа',
            'dispute_note' => 'Комментарий оспаривания', 'disputed_at' => 'Оспорен', 'created_at' => 'Дата',
        ],
        'messages' => ['body' => 'Сообщение', 'kind' => 'Тип', 'created_at' => 'Отправлено'],
        'support' => ['body' => 'Сообщение', 'is_admin' => 'От поддержки', 'created_at' => 'Отправлено'],
        'complaints' => ['reason' => 'Причина', 'comment' => 'Комментарий', 'status' => 'Статус', 'resolved_at' => 'Рассмотрена', 'created_at' => 'Дата'],
        'favorites' => ['type' => 'Что', 'created_at' => 'Добавлено'],
        'notifications' => ['title' => 'Заголовок', 'body' => 'Текст', 'read_at' => 'Прочитано', 'created_at' => 'Дата'],
        'consents' => ['event' => 'Действие', 'ip' => 'IP-адрес', 'user_agent' => 'Браузер', 'created_at' => 'Дата'],
    ];

    /** Русское название файла для раздела (имя таблицы наружу не выдаём). */
    public static function fileName(string $title): string
    {
        $n = preg_replace('/[\\\\\/:*?"<>|]+/u', ' ', $title);

        return trim(preg_replace('/\s+/u', ' ', $n)) ?: 'Данные';
    }

    /**
     * @param  array<int,array<string,mixed>>  $rows
     * @return array<int,array<string,mixed>>
     */
    public static function present(string $key, array $rows): array
    {
        $map = self::MAP[$key] ?? [];
        $out = [];
        foreach ($rows as $row) {
            $r = [];
            foreach ($map as $col => $label) {
                if (! array_key_exists($col, $row) || $row[$col] === null || $row[$col] === '') {
                    continue;
                }
                $r[$label] = self::value($col, $row[$col]);
            }
            if ($r) {
                $out[] = $r;
            }
        }

        return $out;
    }

    private static function value(string $col, mixed $v): mixed
    {
        if (in_array($col, self::MONEY, true) && is_numeric($v)) {
            return number_format($v / 100, 2, ',', ' ');
        }
        if (in_array($col, self::BOOLS, true)) {
            return $v ? 'Да' : 'Нет';
        }
        if (is_string($v) && isset(self::VALUES[$v]) && in_array($col, ['status', 'role', 'kind', 'type', 'moderation_status', 'verification_status', 'legal_form'], true)) {
            return self::VALUES[$v];
        }
        if ($col === 'legal_form') {
            return ['selfemployed' => 'Самозанятый', 'ip' => 'ИП', 'ooo' => 'Организация'][$v] ?? $v;
        }
        if (is_string($v) && $v !== '' && ($v[0] === '{' || $v[0] === '[')) {
            $d = json_decode($v, true);
            if (is_array($d)) {
                return collect($d)->map(fn ($x, $k) => (is_int($k) ? '' : $k.': ').(is_scalar($x) ? $x : json_encode($x, JSON_UNESCAPED_UNICODE)))->implode('; ');
            }
        }

        return $v;
    }
}
