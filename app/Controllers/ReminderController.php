<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Reminder;
use App\Models\Task;
use App\Services\ReminderService;

final class ReminderController
{
    public function notifications(Request $request): void
    {
        $userId = Auth::requireApi();
        Response::json([
            'success' => true,
            'notifications' => ReminderService::notificationsPayload($userId),
        ]);
    }

    public function store(Request $request, string $taskId): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $tid = (int) $taskId;
        if (!Task::findByIdForUser($tid, $userId)) {
            Response::json(['success' => false, 'message' => 'Task not found.'], 404);
        }

        $remindAt = Validator::validDateTime($request->input('remind_at'));
        if ($remindAt === null) {
            Response::json(['success' => false, 'message' => 'Please choose a valid reminder date and time.'], 422);
        }

        $channel = Validator::enumValue($request->input('channel', 'both'), ['both', 'web', 'browser', 'email'], 'both');
        $id = Reminder::create($tid, $userId, $remindAt, $channel);

        Response::json([
            'success' => true,
            'message' => 'Reminder scheduled.',
            'reminder_id' => $id,
            'reminders' => Reminder::allForTask($tid, $userId),
            'notifications' => ReminderService::notificationsPayload($userId),
        ], 201);
    }

    public function dismiss(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        Reminder::dismiss((int) $id, $userId);
        Response::json([
            'success' => true,
            'message' => 'Reminder dismissed.',
            'notifications' => ReminderService::notificationsPayload($userId),
        ]);
    }

    public function snooze(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $minutes = (int) $request->input('minutes', 30);
        Reminder::snooze((int) $id, $userId, $minutes);
        Response::json([
            'success' => true,
            'message' => "Reminder snoozed for {$minutes} minutes.",
            'notifications' => ReminderService::notificationsPayload($userId),
        ]);
    }

    public function destroy(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        Reminder::delete((int) $id, $userId);
        Response::json([
            'success' => true,
            'message' => 'Reminder removed.',
            'notifications' => ReminderService::notificationsPayload($userId),
        ]);
    }
}
