<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class UserSetting
{
    public const DEFAULTS = [
        'theme' => 'light',
        'default_view' => 'my-day',
        'date_format' => 'M j, Y',
        'time_format' => '12h',
        'browser_notifications' => 1,
        'email_notifications' => 0,
        'reminder_lead_minutes' => 15,
        'week_starts_on' => 1,
    ];

    public static function ensureExists(int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT IGNORE INTO user_settings (user_id, theme, default_view, date_format, time_format, browser_notifications, email_notifications, reminder_lead_minutes, week_starts_on)
             VALUES (:user_id, :theme, :default_view, :date_format, :time_format, :browser_notifications, :email_notifications, :reminder_lead_minutes, :week_starts_on)'
        );
        $stmt->execute(array_merge(['user_id' => $userId], self::DEFAULTS));
    }

    public static function getForUser(int $userId): array
    {
        self::ensureExists($userId);
        $stmt = Database::connection()->prepare(
            'SELECT theme, default_view, date_format, time_format, browser_notifications, email_notifications, reminder_lead_minutes, week_starts_on
             FROM user_settings WHERE user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ? array_merge(self::DEFAULTS, $row) : self::DEFAULTS;
    }

    public static function updateForUser(int $userId, array $data): array
    {
        self::ensureExists($userId);
        $current = self::getForUser($userId);

        $allowedViews = ['my-day', 'important', 'planned', 'all', 'completed', 'calendar', 'dashboard'];
        $allowedDates = ['Y-m-d', 'd/m/Y', 'm/d/Y', 'M j, Y', 'd M Y'];

        $theme = isset($data['theme']) && in_array($data['theme'], ['light', 'dark'], true)
            ? $data['theme']
            : $current['theme'];
        $defaultView = isset($data['default_view']) && in_array($data['default_view'], $allowedViews, true)
            ? $data['default_view']
            : $current['default_view'];
        $dateFormat = isset($data['date_format']) && in_array($data['date_format'], $allowedDates, true)
            ? $data['date_format']
            : $current['date_format'];
        $timeFormat = isset($data['time_format']) && in_array($data['time_format'], ['12h', '24h'], true)
            ? $data['time_format']
            : $current['time_format'];
        $browserNotifications = array_key_exists('browser_notifications', $data)
            ? (int) (bool) $data['browser_notifications']
            : (int) $current['browser_notifications'];
        $emailNotifications = array_key_exists('email_notifications', $data)
            ? (int) (bool) $data['email_notifications']
            : (int) $current['email_notifications'];
        $leadMinutes = array_key_exists('reminder_lead_minutes', $data)
            ? max(0, min(10080, (int) $data['reminder_lead_minutes']))
            : (int) $current['reminder_lead_minutes'];
        $weekStartsOn = array_key_exists('week_starts_on', $data)
            ? ((int) $data['week_starts_on'] === 0 ? 0 : 1)
            : (int) $current['week_starts_on'];

        $stmt = Database::connection()->prepare(
            'UPDATE user_settings
             SET theme = :theme,
                 default_view = :default_view,
                 date_format = :date_format,
                 time_format = :time_format,
                 browser_notifications = :browser_notifications,
                 email_notifications = :email_notifications,
                 reminder_lead_minutes = :reminder_lead_minutes,
                 week_starts_on = :week_starts_on
             WHERE user_id = :user_id'
        );
        $stmt->execute([
            'theme' => $theme,
            'default_view' => $defaultView,
            'date_format' => $dateFormat,
            'time_format' => $timeFormat,
            'browser_notifications' => $browserNotifications,
            'email_notifications' => $emailNotifications,
            'reminder_lead_minutes' => $leadMinutes,
            'week_starts_on' => $weekStartsOn,
            'user_id' => $userId,
        ]);

        return self::getForUser($userId);
    }
}
