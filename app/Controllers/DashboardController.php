<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Models\Task;
use App\Models\TaskList;

final class DashboardController
{
    public function myDay(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'my-day');
        $data['pageTitle'] = 'My Day — TaskFlow';
        $data['viewKey'] = 'my-day';
        $data['heading'] = 'My Day';
        $data['subheading'] = format_user_date(date('Y-m-d'), 'l, ' . ($data['settings']['date_format'] ?? 'M j, Y'));
        $data['tasks'] = Task::listForUser($userId, ['view' => 'my-day', 'sort' => 'due_date']);
        $data['overdueTasks'] = Task::overdueForUser($userId);

        echo View::render('tasks/my-day', $data, 'layouts/main');
    }

    public function important(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'important');
        $data['pageTitle'] = 'Important — TaskFlow';
        $data['viewKey'] = 'important';
        $data['heading'] = 'Important';
        $data['subheading'] = 'Tasks you starred for focused attention';
        $data['tasks'] = Task::listForUser($userId, ['view' => 'important', 'sort' => 'due_date']);

        echo View::render('tasks/important', $data, 'layouts/main');
    }

    public function planned(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'planned');
        $data['pageTitle'] = 'Planned — TaskFlow';
        $data['viewKey'] = 'planned';
        $data['heading'] = 'Planned';
        $data['subheading'] = 'Scheduled tasks organized by timeline';
        $tasks = Task::listForUser($userId, ['view' => 'planned', 'sort' => 'due_date']);
        $data['groups'] = Task::groupPlanned($tasks);

        echo View::render('tasks/planned', $data, 'layouts/main');
    }

    public function all(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'all');
        $data['pageTitle'] = 'All Tasks — TaskFlow';
        $data['viewKey'] = 'all';
        $data['heading'] = 'All Tasks';
        $data['subheading'] = 'Everything across your workspace';
        $data['tasks'] = Task::listForUser($userId, ['view' => 'all', 'sort' => 'due_date']);

        echo View::render('tasks/all', $data, 'layouts/main');
    }

    public function completed(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'completed');
        $data['pageTitle'] = 'Completed — TaskFlow';
        $data['viewKey'] = 'completed';
        $data['heading'] = 'Completed';
        $data['subheading'] = 'Finished tasks — reopen any task anytime';
        $data['tasks'] = Task::listForUser($userId, ['view' => 'completed', 'sort' => 'created_at']);

        echo View::render('tasks/completed', $data, 'layouts/main');
    }

    public function listView(Request $request, string $id): void
    {
        $userId = Auth::requireWeb();
        $listId = (int) $id;
        $list = TaskList::findByIdForUser($listId, $userId);
        if (!$list) {
            BaseAppController::renderNotFound($userId);
        }

        $data = BaseAppController::sharedData($userId, 'list', $listId);
        $data['pageTitle'] = $list['name'] . ' — TaskFlow';
        $data['viewKey'] = 'list';
        $data['currentList'] = $list;
        $data['heading'] = $list['name'];
        $data['subheading'] = (int) $list['pending_count'] . ' pending · ' . (int) $list['completed_count'] . ' completed';
        $data['tasks'] = Task::listForUser($userId, ['view' => 'list', 'list_id' => $listId, 'sort' => 'due_date']);

        echo View::render('tasks/list', $data, 'layouts/main');
    }

    public function stats(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'dashboard');
        $data['pageTitle'] = 'Dashboard & Statistics — TaskFlow';
        $data['heading'] = 'Productivity Dashboard';
        $data['subheading'] = 'Live analytics calculated directly from your tasks';
        $data['hideRightSidebar'] = true;

        echo View::render('dashboard/index', $data, 'layouts/main');
    }
}
