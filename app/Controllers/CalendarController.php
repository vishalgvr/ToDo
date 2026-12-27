<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\Task;

final class CalendarController
{
    public function index(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'calendar');
        $data['pageTitle'] = 'Calendar — TaskFlow';
        $data['heading'] = 'Calendar';
        $data['subheading'] = 'Visualize your schedule across month, week, and day';
        $data['hideRightSidebar'] = true;

        echo View::render('calendar/index', $data, 'layouts/main');
    }

    public function events(Request $request): void
    {
        $userId = Auth::requireApi();
        $startRaw = (string) $request->query('start', '');
        $endRaw = (string) $request->query('end', '');

        $dateFrom = Validator::validDate(substr($startRaw, 0, 10));
        $dateTo = Validator::validDate(substr($endRaw, 0, 10));

        $tasks = Task::listForUser($userId, [
            'view' => 'planned',
            'include_completed' => true,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'limit' => 500,
        ]);

        $events = [];
        foreach ($tasks as $t) {
            if (empty($t['due_date'])) {
                continue;
            }
            $isCompleted = $t['status'] === 'completed';
            $isOverdue = (bool) $t['is_overdue'];
            $color = match (true) {
                $isCompleted => '#94A3B8',
                $isOverdue => '#DC2626',
                !empty($t['list_color']) => (string) $t['list_color'],
                $t['priority'] === 'high' => '#E11D48',
                $t['priority'] === 'low' => '#0D9488',
                default => '#0C383B',
            };

            $hasTime = !empty($t['due_time']);
            $start = $hasTime ? ($t['due_date'] . 'T' . $t['due_time']) : $t['due_date'];

            $events[] = [
                'id' => (string) $t['id'],
                'title' => $t['title'],
                'start' => $start,
                'allDay' => !$hasTime,
                'backgroundColor' => $color,
                'borderColor' => $color,
                'textColor' => '#FFFFFF',
                'classNames' => $isCompleted ? ['fc-event-completed'] : ($isOverdue ? ['fc-event-overdue'] : []),
                'extendedProps' => [
                    'taskId' => (int) $t['id'],
                    'priority' => $t['priority'],
                    'status' => $t['status'],
                    'listName' => $t['list_name'] ?? 'Unlisted',
                    'isImportant' => (bool) $t['is_important'],
                ],
            ];
        }

        Response::json($events);
    }
}
