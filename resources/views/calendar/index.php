<div class="tf-page-header d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
            <i class="bi bi-calendar3 text-teal"></i><?= e($heading) ?>
        </h1>
        <p class="text-muted small mb-0"><?= e($subheading) ?> · Click any date to add a task, or drag tasks to reschedule.</p>
    </div>
    <button type="button" class="btn btn-teal btn-sm rounded-3 px-3" data-action="open-new-task">
        <i class="bi bi-plus-lg me-1"></i>New Task
    </button>
</div>

<div class="tf-widget-card p-3 p-md-4">
    <div id="tfFullCalendar"></div>
</div>
