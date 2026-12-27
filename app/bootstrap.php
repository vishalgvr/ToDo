<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once BASE_PATH . '/app/Core/Helpers.php';

\App\Core\Env::load(BASE_PATH . '/.env');

$appConfig = require BASE_PATH . '/config/app.php';
date_default_timezone_set((string) ($appConfig['timezone'] ?? 'UTC'));

if (!empty($appConfig['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '0'); // Never leak raw stack traces into JSON responses; logged cleanly.
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

set_exception_handler(static function (Throwable $e): void {
    app_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 'error');
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $isApi = str_contains($accept, 'application/json')
        || str_contains($uri, '/api/')
        || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

    if (!headers_sent()) {
        http_response_code(500);
    }

    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => app_config('debug', false) ? $e->getMessage() : 'An unexpected server error occurred.',
        ]);
        exit;
    }

    echo \App\Core\View::render('errors/500', [
        'pageTitle' => 'Server Error',
        'message' => app_config('debug', false) ? $e->getMessage() : 'Something went wrong. Please check the logs or database configuration.',
    ], 'layouts/auth');
    exit;
});

if (PHP_SAPI !== 'cli') {
    \App\Core\Session::start((int) ($appConfig['session_lifetime'] ?? 7200));
}
