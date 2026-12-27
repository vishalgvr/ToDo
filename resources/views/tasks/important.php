<?php
$tasks = $tasks ?? [];
$settings = $settings ?? [];
?>
<div class="tf-page-header mb-3">
    <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
        <i class="bi bi-star-fill text-warning"></i><?= e($heading) ?>
    </h1>
    <p class="text-muted small mb-0"><?= e($subheading) ?></p>
</div>

<?= \App\Core\View::partial('partials/quick-add', ['lists' => $lists, 'viewKey' => 'important', 'activeListId' => null]) ?>
<?= \App\Core\View::partial('partials/task-toolbar', ['lists' => $lists, 'showListFilter' => true, 'showPriorityFilter' => true]) ?>

<div id="tfTaskList" class="tf-task-list d-flex flex-column gap-2" data-view="important">
    <?php if ($tasks === []): ?>
        <div class="tf-empty-state">
            <div class="tf-empty-icon"><i class="bi bi-star"></i></div>
            <h3 class="h6 fw-bold mb-1">No important tasks yet</h3>
            <p class="text-muted small mb-0">Click the star icon on any task to pin it here for high-priority focus.</p>
        </div>
    <?php else: ?>
        <?php foreach ($tasks as $task): ?>
            <?= \App\Core\View::partial('partials/task-card', ['task' => $task, 'settings' => $settings, 'viewKey' => 'important']) ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
