<?php

return [
    'ai' => [
        'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('AI_API_KEY', ''),
        'models' => [
            'router' => env('AI_MODEL_ROUTER', 'deepseek-v4.1-flash'),
            'research' => env('AI_MODEL_RESEARCH', 'deepseek-v4-pro'),
            'ops' => env('AI_MODEL_OPS', 'glm-5.2'),
        ],
        'daily_token_limit' => (int) env('AI_DAILY_TOKEN_LIMIT', 2000000),
        'token_warn_percent' => (int) env('AI_TOKEN_WARN_PERCENT', 80),
        'max_steps' => (int) env('AI_MAX_STEPS', 15),
        'max_review_rounds' => (int) env('AI_MAX_REVIEW_ROUNDS', 2),
        'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 90),
    ],

    'whatsapp' => [
        'gowa_base_url' => env('GOWA_BASE_URL', 'http://gowa:3000'),
        'gowa_basic_auth' => env('GOWA_BASIC_AUTH', ''),
        'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET', ''),
        'owner_number' => env('WHATSAPP_OWNER_NUMBER', ''),
    ],

    'monitoring' => [
        'cpu_threshold' => (float) env('ALERT_CPU_PERCENT', 90),
        'ram_threshold' => (float) env('ALERT_RAM_PERCENT', 90),
        'disk_threshold' => (float) env('ALERT_DISK_PERCENT', 85),
        'ssl_days_threshold' => (int) env('ALERT_SSL_DAYS', 14),
        'retention_days' => 30,
    ],

    'server_actions' => [
        'allowed_actions' => [
            'restart_container',
            'check_logs',
            'backup',
        ],
        'allowed_containers' => [
            'zefocrew-app',
            'zefocrew-horizon',
            'zefocrew-scheduler',
            'zefocrew-nginx',
            'zefocrew-gowa',
        ],
        'approval_ttl_hours' => 24,
    ],

    'founder' => [
        'email' => env('FOUNDER_EMAIL', 'ceo@zefoton.com'),
        'password' => env('FOUNDER_PASSWORD', ''),
        'login_entrance_token' => env('LOGIN_ENTRANCE_TOKEN', ''),
    ],
];
