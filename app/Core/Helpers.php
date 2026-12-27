<?php
declare(strict_types=1);

use App\Core\Env;

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = str_replace('\\', '/', dirname($scriptName));
    $dir = rtrim($dir, '/');
    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }
    $base = $dir;
    return $base;
}

function url(string $path = ''): string
{
    $base = base_path();
    $clean = '/' . ltrim($path, '/');
    if ($clean === '//') {
        $clean = '/';
    }
    return $base . ($clean === '/' && $base !== '' ? '/' : $clean);
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function app_log(string $message, string $level = 'info'): void
{
    $logDir = BASE_PATH . '/storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $line = sprintf("[%s] [%s] %s\n", date('Y-m-d H:i:s'), strtoupper($level), $message);
    @file_put_contents($logDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
}

function dynamic_greeting(): string
{
    $hour = (int) date('G');
    if ($hour < 12) {
        return 'Good morning';
    }
    if ($hour < 17) {
        return 'Good afternoon';
    }
    return 'Good evening';
}

function format_user_date(?string $date, string $format = 'M j, Y'): string
{
    if (!$date) {
        return '';
    }
    try {
        $dt = new DateTimeImmutable($date);
        return $dt->format($format);
    } catch (Throwable) {
        return $date;
    }
}

function format_user_time(?string $time, string $timeFormat = '12h'): string
{
    if (!$time) {
        return '';
    }
    try {
        $dt = new DateTimeImmutable($time);
        return $timeFormat === '24h' ? $dt->format('H:i') : $dt->format('g:i A');
    } catch (Throwable) {
        return $time;
    }
}

function app_config(string $key, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require BASE_PATH . '/config/app.php';
    }
    return $config[$key] ?? $default;
}

function env_val(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

function db_installed(): bool
{
    if (is_file(BASE_PATH . '/storage/installed.lock')) {
        return true;
    }
    try {
        $pdo = \App\Core\Database::connection();
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        return $stmt !== false && $stmt->rowCount() > 0;
    } catch (Throwable) {
        return false;
    }
}

function relative_due_label(?string $dueDate, ?string $dateFormat = 'M j, Y'): string
{
    if (!$dueDate) {
        return '';
    }
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    if ($dueDate === $today) {
        return 'Today';
    }
    if ($dueDate === $tomorrow) {
        return 'Tomorrow';
    }
    if ($dueDate === $yesterday) {
        return 'Yesterday';
    }
    return format_user_date($dueDate, $dateFormat ?: 'M j, Y');
}

function recurrence_label(string $type, int $interval = 1, string $unit = 'day'): string
{
    return match ($type) {
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
        'custom' => 'Every ' . max(1, $interval) . ' ' . $unit . ($interval > 1 ? 's' : ''),
        default => '',
    };
}
