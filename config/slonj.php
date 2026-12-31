<?php

return [
    'vacancy_days' => 21,      // срок жизни публикации
    'vacancy_withdraw_grace_minutes' => 60, // снятие вакансии в этот срок после публикации возвращает публикацию на баланс
    // Доход «в ожидании» после оплаты (споры и возвраты). Пакеты вакансий признаются по публикациям (по окончании срока каждой вакансии, ключ 'plan' запасной),
    // месячные подписки — через 30 дней, годовые подписки и оплаты исполнителей — по месяцам.
    // Дни приоритета признаются по суткам (через 24 часа после начала каждых суток), годовые подписки — по 1/12 в месяц.
    'hold_days' => ['plan' => 21, 'subscription' => 30],
    // Налог на профессиональный доход (самозанятый), %: с физлиц и с юрлиц/ИП
    'tax' => ['individual' => 4, 'entity' => 6],

    // Кто указывается в записях журнала ПДн «Просмотрел» (ФИО ответственного за обработку ПДн), переменная PDN_ADMIN в .env
    'pdn_admin' => env('PDN_ADMIN'),
    'free_vacancies' => 2,     // бесплатные публикации после одобрения компании (один раз, дальше только платные пакеты)
    'subscription_carry_periods' => 1, // месяц подписки без единой вакансии переносится на столько периодов (один раз)
    'free_expire_months' => 12, // бесплатные публикации сгорают через столько месяцев после одобрения компании
    'monthly_free' => 0,       // ежемесячное пополнение бесплатной публикации выключено (0); 1 — включить, как раньше
    'priority_day_price_option' => 1, // цена суток приоритета берётся из тарифа на 1 день (boost_options)
    'priority_min_days_left' => 5,    // если до конца публикации осталось меньше дней, приоритет применить нельзя
    // Реквизиты исполнителя для инвойсов (самозанятый, НПД). Заполняются в .env
    'seller' => [
        'name' => env('SELLER_NAME', 'Фамилия Имя Отчество'),
        'inn' => env('SELLER_INN', ''),
        'status' => 'Самозанятый, плательщик налога на профессиональный доход',
        'email' => env('SELLER_EMAIL', env('MAIL_FROM_ADDRESS', '')),
        'site' => env('SELLER_SITE', 'мена.рф'),
    ],
    'pack_months' => 12,       // срок действия неиспользованных разовых пакетов, месяцев

    // Вход в админку: отдельный домен и разрешённые IP. Значения из .env важнее настроек в админке
    // (на случай, если доступ к админке потерян): ADMIN_HOST=admin.мена.рф, ADMIN_IPS="1.2.3.4 5.6.7.0/24".
    'admin_host' => env('ADMIN_HOST'),
    'admin_ips' => env('ADMIN_IPS'),

    // Материалы сторонних авторов (шрифты, изображения и т.п.): страница «Материалы и благодарности» (/credits).
    // Обязательные обратные ссылки (например, TD Afisha) указываются здесь.
    'credits' => [
        ['type' => 'Шрифт', 'name' => 'TD Afisha', 'author' => 'Tektov Dmitry', 'url' => 'https://tektovdmitry.ru/', 'license' => 'Бесплатная лицензия для личного и коммерческого использования, с обратной ссылкой на автора', 'where' => 'Заголовки и подзаголовки шапок'],
        ['type' => 'Шрифт', 'name' => 'Carlito', 'author' => 'Łukasz Dziedzic (tyPoland)', 'url' => 'https://fonts.google.com/specimen/Carlito', 'license' => 'SIL Open Font License 1.1', 'where' => 'Основной текст сайта (если у посетителя нет Calibri)'],
        ['type' => 'Шрифт', 'name' => 'Ubuntu', 'author' => 'Dalton Maag', 'url' => 'https://fonts.google.com/specimen/Ubuntu', 'license' => 'Ubuntu Font Licence 1.0', 'where' => 'Запасной шрифт основного текста'],
        ['type' => 'Шрифты', 'name' => 'Onest, Manrope, Golos Text, Wix Madefor Text, Oswald, Roboto Slab, Poiret One, Jost, Playfair Display, PT Serif, Literata, JetBrains Mono', 'author' => 'Авторы указаны на Google Fonts', 'url' => 'https://fonts.google.com/', 'license' => 'SIL Open Font License 1.1', 'where' => 'Отдельные темы оформления'],
    ],

    // ---- Услуги (исполнители и заказчики) ----
    'executor' => [
        'base_price_kopecks' => 59000,              // 590 ₽ за 30 дней
        'discounts' => [1 => 0],                    // один тариф на 30 дней (3 и 6 месяцев выключены)
        'period_days' => 30,                        // «месяц» исполнителя — 30 дней
        'trial_days' => 30,                         // первые 30 дней бесплатно, один раз на профиль
        'max_services' => 10,                       // услуг (публикаций) у одного исполнителя
        'catalog_per_page' => 15,
    ],

    // Реквизиты оператора на страницах «Правовые документы» и «Тарифы» (самозанятый: ФИО, ИНН, e-mail)
    // Журнал ботов, скриптов и подозрительных клиентов (IP + User-Agent), страница «Трафик → Боты и скрипты»
    'bots' => [
        'log' => (bool) env('BOTS_LOG', true),
        'keep_days' => (int) env('BOTS_KEEP_DAYS', 90),
    ],

    // История нагрузки сервера (Админка → Сервер): замер каждые 10 секунд
    'server_metrics' => [
        'enabled' => (bool) env('SERVER_METRICS', true),
        'keep_days' => (int) env('SERVER_METRICS_KEEP_DAYS', 7),
    ],

    'operator' => [
        'name' => env('OPERATOR_NAME'),
        'inn' => env('OPERATOR_INN'),
        'email' => env('OPERATOR_EMAIL'),
    ],

    // Изображение в шапке: публичная ссылка на файл (S3). Режим: cover | tile | blur; плотность затемнения 30–90 %.
    'hero' => [
        'url' => env('HERO_IMAGE_URL'),
        'mode' => env('HERO_IMAGE_MODE'),
        'overlay' => env('HERO_IMAGE_OVERLAY'),
    ],

    // Фото исполнителей. Диск берётся из .env: сейчас локальный 'public' (storage/app/public), позже 's3' без правок кода.
    'media' => [
        'disk' => env('MEDIA_DISK', 'public'),
        'acl' => (bool) env('MEDIA_ACL', true), // false — если хранилище не принимает ACL при загрузке (ошибка AccessDenied/NotImplemented на public-read)
        'photos_dir' => 'executors/photos',
        'photo_size' => 512,          // сторона квадрата после обработки, px
        'photo_max_kb' => 5120,       // максимум загружаемого файла
        'photo_max_pixels' => 40_000_000,
        // Фото в чате закрытые: лежат на приватном диске и отдаются только участникам беседы (и админу по жалобе)
        'chat_disk' => env('CHAT_DISK', 'local'),
        'chat_dir' => 'chat',
        'chat_image_side' => 1600,
        // Галерея работ исполнителя (публичные фото)
        'works_dir' => 'executors/works',
        'requests_dir' => 'requests/photos',
        'mini_size' => 96,            // очень маленькое фото исполнителя для списков, px
        'logos_dir' => 'companies/logos',
        'logo_side' => 160,           // логотип компании, длинная сторона, px
        'work_side' => 1600,          // большое фото, длинная сторона, px
        'work_thumb' => 480,          // превью, длинная сторона, px
        'works_max' => 60,            // работ на исполнителя
        'work_photos_max' => 5,       // фото в одной работе
        'work_sections_max' => 12,
    ],

    // Чаты исполнителей и заказчиков
    'chat' => [
        'max_length' => 2000,
        'per_minute' => 20,           // сообщений в минуту от одного пользователя
        'mail_per_minute' => 10,      // писем о новых сообщениях в минуту на одного получателя
        'mail_cooldown_min' => 10,    // не чаще одного письма по одной беседе за это время
        'complaints_per_day' => 5,
    ],

    // Город по умолчанию, пока посетитель его не подтвердил
    'geo' => [
        'default_city' => 'Москва',
        // Города, которые показываются первыми в окне выбора города (по порядку)
        'popular' => ['Москва', 'Санкт-Петербург', 'Владимир', 'Екатеринбург', 'Новосибирск', 'Казань', 'Нижний Новгород', 'Краснодар', 'Самара', 'Ростов-на-Дону', 'Уфа', 'Челябинск'],
    ],

    // Город по IP через DaData (iplocate). IP_CITY=true включает; ключи только в .env
    'ip_city' => [
        'enabled' => (bool) env('IP_CITY', false),
        'key' => env('DADATA_API_KEY'),
        'secret' => env('DADATA_SECRET_KEY'),
        'keep_months' => 12,
        'query_private' => (bool) env('IP_CITY_LOCAL', false), // спрашивать сервис и для 127.0.0.1 и частных сетей (проверка ключей)
    ],

    // Заявки и заказы
    'requests' => [
        'days' => 21,                 // срок жизни заявки на доске; потом её можно опубликовать снова
        'max_open' => 10,             // одновременно открытых заявок у одного заказчика
        'max_responses' => 30,        // откликов на одну заявку
        'per_page' => 15,
        'photos_max' => 5,            // фото в одной заявке (загруженные удалить нельзя)
        'create_per_day' => 10,       // новых заявок в сутки от одного заказчика
    ],
    'orders' => [
        'auto_confirm_days' => 30,    // если заказчик не подтвердил выполнение, заказ закрывается сам через столько дней
        'extend_days' => 30,          // на сколько дней заказчик может продлить проверку
        'max_extensions' => 3,        // сколько раз можно продлевать
        'reminder_days' => [7, 1],    // напоминать заказчику за столько дней до автозакрытия
    ],

    // Регистрация исполнителей и заказчиков только с российских почтовых адресов.
    // Допускаются домены в зонах из 'tlds' и отдельные домены из 'domains' (российские сервисы не в зоне .ru).
    'errors' => [
        // Куда дополнительно отправлять письмо, когда посетитель нажал «Отправить разработчикам» (пусто — только админка)
        'notify_email' => env('ERROR_REPORT_EMAIL'),
    ],

    'ru_email' => [
        'tlds' => ['ru', 'su', 'рф', 'xn--p1ai'],
        'domains' => ['yandex.com'],
        // Домены-«двойники» известных почтовых сервисов, где почты на самом деле нет (gmail.ru и подобные)
        'blocked' => ['gmail.ru', 'google.ru', 'googlemail.ru', 'yahoo.ru', 'hotmail.ru', 'outlook.ru', 'icloud.ru', 'apple.ru', 'protonmail.ru', 'proton.ru', 'example.ru', 'test.ru'],
        // Почтовые сервисы общего пользования: адрес на них не подтверждает компанию, даже если домен указан как её сайт
        'public' => ['gmail.com', 'googlemail.com', 'mail.ru', 'inbox.ru', 'list.ru', 'bk.ru', 'internet.ru', 'yandex.ru', 'yandex.com', 'yandex.by', 'yandex.kz', 'yandex.ua', 'ya.ru', 'rambler.ru', 'lenta.ru', 'autorambler.ru', 'myrambler.ru', 'ro.ru', 'qip.ru', 'nm.ru', 'km.ru', 'pochta.ru', 'outlook.com', 'hotmail.com', 'live.com', 'msn.com', 'yahoo.com', 'ymail.com', 'icloud.com', 'me.com', 'mac.com', 'aol.com', 'proton.me', 'protonmail.com', 'pm.me', 'gmx.com', 'gmx.de', 'web.de', 'zoho.com', 'mail.com', 'tutanota.com', 'tuta.io', 'fastmail.com', 'ukr.net', 'i.ua', 'meta.ua', 'tut.by', '163.com', '126.com', 'qq.com'],
        // Настоящие домены, похожие на mail.ru, yandex.ru и др., которые не считать опечаткой (например 'main.ru')
        'typo_ignore' => [],
        // Проверять, что у домена есть почтовый сервер (запись MX) в DNS
        'check_dns' => env('EMAIL_CHECK_DNS', true),
    ],

    // Документы сайта. Файлы лежат в public/docs/: чтобы заменить заглушку, положите настоящий PDF с тем же именем.
    'documents' => [
        'privacy' => ['title' => 'Политика конфиденциальности', 'file' => 'privacy-policy.pdf', 'about' => 'Какие персональные данные собирает сайт, зачем, где хранит, кому передаёт и как их удалить или получить копию.'],
        'terms' => ['title' => 'Пользовательское соглашение', 'file' => 'terms.pdf', 'about' => 'Основные правила пользования сайтом: регистрация, аккаунт, публикации, переписка, ответственность сторон.'],
        'consent' => ['title' => 'Согласие на обработку персональных данных', 'file' => 'personal-data-consent.pdf', 'about' => 'Согласие на обработку персональных данных, которое вы даёте при регистрации: состав данных, цели и срок.'],
        'distribution' => ['title' => 'Согласие на распространение персональных данных', 'file' => 'distribution-consent.pdf', 'about' => 'Согласие на публикацию данных профиля (имя, название магазина), чтобы их видели посетители сайта.'],
        'cookies' => ['title' => 'Политика использования cookie', 'file' => 'cookies-policy.pdf', 'about' => 'Какие cookie и данные браузера использует сайт, зачем они нужны и как их отключить.'],
        'offer' => ['title' => 'Оферта на размещение объявлений', 'file' => 'offer.pdf', 'about' => 'Договор на платное размещение: два объявления в месяц бесплатно, сверх лимита — оплата за каждое объявление, сроки, чеки.'],
        'listing_rules' => ['title' => 'Правила размещения объявлений', 'file' => 'listing-rules.pdf', 'about' => 'Что можно и что нельзя продавать и публиковать, требования к фото, как проходит модерация.'],
        'safety' => ['title' => 'Правила безопасного общения', 'file' => 'safety-rules.pdf', 'about' => 'Как безопасно общаться и договариваться с другими пользователями, признаки мошенничества и как пожаловаться.'],
        'recommendations' => ['title' => 'Правила применения рекомендательных технологий', 'file' => 'recommendations.pdf', 'about' => 'Как сайт подбирает и сортирует объявления, какие сведения при этом учитываются.'],
        'mailing' => ['title' => 'Согласие на получение рассылки', 'file' => 'mailing-consent.pdf', 'about' => 'Необязательное согласие на письма с предложениями сайта и как от них отписаться.'],
        'refund' => ['title' => 'Условия возврата платежей', 'file' => 'refund-policy.pdf', 'about' => 'Когда и как вернуть деньги за размещение: полностью, частично, сроки и порядок заявления.'],
    ],

    // Вход с кодом из письма (отключается TWO_FACTOR=false; при MAIL_MAILER=log/array выключен автоматически)
    'two_factor' => env('TWO_FACTOR', true),

    // JSON со списком запрещённых слов (создаёт администратор на сервере, см. storage/app/profanity.example.json)
    'profanity_file' => env('PROFANITY_FILE', storage_path('app/profanity.json')),

    // Версия текстов согласия и политики; сохраняется у пользователя при регистрации
    'consent_version' => '2026-12-03',

    // Неподтверждённые аккаунты удаляются полностью через столько дней (команда users:prune-unverified, каждую ночь)
    'unverified_prune_days' => (int) env('UNVERIFIED_PRUNE_DAYS', 7),
];
