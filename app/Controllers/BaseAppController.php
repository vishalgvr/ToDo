<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\UserSetting;
use App\Services\ReminderService;
use App\Services\StatsService;

final class BaseAppController
{
    public static function sharedData(int $userId, string $activePage, ?int $activeListId = null): array
    {
        $user = Auth::user() ?? [];
        $settings = UserSetting::getForUser($userId);
        $lists = TaskList::allForUser($userId);
        $counts = Task::countsForSidebar($userId);
        $upcoming = Task::upcomingDeadlines($userId, 5);
        $stats = StatsService::getSummary($userId);
        $notifications = ReminderService::notificationsPayload($userId);

        return [
            'user' => $user,
            'settings' => $settings,
            'lists' => $lists,
            'counts' => $counts,
            'upcoming' => $upcoming,
            'stats' => $stats,
            'notifications' => $notifications,
            'activePage' => $activePage,
            'activeListId' => $activeListId,
            'flashSuccess' => Session::flash('toast_success'),
            'flashError' => Session::flash('toast_error'),
        ];
    }

    public static function renderNotFound(int $userId): void
    {
        http_response_code(404);
        $data = self::sharedData($userId, 'all');
        $data['pageTitle'] = 'List Not Found — TaskFlow';
        echo View::render('errors/404-app', $data, 'layouts/main');
        exit;
    }

    public static function redirectHome(Request $request): void
    {
        if (!Auth::check()) {
            Response::redirect('/login');
        }
        $userId = Auth::requireWeb();
        $settings = UserSetting::getForUser($userId);
        $default = (string) ($settings['default_view'] ?? 'my-day');
        Response::redirect('/' . $default);
    }
}
