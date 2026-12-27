<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class StatsService
{
    public static function getSummary(int $userId): array
    {
        $pdo = Database::connection();
        $today = date('Y-m-d');

        // Core task counts from actual database records
        $stmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status != 'completed' AND due_date IS NOT NULL AND due_date < :today THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN is_important = 1 AND status != 'completed' THEN 1 ELSE 0 END) AS important,
                SUM(CASE WHEN priority = 'high' AND status != 'completed' THEN 1 ELSE 0 END) AS high_cnt,
                SUM(CASE WHEN priority = 'medium' AND status != 'completed' THEN 1 ELSE 0 END) AS medium_cnt,
                SUM(CASE WHEN priority = 'low' AND status != 'completed' THEN 1 ELSE 0 END) AS low_cnt,
                SUM(CASE WHEN status = 'completed' AND DATE(completed_at) = :today_done THEN 1 ELSE 0 END) AS completed_today,
                SUM(CASE WHEN (due_date = :today_due OR (is_my_day = 1 AND (my_day_date = :today_md OR my_day_date IS NULL))) THEN 1 ELSE 0 END) AS today_total,
                SUM(CASE WHEN status = 'completed' AND (due_date = :today_due2 OR (is_my_day = 1 AND (my_day_date = :today_md2 OR my_day_date IS NULL))) THEN 1 ELSE 0 END) AS today_completed
             FROM tasks
             WHERE user_id = :user_id"
        );
        $stmt->execute([
            'today' => $today,
            'today_done' => $today,
            'today_due' => $today,
            'today_md' => $today,
            'today_due2' => $today,
            'today_md2' => $today,
            'user_id' => $userId,
        ]);
        $s = $stmt->fetch() ?: [];

        $total = (int) ($s['total'] ?? 0);
        $completed = (int) ($s['completed'] ?? 0);
        $todayTotal = (int) ($s['today_total'] ?? 0);
        $todayCompleted = (int) ($s['today_completed'] ?? 0);

        // Weekly completion chart (last 7 days including today)
        $startDate = date('Y-m-d', strtotime('-6 days'));
        $weeklyStmt = $pdo->prepare(
            "SELECT DATE(completed_at) AS day, COUNT(*) AS count
             FROM tasks
             WHERE user_id = :user_id
               AND status = 'completed'
               AND completed_at IS NOT NULL
               AND DATE(completed_at) >= :start_date
             GROUP BY DATE(completed_at)
             ORDER BY day ASC"
        );
        $weeklyStmt->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
        ]);
        $completedByDay = [];
        foreach ($weeklyStmt->fetchAll() as $row) {
            $completedByDay[$row['day']] = (int) $row['count'];
        }

        // Created per day over last 7 days
        $createdStmt = $pdo->prepare(
            "SELECT DATE(created_at) AS day, COUNT(*) AS count
             FROM tasks
             WHERE user_id = :user_id
               AND DATE(created_at) >= :start_date
             GROUP BY DATE(created_at)
             ORDER BY day ASC"
        );
        $createdStmt->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
        ]);
        $createdByDay = [];
        foreach ($createdStmt->fetchAll() as $row) {
            $createdByDay[$row['day']] = (int) $row['count'];
        }

        $weeklyLabels = [];
        $weeklyCompleted = [];
        $weeklyCreated = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $weeklyLabels[] = date('D', strtotime($d));
            $weeklyCompleted[] = $completedByDay[$d] ?? 0;
            $weeklyCreated[] = $createdByDay[$d] ?? 0;
        }

        // Breakdown by custom list
        $listStmt = $pdo->prepare(
            "SELECT COALESCE(tl.name, 'Unlisted') AS name,
                    COALESCE(tl.color, '#64748B') AS color,
                    COUNT(t.id) AS total,
                    SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) AS completed
             FROM tasks t
             LEFT JOIN task_lists tl ON tl.id = t.list_id
             WHERE t.user_id = :user_id
             GROUP BY tl.id, tl.name, tl.color
             ORDER BY total DESC"
        );
        $listStmt->execute(['user_id' => $userId]);
        $byList = $listStmt->fetchAll();

        return [
            'totals' => [
                'total' => $total,
                'pending' => (int) ($s['pending'] ?? 0),
                'in_progress' => (int) ($s['in_progress'] ?? 0),
                'completed' => $completed,
                'overdue' => (int) ($s['overdue'] ?? 0),
                'important' => (int) ($s['important'] ?? 0),
                'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0.0,
            ],
            'today' => [
                'total' => $todayTotal,
                'completed' => $todayCompleted,
                'pending' => max(0, $todayTotal - $todayCompleted),
                'completed_today_any' => (int) ($s['completed_today'] ?? 0),
                'completion_rate' => $todayTotal > 0 ? (int) round(($todayCompleted / $todayTotal) * 100) : 0,
            ],
            'priority' => [
                'high' => (int) ($s['high_cnt'] ?? 0),
                'medium' => (int) ($s['medium_cnt'] ?? 0),
                'low' => (int) ($s['low_cnt'] ?? 0),
            ],
            'weekly' => [
                'labels' => $weeklyLabels,
                'completed' => $weeklyCompleted,
                'created' => $weeklyCreated,
            ],
            'by_list' => $byList,
        ];
    }
}
