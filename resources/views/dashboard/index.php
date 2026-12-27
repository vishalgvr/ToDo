<?php
$stats = $stats ?? [];
$totals = $stats['totals'] ?? ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'overdue' => 0, 'completion_rate' => 0];
$todayStats = $stats['today'] ?? ['total' => 0, 'completed' => 0, 'pending' => 0, 'completed_today_any' => 0, 'completion_rate' => 0];
$byList = $stats['by_list'] ?? [];
?>
<div class="tf-page-header d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
            <i class="bi bi-bar-chart-line text-teal"></i><?= e($heading) ?>
        </h1>
        <p class="text-muted small mb-0"><?= e($subheading) ?></p>
    </div>
    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" id="tfRefreshStats">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
    </button>
</div>

<?= \App\Core\View::partial('partials/stats-cards', ['stats' => $stats]) ?>

<div class="row g-3 mb-4">
    <!-- Weekly Completion Chart -->
    <div class="col-lg-8">
        <div class="tf-widget-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Weekly Task Activity</h2>
                    <p class="x-small text-muted mb-0">Completed vs. created tasks over the last 7 days</p>
                </div>
                <span class="badge tf-badge-teal rounded-pill" id="statsOverallRate"><?= e($totals['completion_rate']) ?>% overall</span>
            </div>
            <div style="height: 270px; position: relative;">
                <canvas id="weeklyCompletionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Priority Breakdown Chart -->
    <div class="col-lg-4">
        <div class="tf-widget-card p-4 h-100 d-flex flex-column">
            <h2 class="h6 fw-bold mb-0">Active by Priority</h2>
            <p class="x-small text-muted mb-3">Distribution of open tasks</p>
            <div class="flex-grow-1 d-flex align-items-center justify-content-center" style="min-height: 210px; position: relative;">
                <canvas id="priorityChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Today's Productivity Summary -->
    <div class="col-md-5">
        <div class="tf-widget-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Today's Productivity Summary</h2>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small text-muted">Daily Goal Completion</span>
                <strong class="text-teal" id="statsTodayPct"><?= (int) $todayStats['completion_rate'] ?>%</strong>
            </div>
            <div class="progress tf-progress mb-4" style="height: 10px;">
                <div class="progress-bar" id="statsTodayBar" style="width: <?= (int) $todayStats['completion_rate'] ?>%;"></div>
            </div>
            <div class="d-flex flex-column gap-2 small">
                <div class="d-flex justify-content-between py-2 border-bottom tf-divider">
                    <span class="text-muted">Scheduled for today</span>
                    <strong id="statsTodayTotal"><?= (int) $todayStats['total'] ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom tf-divider">
                    <span class="text-muted">Today's tasks completed</span>
                    <strong class="text-success" id="statsTodayCompleted"><?= (int) $todayStats['completed'] ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom tf-divider">
                    <span class="text-muted">Remaining for today</span>
                    <strong class="text-primary" id="statsTodayPending"><?= (int) $todayStats['pending'] ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted">Total tasks finished today</span>
                    <strong id="statsCompletedAnyToday"><?= (int) $todayStats['completed_today_any'] ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Breakdown by List -->
    <div class="col-md-7">
        <div class="tf-widget-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Progress by List</h2>
            <div id="statsByListContainer">
                <?php if ($byList === []): ?>
                    <div class="text-center py-4 text-muted small">
                        Create tasks to see progress broken down by list.
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($byList as $row): ?>
                            <?php
                            $lTotal = (int) $row['total'];
                            $lDone = (int) $row['completed'];
                            $lPct = $lTotal > 0 ? (int) round(($lDone / $lTotal) * 100) : 0;
                            ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1 small">
                                    <span class="d-flex align-items-center gap-2 fw-medium">
                                        <span class="tf-list-dot" style="background-color: <?= e($row['color']) ?>;"></span>
                                        <?= e($row['name']) ?>
                                    </span>
                                    <span class="text-muted x-small"><?= $lDone ?> / <?= $lTotal ?> (<?= $lPct ?>%)</span>
                                </div>
                                <div class="progress tf-progress" style="height: 7px;">
                                    <div class="progress-bar" style="width: <?= $lPct ?>%; background-color: <?= e($row['color']) ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
