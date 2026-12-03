<?php

declare(strict_types=1);

return [

    'enabled' => filter_var(env('LDAP_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'default' => env('LDAP_CONNECTION', 'default'),

    'connections' => [

        'default' => [
            'hosts' => [env('LDAP_HOST', '127.0.0.1')],
            'username' => env('LDAP_USERNAME'),
            'password' => env('LDAP_PASSWORD'),
            'port' => (int) env('LDAP_PORT', 389),
            'base_dn' => env('LDAP_BASE_DN'),
            'timeout' => (int) env('LDAP_TIMEOUT', 5),
            'use_tls' => filter_var(env('LDAP_TLS', false), FILTER_VALIDATE_BOOLEAN),
            'use_starttls' => filter_var(env('LDAP_STARTTLS', false), FILTER_VALIDATE_BOOLEAN),
            'use_sasl' => filter_var(env('LDAP_SASL', false), FILTER_VALIDATE_BOOLEAN),
            'sasl_options' => [],
        ],

    ],

    'logging' => [
        'enabled' => filter_var(env('LDAP_LOGGING', false), FILTER_VALIDATE_BOOLEAN),
        'channel' => env('LOG_CHANNEL', 'stack'),
        'level' => env('LOG_LEVEL', 'info'),
    ],

    'cache' => [
        'enabled' => filter_var(env('LDAP_CACHE', false), FILTER_VALIDATE_BOOLEAN),
        'driver' => env('CACHE_STORE', 'file'),
    ],

];
