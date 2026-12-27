<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\TaskList;
use App\Services\RecurrenceService;
use App\Services\StatsService;

final class TaskController
{
    public function index(Request $request): void
    {
        $userId = Auth::requireApi();
        $view = Validator::enumValue(
            $request->query('view', 'all'),
            ['my-day', 'important', 'planned', 'all', 'completed', 'overdue', 'list'],
            'all'
        );

        $filters = [
            'view' => $view,
            'list_id' => $request->query('list_id'),
            'priority' => $request->query('priority'),
            'filter' => $request->query('filter', 'all'),
            'search' => (string) $request->query('search', ''),
            'sort' => Validator::enumValue(
                $request->query('sort', 'due_date'),
                ['due_date', 'priority', 'created_at', 'title'],
                'due_date'
            ),
            'include_completed' => $request->query('include_completed') === '1',
        ];

        $tasks = Task::listForUser($userId, $filters);
        $payload = [
            'success' => true,
            'tasks' => $tasks,
            'counts' => Task::countsForSidebar($userId),
            'stats' => StatsService::getSummary($userId),
        ];

        if ($view === 'my-day') {
            $payload['overdue'] = Task::overdueForUser($userId);
        } elseif ($view === 'planned') {
            $payload['groups'] = Task::groupPlanned($tasks);
        }

        Response::json($payload);
    }

    public function show(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        $task = Task::findDetailedByIdForUser((int) $id, $userId);
        if (!$task) {
            Response::json(['success' => false, 'message' => 'Task not found.'], 404);
        }

        Response::json(['success' => true, 'task' => $task]);
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $title = Validator::cleanString((string) $request->input('title', ''), 255);
        if ($title === '') {
            Response::json(['success' => false, 'message' => 'Task title is required.'], 422);
        }

        $listIdRaw = $request->input('list_id');
        $listId = is_numeric($listIdRaw) && (int) $listIdRaw > 0 ? (int) $listIdRaw : null;
        if ($listId !== null && !TaskList::existsForUser($listId, $userId)) {
            Response::json(['success' => false, 'message' => 'Selected list does not exist.'], 422);
        }

        $dueDate = Validator::validDate($request->input('due_date'));
        $dueTime = Validator::validTime($request->input('due_time'));
        $priority = Validator::enumValue($request->input('priority', 'medium'), ['low', 'medium', 'high'], 'medium');
        $status = Validator::enumValue($request->input('status', 'pending'), ['pending', 'in_progress', 'completed'], 'pending');
        $isImportant = (bool) $request->input('is_important', false);
        $isMyDay = (bool) $request->input('is_my_day', false);

        $recurrenceType = Validator::enumValue(
            $request->input('recurrence_type', 'none'),
            ['none', 'daily', 'weekly', 'monthly', 'yearly', 'custom'],
            'none'
        );
        $recurrenceInterval = max(1, min(365, (int) $request->input('recurrence_interval', 1)));
        $recurrenceUnit = Validator::enumValue(
            $request->input('recurrence_unit', 'day'),
            ['day', 'week', 'month', 'year'],
            'day'
        );
        $recurrenceEndDate = Validator::validDate($request->input('recurrence_end_date'));

        $data = [
            'list_id' => $listId,
            'title' => $title,
            'description' => Validator::cleanString($request->input('description'), 5000),
            'due_date' => $dueDate,
            'due_time' => $dueTime,
            'priority' => $priority,
            'status' => $status,
            'is_important' => $isImportant ? 1 : 0,
            'is_my_day' => $isMyDay ? 1 : 0,
            'my_day_date' => $isMyDay ? date('Y-m-d') : null,
            'recurrence_type' => $recurrenceType,
            'recurrence_interval' => $recurrenceInterval,
            'recurrence_unit' => $recurrenceUnit,
            'recurrence_end_date' => $recurrenceEndDate,
        ];

        $taskId = Task::create($userId, $data);

        // Optional inline reminder on creation
        $remindAt = Validator::validDateTime($request->input('remind_at'));
        if ($remindAt !== null) {
            $channel = Validator::enumValue($request->input('reminder_channel', 'both'), ['both', 'web', 'browser', 'email'], 'both');
            Reminder::create($taskId, $userId, $remindAt, $channel);
        }

        $task = Task::findDetailedByIdForUser($taskId, $userId);
        Response::json([
            'success' => true,
            'message' => 'Task created successfully.',
            'task' => $task,
            'counts' => Task::countsForSidebar($userId),
            'lists' => TaskList::allForUser($userId),
            'stats' => StatsService::getSummary($userId),
        ], 201);
    }

