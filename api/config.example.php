<?php

return [
    'database' => [
        'host' => 'localhost',
        'name' => 'bliss_momentos',
        'user' => 'admin',
        'password' => 'supteclab',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'to' => 'contato@seudominio.com',
        'from' => 'no-reply@seudominio.com',
        'from_name' => 'Bliss Momentos',
        'subject_prefix' => '[Bliss Momentos]',
        'admin_url' => 'https://blissmomentos.site/admin/orcamentos',
    ],
    'whatsapp' => [
        'enabled' => true,
        'api_url' => 'http://127.0.0.1:8000',
        'recipient_phone' => '5521999999999',
        'timeout_seconds' => 8,
    ],
    'app' => [
        'session_name' => 'BLISS_ADMIN',
        'allowed_origin' => 'https://blissmomentos.site',
    ],
];