<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Subtask
{
    public static function allForTask(int $taskId, int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, task_id, title, is_completed, sort_order, created_at, updated_at
             FROM subtasks
             WHERE task_id = :task_id AND user_id = :user_id
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['task_id' => $taskId, 'user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function findByIdForUser(int $id, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM subtasks WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(int $taskId, int $userId, string $title): int
    {
        $pdo = Database::connection();
        $orderStmt = $pdo->prepare(
            'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM subtasks WHERE task_id = :task_id AND user_id = :user_id'
        );
        $orderStmt->execute(['task_id' => $taskId, 'user_id' => $userId]);
        $nextOrder = (int) $orderStmt->fetchColumn();

        $stmt = $pdo->prepare(
            'INSERT INTO subtasks (task_id, user_id, title, is_completed, sort_order)
             VALUES (:task_id, :user_id, :title, 0, :sort_order)'
        );
        $stmt->execute([
            'task_id' => $taskId,
            'user_id' => $userId,
            'title' => trim($title),
            'sort_order' => $nextOrder,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, int $userId, array $fields): bool
    {
        $sets = [];
        $params = ['id' => $id, 'user_id' => $userId];

        if (array_key_exists('title', $fields)) {
            $sets[] = 'title = :title';
            $params['title'] = trim((string) $fields['title']);
        }
        if (array_key_exists('is_completed', $fields)) {
            $sets[] = 'is_completed = :is_completed';
            $params['is_completed'] = (int) (bool) $fields['is_completed'];
        }
        if (array_key_exists('sort_order', $fields)) {
            $sets[] = 'sort_order = :sort_order';
            $params['sort_order'] = (int) $fields['sort_order'];
        }

        if ($sets === []) {
            return false;
        }

        $sql = 'UPDATE subtasks SET ' . implode(', ', $sets) . ' WHERE id = :id AND user_id = :user_id';
        $stmt = Database::connection()->prepare($sql);
        return $stmt->execute($params);
    }

    public static function delete(int $id, int $userId): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM subtasks WHERE id = :id AND user_id = :user_id');
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public static function progressForTask(int $taskId, int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) AS total, COALESCE(SUM(is_completed), 0) AS completed
             FROM subtasks WHERE task_id = :task_id AND user_id = :user_id'
        );
        $stmt->execute(['task_id' => $taskId, 'user_id' => $userId]);
        $row = $stmt->fetch() ?: ['total' => 0, 'completed' => 0];
        $total = (int) $row['total'];
        $completed = (int) $row['completed'];
        return [
            'total' => $total,
            'completed' => $completed,
            'percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
        ];
    }
}
