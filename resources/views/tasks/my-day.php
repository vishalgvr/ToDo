<?php
$tasks = $tasks ?? [];
$overdueTasks = $overdueTasks ?? [];
$counts = $counts ?? [];
$settings = $settings ?? [];
$myDayDone = (int) ($counts['my_day_completed'] ?? 0);
$myDayPending = (int) ($counts['my_day'] ?? 0);
$myDayPct = (int) ($counts['my_day_percent'] ?? 0);
?>
<div class="tf-page-header d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
            <i class="bi bi-sun text-teal"></i><?= e($heading) ?>
        </h1>
        <p class="text-muted small mb-0"><?= e($subheading) ?></p>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="tf-day-pills d-flex gap-2 x-small">
            <span class="tf-pill"><strong data-stat="today-pending"><?= $myDayPending ?></strong> pending</span>
            <span class="tf-pill tf-pill-green"><strong data-stat="today-completed"><?= $myDayDone ?></strong> done</span>
        </div>
    </div>
</div>

<!-- Daily progress strip -->
<div class="tf-daily-progress mb-3">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <span class="x-small fw-semibold text-muted text-uppercase">Daily Progress</span>
        <span class="x-small fw-bold text-teal" data-stat="today-percent"><?= $myDayPct ?>%</span>
    </div>
    <div class="progress tf-progress" style="height: 6px;">
        <div class="progress-bar" role="progressbar" style="width: <?= $myDayPct ?>%;" data-stat-bar="today-percent"></div>
    </div>
</div>

<?= \App\Core\View::partial('partials/quick-add', ['lists' => $lists, 'viewKey' => 'my-day', 'activeListId' => null]) ?>
<?= \App\Core\View::partial('partials/task-toolbar', ['lists' => $lists, 'showListFilter' => true, 'showPriorityFilter' => true]) ?>

<!-- Overdue Section -->
<section id="tfOverdueSection" class="mb-4 <?= $overdueTasks === [] ? 'd-none' : '' ?>">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="h6 fw-bold text-danger mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle"></i>
            Overdue
            <span class="badge bg-danger-subtle text-danger rounded-pill" id="tfOverdueCount"><?= count($overdueTasks) ?></span>
        </h2>
    </div>
    <div id="tfOverdueList" class="tf-task-list d-flex flex-column gap-2">
        <?php foreach ($overdueTasks as $task): ?>
            <?= \App\Core\View::partial('partials/task-card', ['task' => $task, 'settings' => $settings, 'viewKey' => 'my-day']) ?>
        <?php endforeach; ?>
    </div>
</section>

<!-- Today's Tasks -->
<section>
    <h2 class="h6 fw-bold mb-2 text-muted text-uppercase x-small">Today</h2>
    <div id="tfTaskList" class="tf-task-list d-flex flex-column gap-2" data-view="my-day">
        <?php if ($tasks === []): ?>
            <div class="tf-empty-state">
                <div class="tf-empty-icon"><i class="bi bi-sun"></i></div>
                <h3 class="h6 fw-bold mb-1">Your day is clear</h3>
                <p class="text-muted small mb-3">Add tasks due today or focus items above to plan a productive day.</p>
                <button type="button" class="btn btn-teal btn-sm rounded-3 px-3" data-action="open-new-task">
                    <i class="bi bi-plus-lg me-1"></i>Add Task
                </button>
            </div>
        <?php else: ?>
            <?php foreach ($tasks as $task): ?>
                <?= \App\Core\View::partial('partials/task-card', ['task' => $task, 'settings' => $settings, 'viewKey' => 'my-day']) ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
