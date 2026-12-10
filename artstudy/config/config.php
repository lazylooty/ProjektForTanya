<?php
return [
    'app_name' => 'ArtStudy',
    'db' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: '5432',
        'name' => getenv('DB_NAME') ?: 'artstudy',
        'user' => getenv('DB_USER') ?: 'artstudy_app',
        'pass' => getenv('DB_PASS') ?: 'ArtStudyApp2026!',
    ],

    'monthly_fee' => 3000,
    'timezone' => 'Asia/Yekaterinburg',
];
