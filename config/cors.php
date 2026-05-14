<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    */

    // CRITIQUE : Il faut ajouter 'storage/*' pour que les images soient accessibles par React
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['*'], // Plus simple d'autoriser tout pour le développement

    'allowed_origins' => ['http://localhost:3000', 'http://localhost:3002'], // Ton URL React est correcte

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'], // Autorise tous les headers pour éviter les blocages

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];