<?php

declare(strict_types=1);

return [
    'app_name' => 'Troca e Doa',
    'base_url' => 'http://localhost:8000',
    'session_name' => 'trocaedoa_session',
    'database' => [
        'driver' => 'sqlite',
        'path' => dirname(__DIR__) . '/database/trocaedoa.sqlite',
    ],
];
