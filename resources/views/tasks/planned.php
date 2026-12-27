<?php
$groups = $groups ?? [];
$settings = $settings ?? [];
$groupMeta = [
    'overdue' => ['label' => 'Overdue', 'icon' => 'bi-exclamation-circle', 'class' => 'text-danger'],
    'today' => ['label' => 'Today', 'icon' => 'bi-sun', 'class' => 'text-teal'],
    'tomorrow' => ['label' => 'Tomorrow', 'icon' => 'bi-sunrise', 'class' => 'text-primary'],
    'this_week' => ['label' => 'This Week', 'icon' => 'bi-calendar-week', 'class' => ''],
    'later' => ['label' => 'Later', 'icon' => 'bi-calendar-range', 'class' => 'text-muted'],
];
$totalPlanned = array_sum(array_map('count', $groups));
?>
<div class="tf-page-header d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
            <i class="bi bi-calendar-event text-teal"></i><?= e($heading) ?>
        </h1>
        <p class="text-muted small mb-0"><?= e($subheading) ?></p>
    </div>
    <a href="<?= e(url('calendar')) ?>" class="btn btn-outline-secondary btn-sm rounded-3">
        <i class="bi bi-calendar3 me-1"></i>Calendar View
    </a>
</div>

<?= \App\Core\View::partial('partials/quick-add', ['lists' => $lists, 'viewKey' => 'planned', 'activeListId' => null]) ?>
<?= \App\Core\View::partial('partials/task-toolbar', ['lists' => $lists, 'showListFilter' => true, 'showPriorityFilter' => true]) ?>

<div id="tfPlannedContainer" data-view="planned">
    <?php if ($totalPlanned === 0): ?>
        <div class="tf-empty-state">
            <div class="tf-empty-icon"><i class="bi bi-calendar-check"></i></div>
            <h3 class="h6 fw-bold mb-1">Nothing scheduled yet</h3>
            <p class="text-muted small mb-3">Assign a due date to any task to see it organized by timeline here.</p>
            <button type="button" class="btn btn-teal btn-sm rounded-3 px-3" data-action="open-new-task">Schedule a Task</button>
        </div>
    <?php else: ?>
        <?php foreach ($groupMeta as $key => $meta): ?>
            <?php $items = $groups[$key] ?? []; ?>
            <section class="mb-4 <?= $items === [] ? 'd-none' : '' ?>" data-planned-group="<?= e($key) ?>">
                <h2 class="h6 fw-bold mb-2 d-flex align-items-center gap-2 <?= e($meta['class']) ?>">
                    <i class="bi <?= e($meta['icon']) ?>"></i>
                    <?= e($meta['label']) ?>
                    <span class="badge tf-count-pill rounded-pill" data-group-count="<?= e($key) ?>"><?= count($items) ?></span>
                </h2>
                <div class="tf-task-list d-flex flex-column gap-2" data-group-list="<?= e($key) ?>">
                    <?php foreach ($items as $task): ?>
                        <?= \App\Core\View::partial('partials/task-card', ['task' => $task, 'settings' => $settings, 'viewKey' => 'planned']) ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
