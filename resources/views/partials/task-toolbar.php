<?php
$showListFilter = !empty($showListFilter);
$showPriorityFilter = !empty($showPriorityFilter);
$lists = $lists ?? [];
?>
<div class="tf-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="tf-search-box position-relative flex-grow-1" style="max-width: 340px;">
        <i class="bi bi-search tf-search-icon"></i>
        <input type="search" id="tfSearchInput" class="form-control form-control-sm tf-search-input" placeholder="Search title, description, or notes…">
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <select id="tfFilterSelect" class="form-select form-select-sm tf-toolbar-select" aria-label="Filter tasks">
            <option value="all">Filter: All</option>
            <option value="pending">Pending</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
            <option value="important">Important</option>
            <option value="overdue">Overdue</option>
        </select>

        <?php if ($showPriorityFilter): ?>
            <select id="tfPriorityFilter" class="form-select form-select-sm tf-toolbar-select" aria-label="Filter by priority">
                <option value="">Priority: All</option>
                <option value="high">High</option>
                <option value="medium">Medium</option>
                <option value="low">Low</option>
            </select>
        <?php endif; ?>

        <?php if ($showListFilter): ?>
            <select id="tfListFilter" class="form-select form-select-sm tf-toolbar-select" aria-label="Filter by list">
                <option value="">List: All</option>
                <?php foreach ($lists as $l): ?>
                    <option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <select id="tfSortSelect" class="form-select form-select-sm tf-toolbar-select" aria-label="Sort tasks">
            <option value="due_date">Sort: Due Date</option>
            <option value="priority">Sort: Priority</option>
            <option value="created_at">Sort: Created Date</option>
            <option value="title">Sort: Alphabetical</option>
        </select>
    </div>
</div>
