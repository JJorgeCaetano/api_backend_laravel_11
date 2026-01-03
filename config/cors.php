<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:5173', // Adicione esta linha com a porta da sua aplicação Vue
        'http://127.0.0.1:5173'
    
],
    'allowed_origins_patterns' => [],
    //'allowed_headers' => ['*'],
    'allowed_headers' => ['Content-Type', 'X-Requested-With',
     'Authorization', 'Accept', 'X-Device-Id',
    
    ],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
