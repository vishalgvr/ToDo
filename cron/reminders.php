#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * TaskFlow Server-Side Reminder Processor (Cron Job)
 *
 * Schedule this script to run every minute via cron or Windows Task Scheduler:
 *   Linux/macOS cron:
 *     * * * * * /usr/bin/php /path/to/TaskFlow/cron/reminders.php >> /path/to/TaskFlow/storage/logs/cron.log 2>&1
 *
 *   Windows Task Scheduler:
 *     Program: C:\xampp\php\php.exe
 *     Args:    D:\Projects\ToDo\cron\reminders.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script must be executed from the command line.\n");
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\ReminderService;

// Simple file lock to prevent overlapping cron runs
$lockPath = BASE_PATH . '/storage/logs/reminders.lock';
$lockHandle = @fopen($lockPath, 'c');
if ($lockHandle === false || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . "] Another reminder process is already running.\n";
    exit(0);
}

try {
    $result = ReminderService::processScheduledReminders();
    echo sprintf(
        "[%s] Reminder check complete: checked=%d, processed=%d, emailed=%d, errors=%d\n",
        date('Y-m-d H:i:s'),
        $result['checked'],
        $result['processed'],
        $result['emailed'],
        $result['errors']
    );
} catch (\Throwable $e) {
    ReminderService::logCron('Fatal cron error: ' . $e->getMessage(), 'ERROR');
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] Error: ' . $e->getMessage() . "\n");
    exit(1);
} finally {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}
