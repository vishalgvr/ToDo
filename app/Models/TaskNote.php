<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class TaskNote
{
    public static function allForTask(int $taskId, int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, task_id, content, created_at, updated_at
             FROM task_notes
             WHERE task_id = :task_id AND user_id = :user_id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['task_id' => $taskId, 'user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function findByIdForUser(int $id, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM task_notes WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(int $taskId, int $userId, string $content): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO task_notes (task_id, user_id, content)
             VALUES (:task_id, :user_id, :content)'
        );
        $stmt->execute([
            'task_id' => $taskId,
            'user_id' => $userId,
            'content' => trim($content),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, int $userId, string $content): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE task_notes SET content = :content WHERE id = :id AND user_id = :user_id'
        );
        return $stmt->execute([
            'content' => trim($content),
            'id' => $id,
            'user_id' => $userId,
        ]);
    }

    public static function delete(int $id, int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            'DELETE FROM task_notes WHERE id = :id AND user_id = :user_id'
        );
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
