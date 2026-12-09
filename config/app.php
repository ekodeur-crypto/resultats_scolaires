<?php
/**
 * Configuration générale. Les valeurs viennent du fichier .env (voir .env.example).
 * Lecture ailleurs dans le code : config('app.timezone'), config('app.security.login_max_attempts'), etc.
 */

use App\Helpers\Env;

return [
    'name'     => Env::get('APP_NAME', 'Plateforme de résultats scolaires'),
    'env'      => Env::get('APP_ENV', 'production'),
    'debug'    => Env::bool('APP_DEBUG', false),
    'url'      => Env::get('APP_URL', ''),
    'key'      => Env::get('APP_KEY', ''),
    'timezone' => Env::get('APP_TIMEZONE', 'Africa/Lome'),
    'theme'    => Env::get('APP_THEME', 'rouge'),

    'session' => [
        'name'             => 'RS_SESSION',
        'idle_timeout'     => Env::int('SESSION_IDLE_MINUTES', 30) * 60,
        'absolute_timeout' => Env::int('SESSION_ABSOLUTE_HOURS', 8) * 3600,
    ],

    // Limitation des tentatives (fenêtres glissantes)
    'security' => [
        'login_max_attempts'      => 5,    // échecs max pour une même adresse e-mail...
        'login_max_attempts_ip'   => 20,   // ...ou depuis une même adresse IP
        'login_window_minutes'    => 15,
        'reset_max_per_email'     => 3,    // demandes de réinitialisation par adresse...
        'reset_max_per_ip'        => 10,   // ...ou par IP
        'reset_window_minutes'    => 60,
        'reset_token_minutes'     => 60,   // validité du lien de réinitialisation
        'password_min_length'     => 10,
    ],

    'install_enabled' => Env::bool('INSTALL_ENABLED', false),
    'install_token'   => Env::get('INSTALL_TOKEN', ''),

    'mail' => [
        'driver'       => Env::get('MAIL_DRIVER', 'log'),
        'host'         => Env::get('MAIL_HOST', ''),
        'port'         => Env::int('MAIL_PORT', 587),
        'username'     => Env::get('MAIL_USERNAME', ''),
        'password'     => Env::get('MAIL_PASSWORD', ''),
        'encryption'   => Env::get('MAIL_ENCRYPTION', 'tls'),
        'from_address' => Env::get('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
        'from_name'    => Env::get('MAIL_FROM_NAME', 'Résultats scolaires'),
    ],
];
