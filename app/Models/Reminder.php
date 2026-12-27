<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Reminder
{
    public static function allForTask(int $taskId, int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, task_id, remind_at, channel, is_sent, sent_at, status, created_at
             FROM reminders
             WHERE task_id = :task_id AND user_id = :user_id
             ORDER BY remind_at ASC'
        );
        $stmt->execute(['task_id' => $taskId, 'user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function create(int $taskId, int $userId, string $remindAt, string $channel = 'both'): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO reminders (task_id, user_id, remind_at, channel, is_sent, status)
             VALUES (:task_id, :user_id, :remind_at, :channel, 0, :status)'
        );
        $stmt->execute([
            'task_id' => $taskId,
            'user_id' => $userId,
            'remind_at' => $remindAt,
            'channel' => in_array($channel, ['both', 'web', 'browser', 'email'], true) ? $channel : 'both',
            'status' => 'pending',
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function delete(int $id, int $userId): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM reminders WHERE id = :id AND user_id = :user_id');
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public static function dismiss(int $id, int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE reminders SET status = 'dismissed', is_sent = 1, sent_at = COALESCE(sent_at, NOW())
             WHERE id = :id AND user_id = :user_id"
        );
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public static function snooze(int $id, int $userId, int $minutes = 30): bool
    {
        $minutes = max(5, min(10080, $minutes));
        $newTime = date('Y-m-d H:i:s', time() + ($minutes * 60));
        $stmt = Database::connection()->prepare(
            "UPDATE reminders
             SET remind_at = :remind_at, is_sent = 0, sent_at = NULL, status = 'pending'
             WHERE id = :id AND user_id = :user_id"
        );
        return $stmt->execute(['remind_at' => $newTime, 'id' => $id, 'user_id' => $userId]);
    }

    public static function activeForUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT r.id, r.task_id, r.remind_at, r.channel, r.is_sent, r.sent_at, r.status,
                    t.title AS task_title, t.due_date, t.due_time, t.priority, t.status AS task_status
             FROM reminders r
             INNER JOIN tasks t ON t.id = r.task_id
             WHERE r.user_id = :user_id
               AND r.status IN ('pending', 'notified')
               AND t.status != 'completed'
               AND r.remind_at <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
             ORDER BY r.remind_at ASC
             LIMIT 30"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function dueUnsentGlobal(): array
    {
        $stmt = Database::connection()->query(
            "SELECT r.*, t.title AS task_title, t.due_date, t.due_time, t.priority,
                    u.email AS user_email, u.name AS user_name,
                    COALESCE(us.email_notifications, 0) AS email_notifications
             FROM reminders r
             INNER JOIN tasks t ON t.id = r.task_id
             INNER JOIN users u ON u.id = r.user_id
             LEFT JOIN user_settings us ON us.user_id = r.user_id
             WHERE r.is_sent = 0
               AND r.status = 'pending'
               AND r.remind_at <= NOW()
               AND t.status != 'completed'
             ORDER BY r.remind_at ASC
             LIMIT 200"
        );
        return $stmt->fetchAll();
    }

    public static function markNotified(int $id): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE reminders SET is_sent = 1, sent_at = NOW(), status = 'notified'
             WHERE id = :id AND is_sent = 0"
        );
        return $stmt->execute(['id' => $id]);
    }
}
