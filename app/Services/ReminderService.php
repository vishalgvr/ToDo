<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Reminder;
use App\Models\Task;

final class ReminderService
{
    public static function notificationsPayload(int $userId): array
    {
        $activeReminders = Reminder::activeForUser($userId);
        $overdueTasks = Task::overdueForUser($userId);
        $today = date('Y-m-d');

        $dueToday = array_filter(
            Task::listForUser($userId, ['view' => 'my-day', 'filter' => 'active']),
            static fn(array $t): bool => ($t['due_date'] ?? null) === $today
        );

        $now = date('Y-m-d H:i:s');
        $dueRemindersCount = 0;
        foreach ($activeReminders as $r) {
            if ($r['remind_at'] <= $now) {
                $dueRemindersCount++;
            }
        }

        return [
            'reminders' => $activeReminders,
            'overdue' => array_slice($overdueTasks, 0, 10),
            'due_today' => array_values(array_slice($dueToday, 0, 10)),
            'badge_count' => $dueRemindersCount + count($overdueTasks),
            'due_reminders_count' => $dueRemindersCount,
            'overdue_count' => count($overdueTasks),
        ];
    }

    /**
     * Executed by cron/reminders.php (CLI).
     * Processes all pending reminders whose remind_at <= NOW().
     */
    public static function processScheduledReminders(): array
    {
        $due = Reminder::dueUnsentGlobal();
        $processed = 0;
        $emailed = 0;
        $errors = 0;
        $mailEnabled = (bool) app_config('mail_enabled', false);
        $mailFrom = (string) app_config('mail_from', 'noreply@taskflow.local');

        foreach ($due as $reminder) {
            try {
                $updated = Reminder::markNotified((int) $reminder['id']);
                if (!$updated) {
                    continue;
                }
                $processed++;

                $wantsEmail = $mailEnabled
                    && !empty($reminder['email_notifications'])
                    && in_array($reminder['channel'], ['email', 'both'], true)
                    && filter_var((string) $reminder['user_email'], FILTER_VALIDATE_EMAIL);

                if ($wantsEmail) {
                    $subject = '[TaskFlow Reminder] ' . $reminder['task_title'];
                    $body = "Hello {$reminder['user_name']},\n\n"
                        . "This is your scheduled reminder for the task:\n"
                        . "  Title: {$reminder['task_title']}\n"
                        . (!empty($reminder['due_date']) ? "  Due Date: {$reminder['due_date']}" . (!empty($reminder['due_time']) ? " {$reminder['due_time']}" : '') . "\n" : '')
                        . "  Priority: " . ucfirst((string) $reminder['priority']) . "\n\n"
                        . "Open TaskFlow to manage this task.\n";
                    $headers = "From: {$mailFrom}\r\nContent-Type: text/plain; charset=UTF-8\r\n";
                    if (@mail((string) $reminder['user_email'], $subject, $body, $headers)) {
                        $emailed++;
                    }
                }

                self::logCron(sprintf(
                    'Notified reminder #%d for task #%d ("%s") user #%d',
                    (int) $reminder['id'],
                    (int) $reminder['task_id'],
                    (string) $reminder['task_title'],
                    (int) $reminder['user_id']
                ));
            } catch (\Throwable $e) {
                $errors++;
                self::logCron('Error processing reminder #' . $reminder['id'] . ': ' . $e->getMessage(), 'ERROR');
            }
        }

        return [
            'checked' => count($due),
            'processed' => $processed,
            'emailed' => $emailed,
            'errors' => $errors,
        ];
    }

    public static function logCron(string $message, string $level = 'INFO'): void
    {
        $logDir = BASE_PATH . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = sprintf("[%s] [%s] %s\n", date('Y-m-d H:i:s'), $level, $message);
        @file_put_contents($logDir . '/reminders.log', $line, FILE_APPEND | LOCK_EX);
    }
}
