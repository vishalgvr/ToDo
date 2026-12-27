<?php
$counts = $counts ?? [];
$stats = $stats ?? [];
$upcoming = $upcoming ?? [];
$settings = $settings ?? [];
$totals = $stats['totals'] ?? ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'overdue' => 0];
$todayTotal = (int) ($counts['my_day_total'] ?? 0);
$todayCompleted = (int) ($counts['my_day_completed'] ?? 0);
$todayPct = (int) ($counts['my_day_percent'] ?? 0);
$dateFmt = $settings['date_format'] ?? 'M j, Y';
$timeFmt = $settings['time_format'] ?? '12h';
?>
<div class="p-3 d-flex flex-column gap-3 h-100 overflow-y-auto">
    <!-- Today's Progress Card -->
    <div class="tf-widget-card p-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="mb-0 fw-bold small">Today's Progress</h6>
            <span class="badge tf-badge-teal rounded-pill" data-stat="today-percent"><?= $todayPct ?>%</span>
        </div>
        <div class="progress tf-progress mb-2" style="height: 8px;">
            <div class="progress-bar" role="progressbar" style="width: <?= $todayPct ?>%;" data-stat-bar="today-percent" aria-valuenow="<?= $todayPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div class="d-flex justify-content-between x-small text-muted">
            <span><strong data-stat="today-completed"><?= $todayCompleted ?></strong> completed</span>
            <span><strong data-stat="today-pending"><?= max(0, $todayTotal - $todayCompleted) ?></strong> remaining</span>
        </div>
    </div>

    <!-- Mini Task Statistics -->
    <div class="tf-widget-card p-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="mb-0 fw-bold small">Task Overview</h6>
            <a href="<?= e(url('dashboard')) ?>" class="x-small text-decoration-none tf-link">Details</a>
        </div>
        <div class="row g-2">
            <div class="col-6">
                <div class="tf-mini-stat">
                    <div class="tf-mini-stat-val" data-stat="total"><?= (int) ($totals['total'] ?? 0) ?></div>
                    <div class="tf-mini-stat-lbl">Total</div>
                </div>
            </div>
            <div class="col-6">
                <div class="tf-mini-stat">
                    <div class="tf-mini-stat-val text-primary" data-stat="pending"><?= (int) ($totals['pending'] ?? 0) ?></div>
                    <div class="tf-mini-stat-lbl">Pending</div>
                </div>
            </div>
            <div class="col-6">
                <div class="tf-mini-stat">
                    <div class="tf-mini-stat-val text-success" data-stat="completed"><?= (int) ($totals['completed'] ?? 0) ?></div>
                    <div class="tf-mini-stat-lbl">Completed</div>
                </div>
            </div>
            <div class="col-6">
                <div class="tf-mini-stat">
                    <div class="tf-mini-stat-val text-danger" data-stat="overdue"><?= (int) ($totals['overdue'] ?? 0) ?></div>
                    <div class="tf-mini-stat-lbl">Overdue</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Deadlines -->
    <div class="tf-widget-card p-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="mb-0 fw-bold small">Upcoming Deadlines</h6>
            <a href="<?= e(url('planned')) ?>" class="x-small text-decoration-none tf-link">All</a>
        </div>
        <div id="tfUpcomingList">
            <?php if ($upcoming === []): ?>
                <div class="text-muted x-small py-2 text-center">No upcoming deadlines</div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($upcoming as $u): ?>
                        <button type="button" class="tf-upcoming-item text-start border-0 w-100" data-action="open-task" data-task-id="<?= (int) $u['id'] ?>">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="tf-priority-dot tf-priority-<?= e($u['priority']) ?>"></span>
                                <span class="small fw-medium text-truncate flex-grow-1"><?= e($u['title']) ?></span>
                            </div>
                            <div class="x-small text-muted mt-1 ps-3">
                                <?= e(relative_due_label($u['due_date'], $dateFmt)) ?>
                                <?php if (!empty($u['due_time'])): ?>
                                    · <?= e(format_user_time($u['due_time'], $timeFmt)) ?>
                                <?php endif; ?>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Interactive Mini Calendar -->
    <div class="tf-widget-card p-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="mb-0 fw-bold small" id="tfMiniCalTitle"><?= e(date('F Y')) ?></h6>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-sm tf-mini-cal-nav p-0" id="tfMiniCalPrev" aria-label="Previous month"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="btn btn-sm tf-mini-cal-nav p-0" id="tfMiniCalNext" aria-label="Next month"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
        <div id="tfMiniCalendar" class="tf-mini-cal"></div>
        <div class="text-center mt-2">
            <a href="<?= e(url('calendar')) ?>" class="x-small text-decoration-none tf-link fw-medium">
                <i class="bi bi-calendar3 me-1"></i>Open full calendar
            </a>
        </div>
    </div>
</div>
