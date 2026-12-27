<?php
$lists = $lists ?? [];
?>
<div class="offcanvas offcanvas-end tf-detail-drawer" tabindex="-1" id="tfTaskDrawer" aria-labelledby="tfTaskDrawerLabel">
    <div class="offcanvas-header border-bottom tf-divider">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="tf-check-btn" id="tdCompleteBtn" title="Toggle complete">
                <i class="bi bi-check-lg"></i>
            </button>
            <h5 class="offcanvas-title fs-6 fw-bold mb-0" id="tfTaskDrawerLabel">Task Details</h5>
        </div>
        <div class="d-flex align-items-center gap-1">
            <button type="button" class="btn tf-icon-btn-sm" id="tdImportantBtn" title="Toggle important"><i class="bi bi-star"></i></button>
            <button type="button" class="btn tf-icon-btn-sm text-danger" id="tdDeleteBtn" title="Delete task"><i class="bi bi-trash3"></i></button>
            <button type="button" class="btn-close ms-1" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
    </div>

    <div class="offcanvas-body d-flex flex-column gap-4" id="tdBody">
        <div id="tdLoader" class="text-center py-5 d-none">
            <div class="spinner-border spinner-border-sm text-teal" role="status"></div>
            <div class="small text-muted mt-2">Loading task details…</div>
        </div>

        <form id="tdEditForm" class="d-flex flex-column gap-3">
            <input type="hidden" id="tdTaskId">
            <div>
                <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Title</label>
                <input type="text" id="tdTitle" class="form-control fw-medium" required maxlength="255">
            </div>
            <div>
                <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Description</label>
                <textarea id="tdDescription" class="form-control" rows="3" placeholder="Add a description…"></textarea>
            </div>
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Due Date</label>
                    <input type="date" id="tdDueDate" class="form-control form-control-sm">
                </div>
                <div class="col-6">
                    <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Due Time</label>
                    <input type="time" id="tdDueTime" class="form-control form-control-sm">
                </div>
                <div class="col-6">
                    <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Priority</label>
                    <select id="tdPriority" class="form-select form-select-sm">
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Status</label>
                    <select id="tdStatus" class="form-select form-select-sm">
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Custom List</label>
                    <select id="tdListId" class="form-select form-select-sm" data-lists-select>
                        <option value="">No List</option>
                        <?php foreach ($lists as $l): ?>
                            <option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label x-small text-uppercase fw-semibold text-muted mb-1">Recurrence</label>
                    <select id="tdRecurrenceType" class="form-select form-select-sm">
                        <option value="none">Does not repeat</option>
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                        <option value="custom">Custom interval</option>
                    </select>
                </div>
                <div class="col-12 d-none" id="tdCustomRecRow">
                    <div class="row g-2">
                        <div class="col-4">
                            <input type="number" id="tdRecInterval" class="form-control form-control-sm" min="1" max="365" value="2" placeholder="Every">
                        </div>
                        <div class="col-4">
                            <select id="tdRecUnit" class="form-select form-select-sm">
                                <option value="day">Days</option>
                                <option value="week">Weeks</option>
                                <option value="month">Months</option>
                                <option value="year">Years</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <input type="date" id="tdRecEnd" class="form-control form-control-sm" title="End date">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between pt-1">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="tdMyDay">
                    <label class="form-check-label small" for="tdMyDay"><i class="bi bi-sun me-1"></i>My Day</label>
                </div>
                <button type="submit" class="btn btn-teal btn-sm rounded-3 px-3" id="tdSaveBtn">Save Changes</button>
            </div>
        </form>

        <!-- Subtasks / Checklist -->
        <section class="pt-3 border-top tf-divider">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0 fw-bold small"><i class="bi bi-check2-square me-1"></i>Checklist</h6>
                <span class="x-small text-muted" id="tdSubtaskProgressLabel">0 / 0</span>
            </div>
            <div class="progress tf-progress mb-3" style="height: 5px;">
                <div class="progress-bar" id="tdSubtaskProgressBar" style="width: 0%;"></div>
            </div>
            <div id="tdSubtaskList" class="d-flex flex-column gap-2 mb-2"></div>
            <form id="tdAddSubtaskForm" class="d-flex gap-2">
                <input type="text" id="tdNewSubtaskTitle" class="form-control form-control-sm" placeholder="Add checklist item…" maxlength="255">
                <button type="submit" class="btn btn-outline-secondary btn-sm px-3 rounded-3">Add</button>
            </form>
        </section>

        <!-- Reminders -->
        <section class="pt-3 border-top tf-divider">
            <h6 class="mb-2 fw-bold small"><i class="bi bi-bell me-1"></i>Reminders</h6>
            <div id="tdReminderList" class="d-flex flex-column gap-2 mb-2"></div>
            <form id="tdAddReminderForm" class="d-flex gap-2 flex-wrap">
                <input type="datetime-local" id="tdNewRemindAt" class="form-control form-control-sm flex-grow-1" required>
                <button type="submit" class="btn btn-outline-secondary btn-sm px-3 rounded-3">Set</button>
            </form>
        </section>

        <!-- Notes -->
        <section class="pt-3 border-top tf-divider">
            <h6 class="mb-2 fw-bold small"><i class="bi bi-sticky me-1"></i>Notes</h6>
            <form id="tdAddNoteForm" class="mb-2">
                <textarea id="tdNewNoteContent" class="form-control form-control-sm mb-2" rows="2" placeholder="Write a note…"></textarea>
                <button type="submit" class="btn btn-outline-secondary btn-sm px-3 rounded-3">Add Note</button>
            </form>
            <div id="tdNoteList" class="d-flex flex-column gap-2"></div>
        </section>

        <div class="x-small text-muted pt-2 border-top tf-divider" id="tdTimestamps"></div>
    </div>
</div>
