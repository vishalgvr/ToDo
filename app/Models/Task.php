<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Task
{
    public static function findByIdForUser(int $taskId, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT t.*,
                    tl.name AS list_name,
                    tl.color AS list_color,
                    tl.icon AS list_icon,
                    (SELECT COUNT(*) FROM subtasks s WHERE s.task_id = t.id) AS subtask_total,
                    (SELECT COALESCE(SUM(s.is_completed), 0) FROM subtasks s WHERE s.task_id = t.id) AS subtask_completed,
                    (SELECT COUNT(*) FROM reminders r WHERE r.task_id = t.id AND r.status != 'dismissed') AS reminder_count,
                    (SELECT MIN(r.remind_at) FROM reminders r WHERE r.task_id = t.id AND r.status IN ('pending', 'notified')) AS next_reminder_at,
                    (SELECT COUNT(*) FROM task_notes n WHERE n.task_id = t.id) AS note_count
             FROM tasks t
             LEFT JOIN task_lists tl ON tl.id = t.list_id
             WHERE t.id = :id AND t.user_id = :user_id
             LIMIT 1"
        );
        $stmt->execute(['id' => $taskId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function findDetailedByIdForUser(int $taskId, int $userId): ?array
    {
        $task = self::findByIdForUser($taskId, $userId);
        if (!$task) {
            return null;
        }
        $task['subtasks'] = Subtask::allForTask($taskId, $userId);
        $task['reminders'] = Reminder::allForTask($taskId, $userId);
        $task['notes'] = TaskNote::allForTask($taskId, $userId);
        return $task;
    }

    public static function listForUser(int $userId, array $filters = []): array
    {
        $today = date('Y-m-d');
        $where = ['t.user_id = :user_id'];
        $params = ['user_id' => $userId];

        $view = $filters['view'] ?? 'all';
        switch ($view) {
            case 'my-day':
                $where[] = "(t.due_date = :today_md OR (t.is_my_day = 1 AND (t.my_day_date = :today_md2 OR t.my_day_date IS NULL)))";
                $params['today_md'] = $today;
                $params['today_md2'] = $today;
                break;
            case 'important':
                $where[] = 't.is_important = 1';
                break;
            case 'planned':
                $where[] = 't.due_date IS NOT NULL';
                if (empty($filters['include_completed'])) {
                    $where[] = "t.status != 'completed'";
                }
                break;
            case 'completed':
                $where[] = "t.status = 'completed'";
                break;
            case 'overdue':
                $where[] = "t.status != 'completed' AND t.due_date IS NOT NULL AND t.due_date < :today_od";
                $params['today_od'] = $today;
                break;
            case 'list':
                if (isset($filters['list_id']) && is_numeric($filters['list_id'])) {
                    $where[] = 't.list_id = :view_list_id';
                    $params['view_list_id'] = (int) $filters['list_id'];
                }
                break;
            case 'all':
            default:
                break;
        }

        // Additional explicit list filter
        if ($view !== 'list' && !empty($filters['list_id']) && is_numeric($filters['list_id'])) {
            $where[] = 't.list_id = :filter_list_id';
            $params['filter_list_id'] = (int) $filters['list_id'];
        }

        // Priority filter
        if (!empty($filters['priority']) && in_array($filters['priority'], ['low', 'medium', 'high'], true)) {
            $where[] = 't.priority = :priority';
            $params['priority'] = $filters['priority'];
        }

        // Status / smart filter dropdown
        $statusFilter = $filters['filter'] ?? ($filters['status'] ?? '');
        switch ($statusFilter) {
            case 'pending':
                $where[] = "t.status = 'pending'";
                break;
            case 'in_progress':
                $where[] = "t.status = 'in_progress'";
                break;
            case 'completed':
                $where[] = "t.status = 'completed'";
                break;
            case 'important':
                $where[] = 't.is_important = 1';
                break;
            case 'overdue':
                $where[] = "t.status != 'completed' AND t.due_date IS NOT NULL AND t.due_date < :today_fod";
                $params['today_fod'] = $today;
                break;
            case 'active':
                $where[] = "t.status != 'completed'";
                break;
            default:
                break;
        }

        // Live search across title, description, and task_notes
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(t.title LIKE :search1
                         OR COALESCE(t.description, '') LIKE :search2
                         OR EXISTS (
                             SELECT 1 FROM task_notes sn
                             WHERE sn.task_id = t.id AND sn.user_id = t.user_id AND sn.content LIKE :search3
                         ))";
            $like = '%' . $search . '%';
            $params['search1'] = $like;
            $params['search2'] = $like;
            $params['search3'] = $like;
        }

        // Date range filter (e.g. calendar or specific day)
        if (!empty($filters['date_from'])) {
            $where[] = 't.due_date >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 't.due_date <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        $sort = $filters['sort'] ?? 'due_date';
        $orderBy = match ($sort) {
            'priority' => "CASE t.status WHEN 'completed' THEN 1 ELSE 0 END ASC,
                           CASE t.priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END ASC,
                           t.due_date IS NULL ASC, t.due_date ASC, t.id DESC",
            'created_at' => "CASE t.status WHEN 'completed' THEN 1 ELSE 0 END ASC, t.created_at DESC, t.id DESC",
            'title' => "CASE t.status WHEN 'completed' THEN 1 ELSE 0 END ASC, LOWER(t.title) ASC, t.id DESC",
            'due_date' => "CASE t.status WHEN 'completed' THEN 1 ELSE 0 END ASC,
                           t.due_date IS NULL ASC, t.due_date ASC,
                           t.due_time IS NULL ASC, t.due_time ASC,
                           CASE t.priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END ASC",
            default => "CASE t.status WHEN 'completed' THEN 1 ELSE 0 END ASC, t.due_date IS NULL ASC, t.due_date ASC, t.id DESC",
        };

        $sql = "SELECT t.*,
                       tl.name AS list_name,
                       tl.color AS list_color,
                       tl.icon AS list_icon,
                       (SELECT COUNT(*) FROM subtasks s WHERE s.task_id = t.id) AS subtask_total,
                       (SELECT COALESCE(SUM(s.is_completed), 0) FROM subtasks s WHERE s.task_id = t.id) AS subtask_completed,
                       (SELECT COUNT(*) FROM reminders r WHERE r.task_id = t.id AND r.status != 'dismissed') AS reminder_count,
                       (SELECT MIN(r.remind_at) FROM reminders r WHERE r.task_id = t.id AND r.status IN ('pending', 'notified')) AS next_reminder_at,
                       (SELECT COUNT(*) FROM task_notes n WHERE n.task_id = t.id) AS note_count
                FROM tasks t
                LEFT JOIN task_lists tl ON tl.id = t.list_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY {$orderBy}";

        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . max(1, min(500, (int) $filters['limit']));
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map([self::class, 'hydrate'], $rows);
    }

    public static function overdueForUser(int $userId): array
    {
        return self::listForUser($userId, [
            'view' => 'overdue',
            'sort' => 'due_date',
        ]);
    }

    public static function upcomingDeadlines(int $userId, int $limit = 5): array
    {
        $today = date('Y-m-d');
        $stmt = Database::connection()->prepare(
            "SELECT t.id, t.title, t.due_date, t.due_time, t.priority, t.status, t.is_important,
                    tl.name AS list_name, tl.color AS list_color
             FROM tasks t
             LEFT JOIN task_lists tl ON tl.id = t.list_id
             WHERE t.user_id = :user_id
               AND t.status != 'completed'
               AND t.due_date IS NOT NULL
               AND t.due_date >= :today
             ORDER BY t.due_date ASC, t.due_time IS NULL ASC, t.due_time ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':today', $today, \PDO::PARAM_STR);
        $stmt->bindValue(':limit', max(1, min(20, $limit)), \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    public static function create(int $userId, array $data): int
    {
        $pdo = Database::connection();
        $status = $data['status'] ?? 'pending';
        $completedAt = $status === 'completed' ? date('Y-m-d H:i:s') : null;
        $isMyDay = !empty($data['is_my_day']) ? 1 : 0;
        $myDayDate = $isMyDay ? ($data['my_day_date'] ?? date('Y-m-d')) : null;

        $stmt = $pdo->prepare(
            'INSERT INTO tasks (
                user_id, list_id, title, description, due_date, due_time,
                priority, status, is_important, is_my_day, my_day_date,
                recurrence_type, recurrence_interval, recurrence_unit, recurrence_end_date,
                recurrence_source_id, completed_at
            ) VALUES (
                :user_id, :list_id, :title, :description, :due_date, :due_time,
                :priority, :status, :is_important, :is_my_day, :my_day_date,
                :recurrence_type, :recurrence_interval, :recurrence_unit, :recurrence_end_date,
                :recurrence_source_id, :completed_at
            )'
        );
        $stmt->execute([
            'user_id' => $userId,
            'list_id' => !empty($data['list_id']) ? (int) $data['list_id'] : null,
            'title' => trim((string) $data['title']),
            'description' => isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null,
            'due_date' => $data['due_date'] ?? null,
            'due_time' => $data['due_time'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'status' => $status,
            'is_important' => !empty($data['is_important']) ? 1 : 0,
            'is_my_day' => $isMyDay,
            'my_day_date' => $myDayDate,
            'recurrence_type' => $data['recurrence_type'] ?? 'none',
            'recurrence_interval' => max(1, (int) ($data['recurrence_interval'] ?? 1)),
            'recurrence_unit' => $data['recurrence_unit'] ?? 'day',
            'recurrence_end_date' => $data['recurrence_end_date'] ?? null,
            'recurrence_source_id' => $data['recurrence_source_id'] ?? null,
            'completed_at' => $completedAt,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $taskId, int $userId, array $fields): bool
    {
        $allowed = [
            'list_id', 'title', 'description', 'due_date', 'due_time',
            'priority', 'status', 'is_important', 'is_my_day', 'my_day_date',
            'recurrence_type', 'recurrence_interval', 'recurrence_unit',
            'recurrence_end_date', 'completed_at',
        ];
        $sets = [];
        $params = ['id' => $taskId, 'user_id' => $userId];

        foreach ($allowed as $col) {
            if (!array_key_exists($col, $fields)) {
                continue;
            }
            $sets[] = "{$col} = :{$col}";
            $params[$col] = $fields[$col];
        }

        if ($sets === []) {
            return false;
        }

        $sql = 'UPDATE tasks SET ' . implode(', ', $sets) . ' WHERE id = :id AND user_id = :user_id';
        $stmt = Database::connection()->prepare($sql);
        return $stmt->execute($params);
    }

    public static function delete(int $taskId, int $userId): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :user_id');
        return $stmt->execute(['id' => $taskId, 'user_id' => $userId]);
    }

    public static function countsForSidebar(int $userId): array
    {
        $today = date('Y-m-d');
        $stmt = Database::connection()->prepare(
            "SELECT
                SUM(CASE WHEN status != 'completed' AND (due_date = :t1 OR (is_my_day = 1 AND (my_day_date = :t2 OR my_day_date IS NULL))) THEN 1 ELSE 0 END) AS my_day,
                SUM(CASE WHEN status = 'completed' AND (due_date = :t3 OR (is_my_day = 1 AND (my_day_date = :t4 OR my_day_date IS NULL))) THEN 1 ELSE 0 END) AS my_day_completed,
                SUM(CASE WHEN status != 'completed' AND is_important = 1 THEN 1 ELSE 0 END) AS important,
                SUM(CASE WHEN status != 'completed' AND due_date IS NOT NULL THEN 1 ELSE 0 END) AS planned,
                SUM(CASE WHEN status != 'completed' THEN 1 ELSE 0 END) AS all_active,
                COUNT(*) AS all_total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status != 'completed' AND due_date IS NOT NULL AND due_date < :t5 THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress
             FROM tasks
             WHERE user_id = :user_id"
        );
        $stmt->execute([
            't1' => $today,
            't2' => $today,
            't3' => $today,
            't4' => $today,
            't5' => $today,
            'user_id' => $userId,
        ]);
        $row = $stmt->fetch() ?: [];

        $myDayPending = (int) ($row['my_day'] ?? 0);
        $myDayCompleted = (int) ($row['my_day_completed'] ?? 0);
        $myDayTotal = $myDayPending + $myDayCompleted;

        return [
            'my_day' => $myDayPending,
            'my_day_completed' => $myDayCompleted,
            'my_day_total' => $myDayTotal,
            'my_day_percent' => $myDayTotal > 0 ? (int) round(($myDayCompleted / $myDayTotal) * 100) : 0,
            'important' => (int) ($row['important'] ?? 0),
            'planned' => (int) ($row['planned'] ?? 0),
            'all' => (int) ($row['all_active'] ?? 0),
            'all_total' => (int) ($row['all_total'] ?? 0),
            'completed' => (int) ($row['completed'] ?? 0),
            'overdue' => (int) ($row['overdue'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'in_progress' => (int) ($row['in_progress'] ?? 0),
        ];
    }

    public static function hydrate(array $row): array
    {
        $today = date('Y-m-d');
        $row['id'] = (int) $row['id'];
        $row['user_id'] = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $row['list_id'] = isset($row['list_id']) && $row['list_id'] !== null ? (int) $row['list_id'] : null;
        $row['is_important'] = (int) ($row['is_important'] ?? 0);
        $row['is_my_day'] = (int) ($row['is_my_day'] ?? 0);
        $row['is_my_day_today'] = ($row['is_my_day'] === 1 && (($row['my_day_date'] ?? null) === $today || ($row['my_day_date'] ?? null) === null))
            || (($row['due_date'] ?? null) === $today);
        $row['is_overdue'] = ($row['status'] ?? '') !== 'completed'
            && !empty($row['due_date'])
            && $row['due_date'] < $today;
        $row['subtask_total'] = (int) ($row['subtask_total'] ?? 0);
        $row['subtask_completed'] = (int) ($row['subtask_completed'] ?? 0);
        $row['reminder_count'] = (int) ($row['reminder_count'] ?? 0);
        $row['note_count'] = (int) ($row['note_count'] ?? 0);
        $row['recurrence_interval'] = (int) ($row['recurrence_interval'] ?? 1);
        return $row;
    }

    public static function groupPlanned(array $tasks): array
    {
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $endOfWeek = date('Y-m-d', strtotime('+7 days'));

        $groups = [
            'overdue' => [],
            'today' => [],
            'tomorrow' => [],
            'this_week' => [],
            'later' => [],
        ];

        foreach ($tasks as $task) {
            $due = $task['due_date'] ?? null;
            if (!$due) {
                continue;
            }
            if (($task['status'] ?? '') !== 'completed' && $due < $today) {
                $groups['overdue'][] = $task;
            } elseif ($due === $today) {
                $groups['today'][] = $task;
            } elseif ($due === $tomorrow) {
                $groups['tomorrow'][] = $task;
            } elseif ($due > $tomorrow && $due <= $endOfWeek) {
                $groups['this_week'][] = $task;
            } else {
                $groups['later'][] = $task;
            }
        }

        return $groups;
    }
}