    public function update(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $taskId = (int) $id;
        $existing = Task::findByIdForUser($taskId, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Task not found.'], 404);
        }

        $fields = [];
        $all = $request->all();

        if (array_key_exists('title', $all)) {
            $title = Validator::cleanString((string) $all['title'], 255);
            if ($title === '') {
                Response::json(['success' => false, 'message' => 'Task title cannot be empty.'], 422);
            }
            $fields['title'] = $title;
        }
        if (array_key_exists('description', $all)) {
            $desc = Validator::cleanString($all['description'], 5000);
            $fields['description'] = $desc !== '' ? $desc : null;
        }
        if (array_key_exists('list_id', $all)) {
            $listRaw = $all['list_id'];
            if ($listRaw === '' || $listRaw === null || $listRaw === '0') {
                $fields['list_id'] = null;
            } elseif (is_numeric($listRaw)) {
                $lid = (int) $listRaw;
                if (!TaskList::existsForUser($lid, $userId)) {
                    Response::json(['success' => false, 'message' => 'Invalid list selected.'], 422);
                }
                $fields['list_id'] = $lid;
            }
        }
        if (array_key_exists('due_date', $all)) {
            $fields['due_date'] = Validator::validDate($all['due_date']);
        }
        if (array_key_exists('due_time', $all)) {
            $fields['due_time'] = Validator::validTime($all['due_time']);
        }
        if (array_key_exists('priority', $all)) {
            $fields['priority'] = Validator::enumValue($all['priority'], ['low', 'medium', 'high'], (string) $existing['priority']);
        }
        if (array_key_exists('is_important', $all)) {
            $fields['is_important'] = (bool) $all['is_important'] ? 1 : 0;
        }
        if (array_key_exists('is_my_day', $all)) {
            $isMd = (bool) $all['is_my_day'];
            $fields['is_my_day'] = $isMd ? 1 : 0;
            $fields['my_day_date'] = $isMd ? date('Y-m-d') : null;
        }
        if (array_key_exists('recurrence_type', $all)) {
            $fields['recurrence_type'] = Validator::enumValue(
                $all['recurrence_type'],
                ['none', 'daily', 'weekly', 'monthly', 'yearly', 'custom'],
                'none'
            );
        }
        if (array_key_exists('recurrence_interval', $all)) {
            $fields['recurrence_interval'] = max(1, min(365, (int) $all['recurrence_interval']));
        }
        if (array_key_exists('recurrence_unit', $all)) {
            $fields['recurrence_unit'] = Validator::enumValue($all['recurrence_unit'], ['day', 'week', 'month', 'year'], 'day');
        }
        if (array_key_exists('recurrence_end_date', $all)) {
            $fields['recurrence_end_date'] = Validator::validDate($all['recurrence_end_date']);
        }

        $spawnedTaskId = null;
        if (array_key_exists('status', $all)) {
            $newStatus = Validator::enumValue($all['status'], ['pending', 'in_progress', 'completed'], (string) $existing['status']);
            $fields['status'] = $newStatus;
            if ($newStatus === 'completed' && $existing['status'] !== 'completed') {
                $fields['completed_at'] = date('Y-m-d H:i:s');
            } elseif ($newStatus !== 'completed') {
                $fields['completed_at'] = null;
            }
        }

        Database::beginTransaction();
        try {
            if ($fields !== []) {
                Task::update($taskId, $userId, $fields);
            }
            if (($fields['status'] ?? null) === 'completed' && $existing['status'] !== 'completed') {
                $fresh = Task::findByIdForUser($taskId, $userId);
                if ($fresh) {
                    $spawnedTaskId = RecurrenceService::spawnNextOccurrenceIfNeeded($fresh, $userId);
                }
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        Response::json([
            'success' => true,
            'message' => 'Task updated successfully.',
            'task' => Task::findDetailedByIdForUser($taskId, $userId),
            'next_occurrence_id' => $spawnedTaskId,
            'counts' => Task::countsForSidebar($userId),
            'lists' => TaskList::allForUser($userId),
            'stats' => StatsService::getSummary($userId),
        ]);
    }

    public function toggleComplete(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $taskId = (int) $id;
        $existing = Task::findByIdForUser($taskId, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Task not found.'], 404);
        }

        $completing = $existing['status'] !== 'completed';
        $newStatus = $completing ? 'completed' : 'pending';
        $spawnedTaskId = null;

        Database::beginTransaction();
        try {
            Task::update($taskId, $userId, [
                'status' => $newStatus,
                'completed_at' => $completing ? date('Y-m-d H:i:s') : null,
            ]);
            if ($completing) {
                $spawnedTaskId = RecurrenceService::spawnNextOccurrenceIfNeeded($existing, $userId);
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        $msg = $completing ? 'Task completed!' : 'Task reopened.';
        if ($spawnedTaskId !== null) {
            $msg = 'Task completed! Next recurring occurrence scheduled.';
        }

        Response::json([
            'success' => true,
            'message' => $msg,
            'task' => Task::findByIdForUser($taskId, $userId),
            'next_occurrence' => $spawnedTaskId ? Task::findByIdForUser($spawnedTaskId, $userId) : null,
            'counts' => Task::countsForSidebar($userId),
            'lists' => TaskList::allForUser($userId),
            'stats' => StatsService::getSummary($userId),
        ]);
    }

    public function toggleImportant(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $taskId = (int) $id;
        $existing = Task::findByIdForUser($taskId, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Task not found.'], 404);
        }

        $newVal = $existing['is_important'] ? 0 : 1;
        Task::update($taskId, $userId, ['is_important' => $newVal]);

        Response::json([
            'success' => true,
            'message' => $newVal ? 'Marked as important.' : 'Removed from important.',
            'task' => Task::findByIdForUser($taskId, $userId),
            'counts' => Task::countsForSidebar($userId),
            'stats' => StatsService::getSummary($userId),
        ]);
    }

    public function toggleMyDay(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $taskId = (int) $id;
        $existing = Task::findByIdForUser($taskId, $userId);
        if (!$existing) {
            Response::json(['success' => false, 'message' => 'Task not found.'], 404);
        }

        $today = date('Y-m-d');
        $currentlyInMyDay = (bool) $existing['is_my_day'] && ($existing['my_day_date'] === $today || $existing['my_day_date'] === null);
        $newVal = $currentlyInMyDay ? 0 : 1;

        Task::update($taskId, $userId, [
            'is_my_day' => $newVal,
            'my_day_date' => $newVal ? $today : null,
        ]);

        Response::json([
            'success' => true,
            'message' => $newVal ? 'Added to My Day.' : 'Removed from My Day.',
            'task' => Task::findByIdForUser($taskId, $userId),
            'counts' => Task::countsForSidebar($userId),
            'stats' => StatsService::getSummary($userId),
        ]);
    }

    public function destroy(Request $request, string $id): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $taskId = (int) $id;
        if (!Task::findByIdForUser($taskId, $userId)) {
            Response::json(['success' => false, 'message' => 'Task not found.'], 404);
        }

        Task::delete($taskId, $userId);

        Response::json([
            'success' => true,
            'message' => 'Task deleted.',
            'counts' => Task::countsForSidebar($userId),
            'lists' => TaskList::allForUser($userId),
            'stats' => StatsService::getSummary($userId),
        ]);
    }
}
