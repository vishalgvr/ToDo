<?php
declare(strict_types=1);

// Support PHP built-in server static files directly
if (PHP_SAPI === 'cli-server') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $filePath = __DIR__ . $uriPath;
    if ($uriPath !== '/' && is_file($filePath)) {
        return false;
    }
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

$request = new Request();

// If database is not configured/installed yet, send browser visitors to install.php
if (!$request->isAjax() && $request->path() !== '/install.php' && !db_installed()) {
    Response::redirect('/install.php');
}

$router = new Router();

require BASE_PATH . '/routes/api.php';
require BASE_PATH . '/routes/web.php';

$router->dispatch($request);
