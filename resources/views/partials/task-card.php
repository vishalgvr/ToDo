<?php
/** @var array $task */
$settings = $settings ?? [];
$dateFmt = $settings['date_format'] ?? 'M j, Y';
$timeFmt = $settings['time_format'] ?? '12h';
$isCompleted = ($task['status'] ?? '') === 'completed';
$isImportant = (bool) ($task['is_important'] ?? false);
$isOverdue = (bool) ($task['is_overdue'] ?? false);
$subTotal = (int) ($task['subtask_total'] ?? 0);
$subDone = (int) ($task['subtask_completed'] ?? 0);
$recLabel = recurrence_label((string) ($task['recurrence_type'] ?? 'none'), (int) ($task['recurrence_interval'] ?? 1), (string) ($task['recurrence_unit'] ?? 'day'));
?>
<div class="tf-task-card <?= $isCompleted ? 'is-completed' : '' ?> <?= $isOverdue ? 'is-overdue' : '' ?>" data-task-id="<?= (int) $task['id'] ?>">
    <button type="button"
            class="tf-check-btn <?= $isCompleted ? 'checked' : '' ?>"
            data-action="toggle-complete"
            data-task-id="<?= (int) $task['id'] ?>"
            aria-label="<?= $isCompleted ? 'Reopen task' : 'Complete task' ?>">
        <i class="bi bi-check-lg"></i>
    </button>

    <div class="tf-task-body flex-grow-1 min-w-0" data-action="open-task" data-task-id="<?= (int) $task['id'] ?>" role="button" tabindex="0">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="tf-task-title"><?= e($task['title']) ?></span>
            <?php if (($task['status'] ?? '') === 'in_progress'): ?>
                <span class="badge tf-chip-blue">In Progress</span>
            <?php endif; ?>
        </div>

        <div class="tf-task-meta d-flex flex-wrap align-items-center gap-2 mt-1">
            <span class="tf-chip tf-priority-chip tf-priority-<?= e($task['priority']) ?>">
                <?= e(ucfirst((string) $task['priority'])) ?>
            </span>

            <?php if (!empty($task['due_date'])): ?>
                <span class="tf-chip <?= $isOverdue ? 'tf-chip-danger' : '' ?>">
                    <i class="bi bi-calendar3 me-1"></i><?= e(relative_due_label($task['due_date'], $dateFmt)) ?>
                    <?php if (!empty($task['due_time'])): ?>
                        · <?= e(format_user_time($task['due_time'], $timeFmt)) ?>
                    <?php endif; ?>
                </span>
            <?php endif; ?>

            <?php if (!empty($task['list_name'])): ?>
                <span class="tf-chip">
                    <span class="tf-list-dot me-1" style="background-color: <?= e($task['list_color'] ?: '#0C383B') ?>;"></span>
                    <?= e($task['list_name']) ?>
                </span>
            <?php endif; ?>

            <?php if (!empty($task['is_my_day_today']) && ($viewKey ?? '') !== 'my-day'): ?>
                <span class="tf-chip tf-chip-teal"><i class="bi bi-sun me-1"></i>My Day</span>
            <?php endif; ?>

            <?php if ($subTotal > 0): ?>
                <span class="tf-chip" title="Checklist progress">
                    <i class="bi bi-check2-square me-1"></i><?= $subDone ?>/<?= $subTotal ?>
                </span>
            <?php endif; ?>

            <?php if ((int) ($task['reminder_count'] ?? 0) > 0): ?>
                <span class="tf-chip" title="Reminder set"><i class="bi bi-bell"></i></span>
            <?php endif; ?>

            <?php if ($recLabel !== ''): ?>
                <span class="tf-chip" title="Recurring: <?= e($recLabel) ?>"><i class="bi bi-repeat me-1"></i><?= e($recLabel) ?></span>
            <?php endif; ?>

            <?php if ((int) ($task['note_count'] ?? 0) > 0): ?>
                <span class="tf-chip" title="<?= (int) $task['note_count'] ?> note(s)"><i class="bi bi-sticky"></i></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="tf-task-actions d-flex align-items-center gap-1">
        <button type="button"
                class="btn tf-icon-btn-sm <?= $isImportant ? 'tf-star-active' : '' ?>"
                data-action="toggle-important"
                data-task-id="<?= (int) $task['id'] ?>"
                title="<?= $isImportant ? 'Remove importance' : 'Mark important' ?>">
            <i class="bi <?= $isImportant ? 'bi-star-fill' : 'bi-star' ?>"></i>
        </button>
        <button type="button"
                class="btn tf-icon-btn-sm tf-hover-action"
                data-action="open-task"
                data-task-id="<?= (int) $task['id'] ?>"
                title="Edit task">
            <i class="bi bi-pencil"></i>
        </button>
        <button type="button"
                class="btn tf-icon-btn-sm tf-hover-action text-danger"
                data-action="delete-task"
                data-task-id="<?= (int) $task['id'] ?>"
                title="Delete task">
            <i class="bi bi-trash3"></i>
        </button>
    </div>
</div>
