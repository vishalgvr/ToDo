<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\BaseAppController;
use App\Controllers\CalendarController;
use App\Controllers\DashboardController;
use App\Controllers\SettingsController;
use App\Core\Router;

/** @var Router $router */

// Auth routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/logout', [AuthController::class, 'logout']);

// Primary app pages
$router->get('/', [BaseAppController::class, 'redirectHome']);
$router->get('/my-day', [DashboardController::class, 'myDay']);
$router->get('/important', [DashboardController::class, 'important']);
$router->get('/planned', [DashboardController::class, 'planned']);
$router->get('/all', [DashboardController::class, 'all']);
$router->get('/completed', [DashboardController::class, 'completed']);
$router->get('/lists/{id}', [DashboardController::class, 'listView']);
$router->get('/calendar', [CalendarController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'stats']);
$router->get('/stats', [DashboardController::class, 'stats']);
$router->get('/settings', [SettingsController::class, 'index']);
