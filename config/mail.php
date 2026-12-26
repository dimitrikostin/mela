<?php

return [
    'default' => env('MAIL_MAILER', 'log'),
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => env('MAIL_TIMEOUT', 15),
        ],
        'log' => ['transport' => 'log', 'channel' => env('MAIL_LOG_CHANNEL')],
        'array' => ['transport' => 'array'],
    ],
    // Адрес для ответов на системные письма (обычно ящик поддержки). Пусто — ответы идут на адрес отправителя.
    'reply_to' => env('MAIL_REPLY_TO'),
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'noreply@xn--80ajsc.xn--p1ai'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Мела')),
    ],
];
