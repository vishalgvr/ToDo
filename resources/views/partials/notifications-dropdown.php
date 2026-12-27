<?php
$notifications = $notifications ?? [];
$reminders = $notifications['reminders'] ?? [];
$overdue = $notifications['overdue'] ?? [];
$dueToday = $notifications['due_today'] ?? [];
$settings = $settings ?? [];
$dateFmt = $settings['date_format'] ?? 'M j, Y';
$timeFmt = $settings['time_format'] ?? '12h';
?>
<div class="p-3 border-bottom tf-divider d-flex align-items-center justify-content-between">
    <h6 class="mb-0 fw-bold small">Notifications &amp; Reminders</h6>
    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none tf-link x-small" id="tfEnableBrowserNotif">
        <i class="bi bi-broadcast me-1"></i>Desktop alerts
    </button>
</div>
<div class="tf-notif-scroll" id="tfNotifBody">
    <?php if ($reminders === [] && $overdue === [] && $dueToday === []): ?>
        <div class="text-center py-4 px-3 text-muted small">
            <i class="bi bi-bell-slash fs-4 d-block mb-2 opacity-50"></i>
            You're all caught up! No overdue or pending reminders.
        </div>
    <?php else: ?>
        <?php if ($reminders !== []): ?>
            <div class="px-3 pt-2 pb-1 text-uppercase x-small fw-semibold text-muted">Scheduled Reminders</div>
            <?php foreach ($reminders as $r): ?>
                <div class="tf-notif-item px-3 py-2 border-bottom tf-divider" data-reminder-row="<?= (int) $r['id'] ?>">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <a href="#" class="text-decoration-none fw-medium small tf-notif-link" data-action="open-task" data-task-id="<?= (int) $r['task_id'] ?>">
                            <i class="bi bi-alarm text-primary me-1"></i><?= e($r['task_title']) ?>
                        </a>
                        <button type="button" class="btn btn-link p-0 text-muted x-small" title="Dismiss" data-action="dismiss-reminder" data-reminder-id="<?= (int) $r['id'] ?>">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <span class="x-small text-muted"><?= e(format_user_date($r['remind_at'], $dateFmt . ($timeFmt === '24h' ? ' H:i' : ' g:i A'))) ?></span>
                        <button type="button" class="btn btn-link p-0 x-small tf-link text-decoration-none" data-action="snooze-reminder" data-reminder-id="<?= (int) $r['id'] ?>">Snooze 30m</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($overdue !== []): ?>
            <div class="px-3 pt-2 pb-1 text-uppercase x-small fw-semibold text-danger">Overdue (<?= count($overdue) ?>)</div>
            <?php foreach ($overdue as $t): ?>
                <div class="tf-notif-item px-3 py-2 border-bottom tf-divider">
                    <a href="#" class="text-decoration-none d-block" data-action="open-task" data-task-id="<?= (int) $t['id'] ?>">
                        <div class="small fw-medium text-truncate"><?= e($t['title']) ?></div>
                        <div class="x-small text-danger">Due <?= e(relative_due_label($t['due_date'], $dateFmt)) ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($dueToday !== []): ?>
            <div class="px-3 pt-2 pb-1 text-uppercase x-small fw-semibold text-muted">Due Today</div>
            <?php foreach ($dueToday as $t): ?>
                <div class="tf-notif-item px-3 py-2 border-bottom tf-divider">
                    <a href="#" class="text-decoration-none d-block" data-action="open-task" data-task-id="<?= (int) $t['id'] ?>">
                        <div class="small fw-medium text-truncate"><?= e($t['title']) ?></div>
                        <div class="x-small text-muted"><?= !empty($t['due_time']) ? 'At ' . e(format_user_time($t['due_time'], $timeFmt)) : 'Anytime today' ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
<div class="p-2 text-center border-top tf-divider">
    <a href="<?= e(url('planned')) ?>" class="small text-decoration-none tf-link fw-medium">View Planned Tasks</a>
</div>
