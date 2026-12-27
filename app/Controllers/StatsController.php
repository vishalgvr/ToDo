<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\Task;
use App\Services\StatsService;

final class StatsController
{
    public function index(Request $request): void
    {
        $userId = Auth::requireApi();
        Response::json([
            'success' => true,
            'stats' => StatsService::getSummary($userId),
            'counts' => Task::countsForSidebar($userId),
            'upcoming' => Task::upcomingDeadlines($userId, 5),
        ]);
    }
}
