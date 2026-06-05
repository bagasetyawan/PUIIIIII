<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure CORS settings for your application. This
    | configuration will be used to handle cross-origin requests.
    |
    */

    'paths' => ['api/*', 'uploads/*', 'uploads/*', 'sanctum/csrf-token'],
    
    'allowed_methods' => ['*'],
    
    'allowed_origins' => [
        'https://fraternal-eldercare-freckles.ngrok-free.dev',
        'https://skirt-smirk-imbecile.ngrok-free.dev',
        'http://localhost:3000',
        'http://localhost:8000',
        'http://192.168.56.1:3000',
        'http://192.168.56.1:8000',
    ],
    
    'allowed_origins_patterns' => [
        '/https:\/\/.*\.ngrok-free\.dev/',
    ],
    
    'allowed_headers' => ['*'],
    
    'exposed_headers' => [],
    
    'max_age' => 0,
    
    'supports_credentials' => false,
];
