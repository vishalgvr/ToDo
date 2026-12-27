<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Core\Request;

$request = new Request();
$controller = new AuthController();

if ($request->method() === 'POST') {
    $controller->login($request);
} else {
    $controller->showLogin($request);
}
