<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class TaskList
{
    public static function allForUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT tl.*,
                    COUNT(CASE WHEN t.status != 'completed' THEN 1 END) AS pending_count,
                    COUNT(CASE WHEN t.status = 'completed' THEN 1 END) AS completed_count,
                    COUNT(t.id) AS total_count
             FROM task_lists tl
             LEFT JOIN tasks t ON t.list_id = tl.id AND t.user_id = tl.user_id
             WHERE tl.user_id = :user_id
             GROUP BY tl.id
             ORDER BY tl.sort_order ASC, tl.name ASC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function findByIdForUser(int $listId, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT tl.*,
                    COUNT(CASE WHEN t.status != 'completed' THEN 1 END) AS pending_count,
                    COUNT(CASE WHEN t.status = 'completed' THEN 1 END) AS completed_count,
                    COUNT(t.id) AS total_count
             FROM task_lists tl
             LEFT JOIN tasks t ON t.list_id = tl.id AND t.user_id = tl.user_id
             WHERE tl.id = :id AND tl.user_id = :user_id
             GROUP BY tl.id
             LIMIT 1"
        );
        $stmt->execute(['id' => $listId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function existsForUser(int $listId, int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM task_lists WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['id' => $listId, 'user_id' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(int $userId, string $name, string $color = '#0C383B', string $icon = 'bi-list-task'): int
    {
        $pdo = Database::connection();
        $orderStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM task_lists WHERE user_id = :user_id');
        $orderStmt->execute(['user_id' => $userId]);
        $nextOrder = (int) $orderStmt->fetchColumn();

        $stmt = $pdo->prepare(
            'INSERT INTO task_lists (user_id, name, color, icon, sort_order)
             VALUES (:user_id, :name, :color, :icon, :sort_order)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => trim($name),
            'color' => $color,
            'icon' => $icon,
            'sort_order' => $nextOrder,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $listId, int $userId, string $name, string $color, string $icon = 'bi-list-task'): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE task_lists
             SET name = :name, color = :color, icon = :icon
             WHERE id = :id AND user_id = :user_id'
        );
        return $stmt->execute([
            'name' => trim($name),
            'color' => $color,
            'icon' => $icon,
            'id' => $listId,
            'user_id' => $userId,
        ]);
    }

    /**
     * Delete a custom list with explicit handling of its tasks:
     * - $action = 'move' moves tasks to $targetListId (or NULL for Unlisted)
     * - $action = 'delete' deletes all tasks belonging to the list
     */
    public static function deleteWithStrategy(int $listId, int $userId, string $action = 'move', ?int $targetListId = null): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if (!self::existsForUser($listId, $userId)) {
                $pdo->rollBack();
                return false;
            }

            if ($action === 'delete') {
                $delTasks = $pdo->prepare('DELETE FROM tasks WHERE list_id = :list_id AND user_id = :user_id');
                $delTasks->execute(['list_id' => $listId, 'user_id' => $userId]);
            } else {
                $destId = null;
                if ($targetListId !== null && $targetListId > 0 && $targetListId !== $listId) {
                    if (self::existsForUser($targetListId, $userId)) {
                        $destId = $targetListId;
                    }
                }
                $moveTasks = $pdo->prepare('UPDATE tasks SET list_id = :dest WHERE list_id = :list_id AND user_id = :user_id');
                $moveTasks->execute(['dest' => $destId, 'list_id' => $listId, 'user_id' => $userId]);
            }

            $delList = $pdo->prepare('DELETE FROM task_lists WHERE id = :id AND user_id = :user_id');
            $delList->execute(['id' => $listId, 'user_id' => $userId]);

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
