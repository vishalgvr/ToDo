<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Task;
use App\Models\TaskList;

final class ListController
{
    public function index(Request $request): void
    {
        $userId = Auth::requireApi();
        Response::json([
            'success' => true,
            'lists' => TaskList::allForUser($userId),
        ]);
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $name = Validator::cleanString((string) $request->input('name', ''), 100);
        if ($name === '') {
            Response::json(['success' => false, 'message' => 'List name is required.'], 422);
        }

        $color = Validator::validHexColor($request->input('color'), '#0C383B');
        $allowedIcons = [
            'bi-list-task', 'bi-briefcase', 'bi-megaphone', 'bi-person',
            'bi-rocket-takeoff', 'bi-kanban', 'bi-people', 'bi-telephone',
            'bi-cart', 'bi-bookmark', 'bi-lightning', 'bi-heart', 'bi-folder',
        ];
        $icon = in_array($request->input('icon'), $allowedIcons, true) ? (string) $request->input('icon') : 'bi-list-task';

        $listId = TaskList::create($userId, $name, $color, $icon);
        $list = TaskList::findByIdForUser($listId, $userId);

        Response::json([
            'success' => true,
            'message' => 'List created.',
            'list' => $list,
            'lists' => TaskList::allForUser($userId),
        ], 201);
    }

    public function update(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $listId = (int) $id;
        $existing = TaskList::findByIdForUser($listId, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'List not found.'], 404);
        }

        $name = Validator::cleanString((string) $request->input('name', $existing['name']), 100);
        if ($name === '') {
            Response::json(['success' => false, 'message' => 'List name cannot be empty.'], 422);
        }

        $color = Validator::validHexColor($request->input('color', $existing['color']), (string) $existing['color']);
        $allowedIcons = [
            'bi-list-task', 'bi-briefcase', 'bi-megaphone', 'bi-person',
            'bi-rocket-takeoff', 'bi-kanban', 'bi-people', 'bi-telephone',
            'bi-cart', 'bi-bookmark', 'bi-lightning', 'bi-heart', 'bi-folder',
        ];
        $icon = in_array($request->input('icon'), $allowedIcons, true) ? (string) $request->input('icon') : (string) $existing['icon'];

        TaskList::update($listId, $userId, $name, $color, $icon);

        Response::json([
            'success' => true,
            'message' => 'List updated.',
            'list' => TaskList::findByIdForUser($listId, $userId),
            'lists' => TaskList::allForUser($userId),
        ]);
    }

    public function destroy(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $listId = (int) $id;
        if (!TaskList::existsForUser($listId, $userId)) {
            Response::json(['success' => false, 'message' => 'List not found.'], 404);
        }

        $action = Validator::enumValue($request->input('action', 'move'), ['move', 'delete'], 'move');
        $targetListRaw = $request->input('target_list_id');
        $targetListId = is_numeric($targetListRaw) && (int) $targetListRaw > 0 ? (int) $targetListRaw : null;

        TaskList::deleteWithStrategy($listId, $userId, $action, $targetListId);

        Response::json([
            'success' => true,
            'message' => $action === 'delete'
                ? 'List and its tasks were deleted.'
                : 'List deleted and tasks were moved.',
            'lists' => TaskList::allForUser($userId),
            'counts' => Task::countsForSidebar($userId),
        ]);
    }
}
