<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Task;
use App\Models\TaskNote;

final class NoteController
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

        $content = Validator::cleanString((string) $request->input('content', ''), 5000);
        if ($content === '') {
            Response::json(['success' => false, 'message' => 'Note content cannot be empty.'], 422);
        }

        $id = TaskNote::create($tid, $userId, $content);

        Response::json([
            'success' => true,
            'message' => 'Note added.',
            'note' => TaskNote::findByIdForUser($id, $userId),
            'notes' => TaskNote::allForTask($tid, $userId),
        ], 201);
    }

    public function update(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $nid = (int) $id;
        $existing = TaskNote::findByIdForUser($nid, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Note not found.'], 404);
        }

        $content = Validator::cleanString((string) $request->input('content', ''), 5000);
        if ($content === '') {
            Response::json(['success' => false, 'message' => 'Note content cannot be empty.'], 422);
        }

        TaskNote::update($nid, $userId, $content);

        Response::json([
            'success' => true,
            'message' => 'Note updated.',
            'note' => TaskNote::findByIdForUser($nid, $userId),
        ]);
    }

    public function destroy(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $nid = (int) $id;
        $existing = TaskNote::findByIdForUser($nid, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Note not found.'], 404);
        }

        TaskNote::delete($nid, $userId);

        Response::json([
            'success' => true,
            'message' => 'Note deleted.',
        ]);
    }
}
