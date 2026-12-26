<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false, // маршрут /storage/{path} для приватного диска не нужен и перехватывает /storage без ссылки (403)
            'throw' => false,
        ],
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('MEDIA_URL', '/storage'),
            'visibility' => 'public',
            'throw' => false,
        ],

        // Облачное хранилище S3 (REG.RU и любое S3-совместимое). Закрытый бакет «по ключам»: чаты, скриншоты поддержки, резервные копии.
        's3' => [
            'driver' => 's3',
            'key' => env('S3_KEY'),
            'secret' => env('S3_SECRET'),
            'region' => env('S3_REGION', 'us-east-1'),
            'bucket' => env('S3_BUCKET'),
            'endpoint' => env('S3_ENDPOINT', 'https://s3.regru.cloud'),
            'use_path_style_endpoint' => (bool) env('S3_PATH_STYLE', true),
            'visibility' => 'private',
            'throw' => true,
        ],

        // Публичный бакет для фото, логотипов и работ (адреса открываются без подписи). Нужен отдельный бакет с публичным чтением.
        's3_public' => [
            'driver' => 's3',
            'key' => env('S3_KEY'),
            'secret' => env('S3_SECRET'),
            'region' => env('S3_REGION', 'us-east-1'),
            'bucket' => env('S3_PUBLIC_BUCKET'),
            'endpoint' => env('S3_ENDPOINT', 'https://s3.regru.cloud'),
            'url' => env('S3_PUBLIC_URL'),
            'use_path_style_endpoint' => (bool) env('S3_PATH_STYLE', true),
            'visibility' => 'public',
            'throw' => true,
        ],
    ],
    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
