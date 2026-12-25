<?php

return [

    'dadata' => [
        'token' => env('DADATA_TOKEN'),
        'secret' => env('DADATA_SECRET'),
        'ip_cache_hours' => (int) env('DADATA_IP_CACHE_HOURS', 24),
        'debug_ip' => env('GEO_DEBUG_IP'),
        'default_city' => env('GEO_DEFAULT_CITY', 'moskva'),
    ],

    'robokassa' => [
        'url' => 'https://auth.robokassa.ru/Merchant/Index.aspx',
        'login' => env('ROBOKASSA_LOGIN'),
        'password1' => env('ROBOKASSA_PASSWORD1'),
        'password2' => env('ROBOKASSA_PASSWORD2'),
        'test_password1' => env('ROBOKASSA_TEST_PASSWORD1'),
        'test_password2' => env('ROBOKASSA_TEST_PASSWORD2'),
        'test' => (bool) env('ROBOKASSA_TEST', true),
        'hash' => env('ROBOKASSA_HASH', 'md5'),
        'fiscal' => (bool) env('ROBOKASSA_FISCAL', false),
        'tax' => env('ROBOKASSA_TAX', 'none'),
        'sno' => env('ROBOKASSA_SNO', 'usn_income'),
        'culture' => 'ru',
    ],

];
