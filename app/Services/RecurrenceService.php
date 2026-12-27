<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Reminder;
use App\Models\Subtask;
use App\Models\Task;
use DateInterval;
use DateTimeImmutable;

final class RecurrenceService
{
    /**
     * When a recurring task is completed, create its next occurrence ONCE
     * without producing duplicates (enforced both in code and via UNIQUE index
     * on (recurrence_source_id, due_date)).
     */
    public static function spawnNextOccurrenceIfNeeded(array $task, int $userId): ?int
    {
        $type = $task['recurrence_type'] ?? 'none';
        if ($type === 'none') {
            return null;
        }

        $baseDateStr = !empty($task['due_date']) ? $task['due_date'] : date('Y-m-d');
        $nextDate = self::calculateNextDate(
            $baseDateStr,
            $type,
            (int) ($task['recurrence_interval'] ?? 1),
            (string) ($task['recurrence_unit'] ?? 'day')
        );

        if ($nextDate === null) {
            return null;
        }

        if (!empty($task['recurrence_end_date']) && $nextDate > $task['recurrence_end_date']) {
            return null;
        }

        $sourceId = !empty($task['recurrence_source_id'])
            ? (int) $task['recurrence_source_id']
            : (int) $task['id'];

        $pdo = Database::connection();

        // Check for duplicate before inserting
        $check = $pdo->prepare(
            'SELECT id FROM tasks
             WHERE user_id = :user_id
               AND recurrence_source_id = :source_id
               AND due_date = :due_date
             LIMIT 1'
        );
        $check->execute([
            'user_id' => $userId,
            'source_id' => $sourceId,
            'due_date' => $nextDate,
        ]);
        $existing = $check->fetchColumn();
        if ($existing) {
            return (int) $existing;
        }

        // Also ensure root task isn't already sitting on that due date
        $checkSelf = $pdo->prepare(
            'SELECT id FROM tasks WHERE id = :source_id AND due_date = :due_date AND user_id = :user_id LIMIT 1'
        );
        $checkSelf->execute([
            'source_id' => $sourceId,
            'due_date' => $nextDate,
            'user_id' => $userId,
        ]);
        if ($checkSelf->fetchColumn()) {
            return null;
        }

        try {
            $newTaskId = Task::create($userId, [
                'list_id' => $task['list_id'] ?? null,
                'title' => $task['title'],
                'description' => $task['description'] ?? null,
                'due_date' => $nextDate,
                'due_time' => $task['due_time'] ?? null,
                'priority' => $task['priority'] ?? 'medium',
                'status' => 'pending',
                'is_important' => (int) ($task['is_important'] ?? 0),
                'is_my_day' => $nextDate === date('Y-m-d') ? 1 : 0,
                'my_day_date' => $nextDate === date('Y-m-d') ? $nextDate : null,
                'recurrence_type' => $type,
                'recurrence_interval' => (int) ($task['recurrence_interval'] ?? 1),
                'recurrence_unit' => $task['recurrence_unit'] ?? 'day',
                'recurrence_end_date' => $task['recurrence_end_date'] ?? null,
                'recurrence_source_id' => $sourceId,
            ]);

            // Copy checklist items unchecked for the new recurring occurrence
            $subtasks = Subtask::allForTask((int) $task['id'], $userId);
            foreach ($subtasks as $sub) {
                Subtask::create($newTaskId, $userId, (string) $sub['title']);
            }

            // Copy relative reminder if task had one aligned to its due date/time
            $reminders = Reminder::allForTask((int) $task['id'], $userId);
            if ($reminders !== [] && !empty($task['due_date'])) {
                $oldBase = new DateTimeImmutable($task['due_date'] . ' ' . ($task['due_time'] ?: '09:00:00'));
                $newBase = new DateTimeImmutable($nextDate . ' ' . ($task['due_time'] ?: '09:00:00'));
                foreach ($reminders as $rem) {
                    $oldRem = new DateTimeImmutable($rem['remind_at']);
                    $diffSeconds = $oldRem->getTimestamp() - $oldBase->getTimestamp();
                    $newRemTs = $newBase->getTimestamp() + $diffSeconds;
                    Reminder::create($newTaskId, $userId, date('Y-m-d H:i:s', $newRemTs), (string) $rem['channel']);
                }
            }

            return $newTaskId;
        } catch (\PDOException $e) {
            // Duplicate key protection fallback (SQLSTATE 23000)
            if ($e->getCode() === '23000') {
                return null;
            }
            throw $e;
        }
    }

    public static function calculateNextDate(string $dateStr, string $type, int $interval = 1, string $unit = 'day'): ?string
    {
        try {
            $dt = new DateTimeImmutable($dateStr);
        } catch (\Throwable) {
            return null;
        }

        $n = max(1, $interval);
        $next = match ($type) {
            'daily' => $dt->add(new DateInterval('P1D')),
            'weekly' => $dt->add(new DateInterval('P1W')),
            'monthly' => $dt->modify('+1 month'),
            'yearly' => $dt->modify('+1 year'),
            'custom' => match ($unit) {
                'week' => $dt->modify("+{$n} weeks"),
                'month' => $dt->modify("+{$n} months"),
                'year' => $dt->modify("+{$n} years"),
                default => $dt->modify("+{$n} days"),
            },
            default => null,
        };

        return $next ? $next->format('Y-m-d') : null;
    }
}
