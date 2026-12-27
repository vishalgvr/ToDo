<?php
$lists = $lists ?? [];
$viewKey = $viewKey ?? 'my-day';
$activeListId = $activeListId ?? null;
$defaultDue = $viewKey === 'my-day' ? date('Y-m-d') : '';
$defaultMyDay = $viewKey === 'my-day';
$defaultImportant = $viewKey === 'important';
?>
<div class="tf-quick-add-card mb-3">
    <form id="tfQuickAddForm" class="d-flex flex-column gap-2" autocomplete="off">
        <div class="d-flex align-items-center gap-2">
            <span class="tf-quick-add-icon"><i class="bi bi-plus-circle"></i></span>
            <input type="text"
                   id="tfQuickAddTitle"
                   name="title"
                   class="form-control tf-quick-add-input border-0 shadow-none"
                   placeholder="Add a task… (Press Enter to save quickly)"
                   required>
            <button type="button" class="btn btn-link btn-sm tf-icon-btn text-muted" title="More task options" data-action="open-new-task" data-bs-toggle="tooltip">
                <i class="bi bi-sliders2"></i>
            </button>
            <button type="submit" class="btn btn-teal btn-sm rounded-3 px-3 flex-shrink-0" id="tfQuickAddBtn">
                Add
            </button>
        </div>
        <div class="tf-quick-add-meta d-flex flex-wrap align-items-center gap-2 pt-2 border-top tf-divider">
            <input type="date" name="due_date" id="tfQuickDueDate" class="form-control form-control-sm tf-meta-input" value="<?= e($defaultDue) ?>" title="Due date">
            <select name="priority" id="tfQuickPriority" class="form-select form-select-sm tf-meta-select" title="Priority">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
            </select>
            <select name="list_id" id="tfQuickListId" class="form-select form-select-sm tf-meta-select" title="List">
                <option value="">No List</option>
                <?php foreach ($lists as $l): ?>
                    <option value="<?= (int) $l['id'] ?>" <?= (int) $activeListId === (int) $l['id'] ? 'selected' : '' ?>>
                        <?= e($l['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-check form-check-inline mb-0 ms-auto">
                <input class="form-check-input" type="checkbox" id="tfQuickImportant" name="is_important" value="1" <?= $defaultImportant ? 'checked' : '' ?>>
                <label class="form-check-label x-small text-muted" for="tfQuickImportant"><i class="bi bi-star"></i> Important</label>
            </div>
            <div class="form-check form-check-inline mb-0">
                <input class="form-check-input" type="checkbox" id="tfQuickMyDay" name="is_my_day" value="1" <?= $defaultMyDay ? 'checked' : '' ?>>
                <label class="form-check-label x-small text-muted" for="tfQuickMyDay"><i class="bi bi-sun"></i> My Day</label>
            </div>
        </div>
    </form>
</div>
