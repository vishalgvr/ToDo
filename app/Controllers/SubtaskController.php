<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Subtask;
use App\Models\Task;

final class SubtaskController
{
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

        $title = Validator::cleanString((string) $request->input('title', ''), 255);
        if ($title === '') {
            Response::json(['success' => false, 'message' => 'Checklist item cannot be empty.'], 422);
        }

        $id = Subtask::create($tid, $userId, $title);

        Response::json([
            'success' => true,
            'message' => 'Checklist item added.',
            'subtask' => Subtask::findByIdForUser($id, $userId),
            'progress' => Subtask::progressForTask($tid, $userId),
        ], 201);
    }

    public function update(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $sid = (int) $id;
        $existing = Subtask::findByIdForUser($sid, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Checklist item not found.'], 404);
        }

        $fields = [];
        $all = $request->all();
        if (array_key_exists('title', $all)) {
            $title = Validator::cleanString((string) $all['title'], 255);
            if ($title === '') {
                Response::json(['success' => false, 'message' => 'Checklist item cannot be empty.'], 422);
            }
            $fields['title'] = $title;
        }
        if (array_key_exists('is_completed', $all)) {
            $fields['is_completed'] = (bool) $all['is_completed'] ? 1 : 0;
        }

        Subtask::update($sid, $userId, $fields);

        Response::json([
            'success' => true,
            'subtask' => Subtask::findByIdForUser($sid, $userId),
            'progress' => Subtask::progressForTask((int) $existing['task_id'], $userId),
        ]);
    }

    public function destroy(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $sid = (int) $id;
        $existing = Subtask::findByIdForUser($sid, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Checklist item not found.'], 404);
        }

        Subtask::delete($sid, $userId);

        Response::json([
            'success' => true,
            'message' => 'Checklist item deleted.',
            'progress' => Subtask::progressForTask((int) $existing['task_id'], $userId),
        ]);
    }
}
