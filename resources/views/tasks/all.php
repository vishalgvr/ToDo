<?php
$tasks = $tasks ?? [];
$settings = $settings ?? [];
?>
<div class="tf-page-header mb-3">
    <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
        <i class="bi bi-inboxes text-teal"></i><?= e($heading) ?>
    </h1>
    <p class="text-muted small mb-0"><?= e($subheading) ?></p>
</div>

<?= \App\Core\View::partial('partials/quick-add', ['lists' => $lists, 'viewKey' => 'all', 'activeListId' => null]) ?>
<?= \App\Core\View::partial('partials/task-toolbar', ['lists' => $lists, 'showListFilter' => true, 'showPriorityFilter' => true]) ?>

<div id="tfTaskList" class="tf-task-list d-flex flex-column gap-2" data-view="all">
    <?php if ($tasks === []): ?>
        <div class="tf-empty-state">
            <div class="tf-empty-icon"><i class="bi bi-check2-all"></i></div>
            <h3 class="h6 fw-bold mb-1">No tasks yet</h3>
            <p class="text-muted small mb-3">Create your first task using the quick add bar above.</p>
            <button type="button" class="btn btn-teal btn-sm rounded-3 px-3" data-action="open-new-task">
                <i class="bi bi-plus-lg me-1"></i>Create Task
            </button>
        </div>
    <?php else: ?>
        <?php foreach ($tasks as $task): ?>
            <?= \App\Core\View::partial('partials/task-card', ['task' => $task, 'settings' => $settings, 'viewKey' => 'all']) ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
