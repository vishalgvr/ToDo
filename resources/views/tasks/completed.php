<?php
$tasks = $tasks ?? [];
$settings = $settings ?? [];
?>
<div class="tf-page-header mb-3">
    <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
        <i class="bi bi-check2-circle text-success"></i><?= e($heading) ?>
    </h1>
    <p class="text-muted small mb-0"><?= e($subheading) ?></p>
</div>

<?= \App\Core\View::partial('partials/task-toolbar', ['lists' => $lists, 'showListFilter' => true, 'showPriorityFilter' => true]) ?>

<div id="tfTaskList" class="tf-task-list d-flex flex-column gap-2" data-view="completed">
    <?php if ($tasks === []): ?>
        <div class="tf-empty-state">
            <div class="tf-empty-icon"><i class="bi bi-trophy"></i></div>
            <h3 class="h6 fw-bold mb-1">No completed tasks yet</h3>
            <p class="text-muted small mb-0">Tasks you finish will be archived here for reference or reopening.</p>
        </div>
    <?php else: ?>
        <?php foreach ($tasks as $task): ?>
            <?= \App\Core\View::partial('partials/task-card', ['task' => $task, 'settings' => $settings, 'viewKey' => 'completed']) ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
