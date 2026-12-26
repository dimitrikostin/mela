<?php

return [
    // fake — тестовая оплата кнопкой; для реального провайдера позже добавим драйвер
    'payments' => [
        'driver' => env('PAYMENTS_DRIVER', 'fake'),
        // На боевом сервере тестовая оплата (кнопка «Оплатить» без денег) выключена, пока не включён тестовый режим с опцией оплаты или этот флаг
        'allow_fake_in_production' => (bool) env('PAYMENTS_ALLOW_FAKE', false),
    ],

    // Robokassa. Включение и тест/боевой режим — в админке («Тестовый режим» → Robokassa). Пароли только здесь, в .env.
    'robokassa' => [
        'login' => env('ROBOKASSA_LOGIN'),
        // Боевые пароли №1 (форма оплаты, SuccessURL), №2 (ResultURL, проверка статуса), №3 (API возвратов)
        'password1' => env('ROBOKASSA_PASSWORD1'),
        'password2' => env('ROBOKASSA_PASSWORD2'),
        'password3' => env('ROBOKASSA_PASSWORD3'),
        // Пароли для тестовых платежей (IsTest=1)
        'test_password1' => env('ROBOKASSA_TEST_PASSWORD1'),
        'test_password2' => env('ROBOKASSA_TEST_PASSWORD2'),
        // Режим, закреплённый за сервером: test — только тестовые платежи (dev), live — только реальные (боевой), пусто — выбирается в админке
        'mode' => env('ROBOKASSA_MODE'),
        // Передавать свои адреса возврата покупателя (SuccessUrl2, FailUrl2): нужно на dev, т. к. в магазине прописаны адреса боевого сайта
        'own_callbacks' => (bool) env('ROBOKASSA_OWN_CALLBACKS', false),
        // Только на боевом: адрес dev-сайта (https://dev.мела.рф). Уведомления и возвраты покупателя, которые боевой сайт
        // не смог принять (тестовые платежи dev), пересылаются туда; подпись проверяет dev своими тестовыми паролями
        'relay_base' => env('ROBOKASSA_RELAY_BASE'),
        // Алгоритм подписи — как в технических настройках магазина: md5, sha1, sha256, sha384, sha512, ripemd160
        'hash' => env('ROBOKASSA_HASH', 'md5'),
        // Фискализация (54-ФЗ, Robokassa как облачная касса): система налогообложения (пусто — основная из настроек магазина) и ставка НДС
        'sno' => env('ROBOKASSA_SNO'),
        'tax' => env('ROBOKASSA_TAX', 'none'),
        // Как отправлять JWT в API возвратов сначала: raw (строка как есть, по документации) или json (строка в кавычках); при непонятном ответе пробуется второй
        'refund_body' => env('ROBOKASSA_REFUND_BODY', 'raw'),
        'timeout' => (int) env('ROBOKASSA_TIMEOUT', 15),
    ],
];
