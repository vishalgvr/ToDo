<?php
declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'TaskFlow'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', ''), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'UTC'),
    'session_lifetime' => Env::int('SESSION_LIFETIME', 7200),
    'allow_registration' => Env::bool('ALLOW_REGISTRATION', false),
    'mail_from' => Env::get('MAIL_FROM', 'noreply@taskflow.local'),
    'mail_enabled' => Env::bool('MAIL_ENABLED', false),
];
