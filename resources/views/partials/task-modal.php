<?php
$lists = $lists ?? [];
$activePage = $activePage ?? 'my-day';
$activeListId = $activeListId ?? null;
?>
<div class="modal fade" id="tfTaskModal" tabindex="-1" aria-labelledby="tfTaskModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content tf-modal">
            <form id="tfTaskModalForm">
                <div class="modal-header border-bottom tf-divider">
                    <h5 class="modal-title fw-bold" id="tfTaskModalTitle">New Task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="tmTitle" class="form-label small fw-medium">Task Title <span class="text-danger">*</span></label>
                            <input type="text" id="tmTitle" name="title" class="form-control" placeholder="What needs to be done?" required maxlength="255">
                        </div>
                        <div class="col-12">
                            <label for="tmDescription" class="form-label small fw-medium">Description</label>
                            <textarea id="tmDescription" name="description" class="form-control" rows="3" placeholder="Add context, links, or details…"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label for="tmDueDate" class="form-label small fw-medium">Due Date</label>
                            <input type="date" id="tmDueDate" name="due_date" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label for="tmDueTime" class="form-label small fw-medium">Due Time</label>
                            <input type="time" id="tmDueTime" name="due_time" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label for="tmPriority" class="form-label small fw-medium">Priority</label>
                            <select id="tmPriority" name="priority" class="form-select">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="tmListId" class="form-label small fw-medium">Custom List</label>
                            <select id="tmListId" name="list_id" class="form-select" data-lists-select>
                                <option value="">No List</option>
                                <?php foreach ($lists as $l): ?>
                                    <option value="<?= (int) $l['id'] ?>" <?= (int) $activeListId === (int) $l['id'] ? 'selected' : '' ?>>
                                        <?= e($l['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="tmStatus" class="form-label small fw-medium">Status</label>
                            <select id="tmStatus" name="status" class="form-select">
                                <option value="pending" selected>Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="tmRemindAt" class="form-label small fw-medium">Reminder (optional)</label>
                            <input type="datetime-local" id="tmRemindAt" name="remind_at" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="tmRecurrenceType" class="form-label small fw-medium">Recurrence</label>
                            <select id="tmRecurrenceType" name="recurrence_type" class="form-select">
                                <option value="none">Does not repeat</option>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                                <option value="custom">Custom interval</option>
                            </select>
                        </div>

                        <div class="col-12 d-none" id="tmCustomRecurrenceRow">
                            <div class="p-3 rounded-3 tf-surface-subtle">
                                <div class="row g-2 align-items-end">
                                    <div class="col-4 col-md-3">
                                        <label for="tmRecInterval" class="form-label x-small fw-medium">Repeat every</label>
                                        <input type="number" id="tmRecInterval" name="recurrence_interval" class="form-control form-control-sm" min="1" max="365" value="2">
                                    </div>
                                    <div class="col-4 col-md-4">
                                        <label for="tmRecUnit" class="form-label x-small fw-medium">Unit</label>
                                        <select id="tmRecUnit" name="recurrence_unit" class="form-select form-select-sm">
                                            <option value="day">Day(s)</option>
                                            <option value="week">Week(s)</option>
                                            <option value="month">Month(s)</option>
                                            <option value="year">Year(s)</option>
                                        </select>
                                    </div>
                                    <div class="col-4 col-md-5">
                                        <label for="tmRecEnd" class="form-label x-small fw-medium">End Date (optional)</label>
                                        <input type="date" id="tmRecEnd" name="recurrence_end_date" class="form-control form-control-sm">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-4 pt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="tmImportant" name="is_important" value="1" <?= $activePage === 'important' ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-medium" for="tmImportant">
                                    <i class="bi bi-star text-warning me-1"></i>Mark as Important
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="tmMyDay" name="is_my_day" value="1" <?= $activePage === 'my-day' ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-medium" for="tmMyDay">
                                    <i class="bi bi-sun text-primary me-1"></i>Add to My Day
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top tf-divider">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal rounded-3 px-4 fw-medium" id="tmSubmitBtn">
                        <i class="bi bi-check2 me-1"></i>Save Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
