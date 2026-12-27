<?php
$currentList = $currentList ?? ['id' => 0, 'name' => 'List', 'color' => '#0C383B', 'icon' => 'bi-list-task', 'total_count' => 0];
$tasks = $tasks ?? [];
$settings = $settings ?? [];
?>
<div class="tf-page-header d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
            <span class="tf-list-title-badge" style="background-color: <?= e($currentList['color']) ?>;">
                <i class="bi <?= e($currentList['icon'] ?: 'bi-list-task') ?>"></i>
            </span>
            <span id="tfCurrentListTitle"><?= e($heading) ?></span>
        </h1>
        <p class="text-muted small mb-0" id="tfCurrentListSub"><?= e($subheading) ?></p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-3"
                data-action="edit-list"
                data-list-id="<?= (int) $currentList['id'] ?>"
                data-list-name="<?= e($currentList['name']) ?>"
                data-list-color="<?= e($currentList['color']) ?>"
                data-list-icon="<?= e($currentList['icon'] ?: 'bi-list-task') ?>">
            <i class="bi bi-pencil me-1"></i>Edit List
        </button>
        <button type="button" class="btn btn-outline-danger btn-sm rounded-3"
                data-action="delete-list"
                data-list-id="<?= (int) $currentList['id'] ?>"
                data-list-name="<?= e($currentList['name']) ?>"
                data-list-total="<?= (int) $currentList['total_count'] ?>">
            <i class="bi bi-trash3 me-1"></i>Delete
        </button>
    </div>
</div>

<?= \App\Core\View::partial('partials/quick-add', ['lists' => $lists, 'viewKey' => 'list', 'activeListId' => (int) $currentList['id']]) ?>
<?= \App\Core\View::partial('partials/task-toolbar', ['lists' => $lists, 'showListFilter' => false, 'showPriorityFilter' => true]) ?>

<div id="tfTaskList" class="tf-task-list d-flex flex-column gap-2" data-view="list" data-list-id="<?= (int) $currentList['id'] ?>">
    <?php if ($tasks === []): ?>
        <div class="tf-empty-state">
            <div class="tf-empty-icon"><i class="bi <?= e($currentList['icon'] ?: 'bi-list-task') ?>"></i></div>
            <h3 class="h6 fw-bold mb-1">This list is empty</h3>
            <p class="text-muted small mb-0">Add a task above to start tracking items in <?= e($currentList['name']) ?>.</p>
        </div>
    <?php else: ?>
        <?php foreach ($tasks as $task): ?>
            <?= \App\Core\View::partial('partials/task-card', ['task' => $task, 'settings' => $settings, 'viewKey' => 'list']) ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
