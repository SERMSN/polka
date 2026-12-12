<?php

declare(strict_types=1);

return [
    'inn_hash_key' => env('INN_HASH_KEY', 'dev-only-inn-hash-key-change-me'),

    'demo' => [
        'seller_public_id' => '0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f',
        'admin_password' => env('DEMO_ADMIN_PASSWORD'),
        'owner_password' => env('DEMO_OWNER_PASSWORD'),
        'user_password' => env('DEMO_USER_PASSWORD'),
    ],

    'impersonation' => [
        'read_only' => (bool) env('IMPERSONATION_READ_ONLY', true),
        'ttl_minutes' => (int) env('IMPERSONATION_SESSION_TTL', 60),
    ],

    'dashboard' => [
        'default_period_days' => 30,
        'max_period_days' => 366,
        'cache_seconds' => 300,
    ],
];
