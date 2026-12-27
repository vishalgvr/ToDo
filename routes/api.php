<?php
declare(strict_types=1);

use App\Controllers\CalendarController;
use App\Controllers\ListController;
use App\Controllers\NoteController;
use App\Controllers\ReminderController;
use App\Controllers\SettingsController;
use App\Controllers\StatsController;
use App\Controllers\SubtaskController;
use App\Controllers\TaskController;
use App\Core\Router;

/** @var Router $router */

// Tasks API
$router->get('/api/tasks', [TaskController::class, 'index']);
$router->post('/api/tasks', [TaskController::class, 'store']);
$router->get('/api/tasks/{id}', [TaskController::class, 'show']);
$router->put('/api/tasks/{id}', [TaskController::class, 'update']);
$router->patch('/api/tasks/{id}', [TaskController::class, 'update']);
$router->delete('/api/tasks/{id}', [TaskController::class, 'destroy']);
$router->post('/api/tasks/{id}/complete', [TaskController::class, 'toggleComplete']);
$router->post('/api/tasks/{id}/important', [TaskController::class, 'toggleImportant']);
$router->post('/api/tasks/{id}/my-day', [TaskController::class, 'toggleMyDay']);

// Subtasks / Checklist API
$router->post('/api/tasks/{taskId}/subtasks', [SubtaskController::class, 'store']);
$router->put('/api/subtasks/{id}', [SubtaskController::class, 'update']);
$router->patch('/api/subtasks/{id}', [SubtaskController::class, 'update']);
$router->delete('/api/subtasks/{id}', [SubtaskController::class, 'destroy']);

// Task Notes API
$router->post('/api/tasks/{taskId}/notes', [NoteController::class, 'store']);
$router->put('/api/notes/{id}', [NoteController::class, 'update']);
$router->patch('/api/notes/{id}', [NoteController::class, 'update']);
$router->delete('/api/notes/{id}', [NoteController::class, 'destroy']);

// Reminders & Notifications API
$router->get('/api/notifications', [ReminderController::class, 'notifications']);
$router->post('/api/tasks/{taskId}/reminders', [ReminderController::class, 'store']);
$router->post('/api/reminders/{id}/dismiss', [ReminderController::class, 'dismiss']);
$router->post('/api/reminders/{id}/snooze', [ReminderController::class, 'snooze']);
$router->delete('/api/reminders/{id}', [ReminderController::class, 'destroy']);

// Custom Lists API
$router->get('/api/lists', [ListController::class, 'index']);
$router->post('/api/lists', [ListController::class, 'store']);
$router->put('/api/lists/{id}', [ListController::class, 'update']);
$router->patch('/api/lists/{id}', [ListController::class, 'update']);
$router->delete('/api/lists/{id}', [ListController::class, 'destroy']);

// Calendar & Stats API
$router->get('/api/calendar/events', [CalendarController::class, 'events']);
$router->get('/api/stats', [StatsController::class, 'index']);

// Settings API
$router->post('/api/settings/preferences', [SettingsController::class, 'updatePreferences']);
$router->put('/api/settings/preferences', [SettingsController::class, 'updatePreferences']);
$router->post('/api/settings/profile', [SettingsController::class, 'updateProfile']);
$router->post('/api/settings/password', [SettingsController::class, 'updatePassword']);
