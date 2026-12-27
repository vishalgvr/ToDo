/**
 * TaskFlow Task CRUD, Quick Add, Live Search/Filter/Sort, Subtasks, Notes & Reminders Drawer.
 */
(function () {
    'use strict';

    const cfg = window.TASKFLOW || {};
    const api = window.TaskFlowAPI;
    const ui = window.TaskFlowUI;

    let currentDrawerTaskId = null;
    let searchTimer = null;

    function recurrenceLabel(type, interval, unit) {
        switch (type) {
            case 'daily': return 'Daily';
            case 'weekly': return 'Weekly';
            case 'monthly': return 'Monthly';
            case 'yearly': return 'Yearly';
            case 'custom': {
                const n = Math.max(1, Number(interval || 1));
                const u = unit || 'day';
                return `Every ${n} ${u}${n > 1 ? 's' : ''}`;
            }
            default: return '';
        }
    }

    function renderTaskCard(task) {
        const isCompleted = task.status === 'completed';
        const isImportant = Number(task.is_important) === 1;
        const isOverdue = Boolean(task.is_overdue);
        const subTotal = Number(task.subtask_total || 0);
        const subDone = Number(task.subtask_completed || 0);
        const rec = recurrenceLabel(task.recurrence_type, task.recurrence_interval, task.recurrence_unit);
        const pri = task.priority || 'medium';
        const priLabel = pri.charAt(0).toUpperCase() + pri.slice(1);

        let chips = `<span class="tf-chip tf-priority-chip tf-priority-${ui.escapeHtml(pri)}">${ui.escapeHtml(priLabel)}</span>`;
        if (task.due_date) {
            const timePart = task.due_time ? ` · ${ui.escapeHtml(ui.formatTimeShort(task.due_time))}` : '';
            chips += `<span class="tf-chip ${isOverdue ? 'tf-chip-danger' : ''}"><i class="bi bi-calendar3 me-1"></i>${ui.escapeHtml(ui.formatDateShort(task.due_date))}${timePart}</span>`;
        }
        if (task.list_name) {
            chips += `<span class="tf-chip"><span class="tf-list-dot me-1" style="background-color: ${ui.escapeHtml(task.list_color || '#0C383B')};"></span>${ui.escapeHtml(task.list_name)}</span>`;
        }
        if (task.is_my_day_today && cfg.viewKey !== 'my-day') {
            chips += `<span class="tf-chip tf-chip-teal"><i class="bi bi-sun me-1"></i>My Day</span>`;
        }
        if (subTotal > 0) {
            chips += `<span class="tf-chip" title="Checklist progress"><i class="bi bi-check2-square me-1"></i>${subDone}/${subTotal}</span>`;
        }
        if (Number(task.reminder_count || 0) > 0) {
            chips += `<span class="tf-chip" title="Reminder set"><i class="bi bi-bell"></i></span>`;
        }
        if (rec) {
            chips += `<span class="tf-chip" title="Recurring"><i class="bi bi-repeat me-1"></i>${ui.escapeHtml(rec)}</span>`;
        }
        if (Number(task.note_count || 0) > 0) {
            chips += `<span class="tf-chip" title="${Number(task.note_count)} note(s)"><i class="bi bi-sticky"></i></span>`;
        }

        const inProgressBadge = task.status === 'in_progress'
            ? `<span class="badge tf-chip-blue">In Progress</span>`
            : '';

        return `
            <div class="tf-task-card ${isCompleted ? 'is-completed' : ''} ${isOverdue ? 'is-overdue' : ''}" data-task-id="${Number(task.id)}">
                <button type="button"
                        class="tf-check-btn ${isCompleted ? 'checked' : ''}"
                        data-action="toggle-complete"
                        data-task-id="${Number(task.id)}"
                        aria-label="${isCompleted ? 'Reopen task' : 'Complete task'}">
                    <i class="bi bi-check-lg"></i>
                </button>
                <div class="tf-task-body flex-grow-1 min-w-0" data-action="open-task" data-task-id="${Number(task.id)}" role="button" tabindex="0">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="tf-task-title">${ui.escapeHtml(task.title)}</span>
                        ${inProgressBadge}
                    </div>
                    <div class="tf-task-meta d-flex flex-wrap align-items-center gap-2 mt-1">${chips}</div>
                </div>
                <div class="tf-task-actions d-flex align-items-center gap-1">
                    <button type="button"
                            class="btn tf-icon-btn-sm ${isImportant ? 'tf-star-active' : ''}"
                            data-action="toggle-important"
                            data-task-id="${Number(task.id)}"
                            title="${isImportant ? 'Remove importance' : 'Mark important'}">
                        <i class="bi ${isImportant ? 'bi-star-fill' : 'bi-star'}"></i>
                    </button>
                    <button type="button" class="btn tf-icon-btn-sm tf-hover-action" data-action="open-task" data-task-id="${Number(task.id)}" title="Edit task">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn tf-icon-btn-sm tf-hover-action text-danger" data-action="delete-task" data-task-id="${Number(task.id)}" title="Delete task">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            </div>
        `;
    }

    function emptyStateHtml(message = 'No tasks match your current filters.') {
        return `
            <div class="tf-empty-state">
                <div class="tf-empty-icon"><i class="bi bi-check2-all"></i></div>
                <h3 class="h6 fw-bold mb-1">Nothing here</h3>
                <p class="text-muted small mb-0">${ui.escapeHtml(message)}</p>
            </div>
        `;
    }

    async function reloadTasks() {
        const listEl = document.getElementById('tfTaskList');
        const plannedEl = document.getElementById('tfPlannedContainer');
        if (!listEl && !plannedEl) return;

        const view = (listEl && listEl.dataset.view) || (plannedEl && plannedEl.dataset.view) || cfg.viewKey || 'all';
        const params = new URLSearchParams({ view });

        const listIdAttr = listEl ? listEl.dataset.listId : '';
        if (listIdAttr) params.set('list_id', listIdAttr);

        const search = document.getElementById('tfSearchInput')?.value.trim() || '';
        const filter = document.getElementById('tfFilterSelect')?.value || 'all';
        const priority = document.getElementById('tfPriorityFilter')?.value || '';
        const listFilter = document.getElementById('tfListFilter')?.value || '';
        const sort = document.getElementById('tfSortSelect')?.value || 'due_date';

        if (search) params.set('search', search);
        if (filter && filter !== 'all') params.set('filter', filter);
        if (priority) params.set('priority', priority);
        if (listFilter && !listIdAttr) params.set('list_id', listFilter);
        if (sort) params.set('sort', sort);
        if (view === 'planned' && filter === 'completed') params.set('include_completed', '1');

        try {
            const res = await api.get(`/api/tasks?${params.toString()}`);
            ui.updateCounts(res.counts);
            ui.updateStatsCounters(res.stats);

            if (plannedEl && res.groups) {
                const groups = res.groups;
                const keys = ['overdue', 'today', 'tomorrow', 'this_week', 'later'];
                const total = keys.reduce((acc, k) => acc + (groups[k] || []).length, 0);
                if (total === 0) {
                    plannedEl.innerHTML = emptyStateHtml('No scheduled tasks match your current filters.');
                    return;
                }
                const meta = {
                    overdue: ['Overdue', 'bi-exclamation-circle', 'text-danger'],
                    today: ['Today', 'bi-sun', 'text-teal'],
                    tomorrow: ['Tomorrow', 'bi-sunrise', 'text-primary'],
                    this_week: ['This Week', 'bi-calendar-week', ''],
                    later: ['Later', 'bi-calendar-range', 'text-muted'],
                };
                plannedEl.innerHTML = keys.map((k) => {
                    const items = groups[k] || [];
                    if (items.length === 0) return '';
                    const [lbl, icon, cls] = meta[k];
                    return `
                        <section class="mb-4" data-planned-group="${k}">
                            <h2 class="h6 fw-bold mb-2 d-flex align-items-center gap-2 ${cls}">
                                <i class="bi ${icon}"></i>${lbl}
                                <span class="badge tf-count-pill rounded-pill">${items.length}</span>
                            </h2>
                            <div class="tf-task-list d-flex flex-column gap-2">${items.map(renderTaskCard).join('')}</div>
                        </section>
                    `;
                }).join('');
                return;
            }

            if (listEl) {
                const tasks = res.tasks || [];
                listEl.innerHTML = tasks.length > 0
                    ? tasks.map(renderTaskCard).join('')
                    : emptyStateHtml(search ? `No tasks found matching "${search}".` : 'No tasks to display.');
            }

            if (view === 'my-day') {
                const odSection = document.getElementById('tfOverdueSection');
                const odList = document.getElementById('tfOverdueList');
                const odCount = document.getElementById('tfOverdueCount');
                const overdue = res.overdue || [];
                if (odSection && odList) {
                    odSection.classList.toggle('d-none', overdue.length === 0);
                    if (odCount) odCount.textContent = String(overdue.length);
                    odList.innerHTML = overdue.map(renderTaskCard).join('');
                }
            }
        } catch (err) {
            ui.showToast(err.message, 'error');
        }
    }

    // Create Task Modal
    function openNewTaskModal(prefill = {}) {
        const modalEl = document.getElementById('tfTaskModal');
        const form = document.getElementById('tfTaskModalForm');
        if (!modalEl || !form) return;

        form.reset();
        document.getElementById('tfTaskModalTitle').textContent = 'New Task';
        document.getElementById('tmCustomRecurrenceRow').classList.add('d-none');

        if (prefill.due_date) document.getElementById('tmDueDate').value = prefill.due_date;
        else if (cfg.viewKey === 'my-day') document.getElementById('tmDueDate').value = cfg.today || '';

        if (cfg.viewKey === 'my-day') document.getElementById('tmMyDay').checked = true;
        if (cfg.viewKey === 'important') document.getElementById('tmImportant').checked = true;
        if (cfg.activeListId) document.getElementById('tmListId').value = String(cfg.activeListId);

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        setTimeout(() => document.getElementById('tmTitle')?.focus(), 180);
    }

    // Task Detail Drawer
    function renderSubtasks(subtasks) {
        const listEl = document.getElementById('tdSubtaskList');
        const bar = document.getElementById('tdSubtaskProgressBar');
        const lbl = document.getElementById('tdSubtaskProgressLabel');
        if (!listEl) return;

        const total = subtasks.length;
        const done = subtasks.filter((s) => Number(s.is_completed) === 1).length;
        const pct = total > 0 ? Math.round((done / total) * 100) : 0;

        if (lbl) lbl.textContent = `${done} / ${total}`;
        if (bar) bar.style.width = `${pct}%`;

        if (total === 0) {
            listEl.innerHTML = `<div class="x-small text-muted fst-italic">No checklist items yet.</div>`;
            return;
        }
        listEl.innerHTML = subtasks.map((s) => {
            const checked = Number(s.is_completed) === 1;
            return `
                <div class="tf-subtask-item d-flex align-items-center gap-2" data-subtask-row="${Number(s.id)}">
                    <input type="checkbox" class="form-check-input mt-0" data-action="toggle-subtask" data-subtask-id="${Number(s.id)}" ${checked ? 'checked' : ''}>
                    <span class="tf-subtask-title small flex-grow-1 ${checked ? 'done' : ''}" data-action="edit-subtask" data-subtask-id="${Number(s.id)}" title="Click to edit">${ui.escapeHtml(s.title)}</span>
                    <button type="button" class="btn btn-link p-0 text-muted x-small" data-action="delete-subtask" data-subtask-id="${Number(s.id)}" title="Remove">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            `;
        }).join('');
    }

    function renderReminders(reminders) {
        const listEl = document.getElementById('tdReminderList');
        if (!listEl) return;
        if (!reminders || reminders.length === 0) {
            listEl.innerHTML = `<div class="x-small text-muted fst-italic">No reminders scheduled.</div>`;
            return;
        }
        listEl.innerHTML = reminders.map((r) => `
            <div class="tf-reminder-item d-flex align-items-center justify-content-between gap-2" data-reminder-detail="${Number(r.id)}">
                <div class="small">
                    <i class="bi bi-alarm text-primary me-1"></i>
                    ${ui.escapeHtml(r.remind_at)}
                    <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1 x-small">${ui.escapeHtml(r.status)}</span>
                </div>
                <button type="button" class="btn btn-link p-0 text-danger x-small" data-action="delete-task-reminder" data-reminder-id="${Number(r.id)}">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
        `).join('');
    }

    function renderNotes(notes) {
        const listEl = document.getElementById('tdNoteList');
        if (!listEl) return;
        if (!notes || notes.length === 0) {
            listEl.innerHTML = `<div class="x-small text-muted fst-italic">No notes yet.</div>`;
            return;
        }
        listEl.innerHTML = notes.map((n) => `
            <div class="tf-note-item" data-note-row="${Number(n.id)}">
                <div class="small mb-1" style="white-space: pre-wrap;">${ui.escapeHtml(n.content)}</div>
                <div class="d-flex justify-content-between align-items-center x-small text-muted">
                    <span>${ui.escapeHtml(n.created_at || '')}</span>
                    <button type="button" class="btn btn-link p-0 text-danger x-small" data-action="delete-note" data-note-id="${Number(n.id)}">Delete</button>
                </div>
            </div>
        `).join('');
    }

    async function openTaskDrawer(taskId) {
        const drawerEl = document.getElementById('tfTaskDrawer');
        if (!drawerEl) return;
        currentDrawerTaskId = Number(taskId);
        const drawer = bootstrap.Offcanvas.getOrCreateInstance(drawerEl);
        const form = document.getElementById('tdEditForm');
        const loader = document.getElementById('tdLoader');

        form.classList.add('d-none');
        loader.classList.remove('d-none');
        drawer.show();

        try {
            const res = await api.get(`/api/tasks/${currentDrawerTaskId}`);
            const t = res.task;
            document.getElementById('tdTaskId').value = String(t.id);
            document.getElementById('tdTitle').value = t.title || '';
            document.getElementById('tdDescription').value = t.description || '';
            document.getElementById('tdDueDate').value = t.due_date || '';
            document.getElementById('tdDueTime').value = t.due_time ? t.due_time.slice(0, 5) : '';
            document.getElementById('tdPriority').value = t.priority || 'medium';
            document.getElementById('tdStatus').value = t.status || 'pending';
            document.getElementById('tdListId').value = t.list_id ? String(t.list_id) : '';
            document.getElementById('tdMyDay').checked = Boolean(t.is_my_day_today);
            document.getElementById('tdRecurrenceType').value = t.recurrence_type || 'none';
            document.getElementById('tdRecInterval').value = String(t.recurrence_interval || 1);
            document.getElementById('tdRecUnit').value = t.recurrence_unit || 'day';
            document.getElementById('tdRecEnd').value = t.recurrence_end_date || '';
            document.getElementById('tdCustomRecRow').classList.toggle('d-none', t.recurrence_type !== 'custom');

            const compBtn = document.getElementById('tdCompleteBtn');
            compBtn.classList.toggle('checked', t.status === 'completed');

            const impBtn = document.getElementById('tdImportantBtn');
            const isImp = Number(t.is_important) === 1;
            impBtn.classList.toggle('tf-star-active', isImp);
            impBtn.innerHTML = `<i class="bi ${isImp ? 'bi-star-fill' : 'bi-star'}"></i>`;

            renderSubtasks(t.subtasks || []);
            renderReminders(t.reminders || []);
            renderNotes(t.notes || []);

            document.getElementById('tdTimestamps').textContent =
                `Created: ${t.created_at || '—'} · Updated: ${t.updated_at || '—'}` +
                (t.completed_at ? ` · Completed: ${t.completed_at}` : '');

            loader.classList.add('d-none');
            form.classList.remove('d-none');
        } catch (err) {
            drawer.hide();
            ui.showToast(err.message, 'error');
        }
    }

    function afterMutation(res) {
        if (res.counts) ui.updateCounts(res.counts);
        if (res.lists) ui.renderListsNav(res.lists);
        if (res.stats) ui.updateStatsCounters(res.stats);
        if (window.TaskFlowCalendar && typeof window.TaskFlowCalendar.refetch === 'function') {
            window.TaskFlowCalendar.refetch();
        }
        if (window.TaskFlowNotifications) {
            window.TaskFlowNotifications.refresh();
        }
        reloadTasks();
    }

    // Event bindings
    document.addEventListener('DOMContentLoaded', () => {
        // Quick Add form
        const quickForm = document.getElementById('tfQuickAddForm');
        if (quickForm) {
            quickForm.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const titleInput = document.getElementById('tfQuickAddTitle');
                const btn = document.getElementById('tfQuickAddBtn');
                const title = titleInput.value.trim();
                if (!title) return;

                btn.disabled = true;
                try {
                    const res = await api.post('/api/tasks', {
                        title,
                        due_date: document.getElementById('tfQuickDueDate')?.value || null,
                        priority: document.getElementById('tfQuickPriority')?.value || 'medium',
                        list_id: document.getElementById('tfQuickListId')?.value || null,
                        is_important: Boolean(document.getElementById('tfQuickImportant')?.checked),
                        is_my_day: Boolean(document.getElementById('tfQuickMyDay')?.checked),
                    });
                    titleInput.value = '';
                    ui.showToast(res.message || 'Task added.');
                    afterMutation(res);
                } catch (err) {
                    ui.showToast(err.message, 'error');
                } finally {
                    btn.disabled = false;
                    titleInput.focus();
                }
            });
        }

        // Full Task Creation Modal
        document.getElementById('tmRecurrenceType')?.addEventListener('change', (ev) => {
            document.getElementById('tmCustomRecurrenceRow')?.classList.toggle('d-none', ev.target.value !== 'custom');
        });
        document.getElementById('tdRecurrenceType')?.addEventListener('change', (ev) => {
            document.getElementById('tdCustomRecRow')?.classList.toggle('d-none', ev.target.value !== 'custom');
        });

        const modalForm = document.getElementById('tfTaskModalForm');
        if (modalForm) {
            modalForm.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const submitBtn = document.getElementById('tmSubmitBtn');
                submitBtn.disabled = true;
                try {
                    const payload = {
                        title: document.getElementById('tmTitle').value.trim(),
                        description: document.getElementById('tmDescription').value.trim(),
                        due_date: document.getElementById('tmDueDate').value || null,
                        due_time: document.getElementById('tmDueTime').value || null,
                        priority: document.getElementById('tmPriority').value,
                        list_id: document.getElementById('tmListId').value || null,
                        status: document.getElementById('tmStatus').value,
                        remind_at: document.getElementById('tmRemindAt').value || null,
                        recurrence_type: document.getElementById('tmRecurrenceType').value,
                        recurrence_interval: Number(document.getElementById('tmRecInterval').value || 1),
                        recurrence_unit: document.getElementById('tmRecUnit').value,
                        recurrence_end_date: document.getElementById('tmRecEnd').value || null,
                        is_important: document.getElementById('tmImportant').checked,
                        is_my_day: document.getElementById('tmMyDay').checked,
                    };
                    const res = await api.post('/api/tasks', payload);
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('tfTaskModal')).hide();
                    ui.showToast(res.message || 'Task created.');
                    afterMutation(res);
                } catch (err) {
                    ui.showToast(err.message, 'error');
                } finally {
                    submitBtn.disabled = false;
                }
            });
        }

        // Drawer save edits
        document.getElementById('tdEditForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            if (!currentDrawerTaskId) return;
            const saveBtn = document.getElementById('tdSaveBtn');
            saveBtn.disabled = true;
            try {
                const res = await api.put(`/api/tasks/${currentDrawerTaskId}`, {
                    title: document.getElementById('tdTitle').value.trim(),
                    description: document.getElementById('tdDescription').value.trim(),
                    due_date: document.getElementById('tdDueDate').value || null,
                    due_time: document.getElementById('tdDueTime').value || null,
                    priority: document.getElementById('tdPriority').value,
                    status: document.getElementById('tdStatus').value,
                    list_id: document.getElementById('tdListId').value || null,
                    is_my_day: document.getElementById('tdMyDay').checked,
                    recurrence_type: document.getElementById('tdRecurrenceType').value,
                    recurrence_interval: Number(document.getElementById('tdRecInterval').value || 1),
                    recurrence_unit: document.getElementById('tdRecUnit').value,
                    recurrence_end_date: document.getElementById('tdRecEnd').value || null,
                });
                ui.showToast(res.message || 'Changes saved.');
                document.getElementById('tdCompleteBtn').classList.toggle('checked', res.task.status === 'completed');
                afterMutation(res);
            } catch (err) {
                ui.showToast(err.message, 'error');
            } finally {
                saveBtn.disabled = false;
            }
        });

        // Drawer header quick toggles
        document.getElementById('tdCompleteBtn')?.addEventListener('click', async () => {
            if (!currentDrawerTaskId) return;
            try {
                const res = await api.post(`/api/tasks/${currentDrawerTaskId}/complete`);
                document.getElementById('tdCompleteBtn').classList.toggle('checked', res.task.status === 'completed');
                document.getElementById('tdStatus').value = res.task.status;
                ui.showToast(res.message);
                afterMutation(res);
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
        });

        document.getElementById('tdImportantBtn')?.addEventListener('click', async () => {
            if (!currentDrawerTaskId) return;
            try {
                const res = await api.post(`/api/tasks/${currentDrawerTaskId}/important`);
                const isImp = Number(res.task.is_important) === 1;
                const btn = document.getElementById('tdImportantBtn');
                btn.classList.toggle('tf-star-active', isImp);
                btn.innerHTML = `<i class="bi ${isImp ? 'bi-star-fill' : 'bi-star'}"></i>`;
                ui.showToast(res.message);
                afterMutation(res);
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
        });

        document.getElementById('tdDeleteBtn')?.addEventListener('click', async () => {
            if (!currentDrawerTaskId) return;
            const ok = await ui.confirmDialog('Delete Task', 'Are you sure you want to permanently delete this task?', 'Delete');
            if (!ok) return;
            try {
                const res = await api.delete(`/api/tasks/${currentDrawerTaskId}`);
                bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('tfTaskDrawer')).hide();
                ui.showToast(res.message || 'Task deleted.');
                afterMutation(res);
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
        });

        // Add Subtask
        document.getElementById('tdAddSubtaskForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            if (!currentDrawerTaskId) return;
            const input = document.getElementById('tdNewSubtaskTitle');
            const title = input.value.trim();
            if (!title) return;
            try {
                await api.post(`/api/tasks/${currentDrawerTaskId}/subtasks`, { title });
                input.value = '';
                const fresh = await api.get(`/api/tasks/${currentDrawerTaskId}`);
                renderSubtasks(fresh.task.subtasks || []);
                reloadTasks();
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
        });

        // Add Reminder
        document.getElementById('tdAddReminderForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            if (!currentDrawerTaskId) return;
            const input = document.getElementById('tdNewRemindAt');
            if (!input.value) return;
            try {
                const res = await api.post(`/api/tasks/${currentDrawerTaskId}/reminders`, { remind_at: input.value });
                input.value = '';
                renderReminders(res.reminders || []);
                if (window.TaskFlowNotifications) window.TaskFlowNotifications.renderNotifications(res.notifications);
                ui.showToast(res.message || 'Reminder added.');
                reloadTasks();
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
        });

        // Add Note
        document.getElementById('tdAddNoteForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            if (!currentDrawerTaskId) return;
            const input = document.getElementById('tdNewNoteContent');
            const content = input.value.trim();
            if (!content) return;
            try {
                const res = await api.post(`/api/tasks/${currentDrawerTaskId}/notes`, { content });
                input.value = '';
                renderNotes(res.notes || []);
                ui.showToast('Note added.');
                reloadTasks();
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
        });

        // Toolbar live search / filter / sort
        document.getElementById('tfSearchInput')?.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(reloadTasks, 240);
        });
        ['tfFilterSelect', 'tfPriorityFilter', 'tfListFilter', 'tfSortSelect'].forEach((id) => {
            document.getElementById(id)?.addEventListener('change', reloadTasks);
        });

        // Global delegated actions
        document.addEventListener('click', async (ev) => {
            if (ev.target.closest('[data-action="open-new-task"]')) {
                ev.preventDefault();
                openNewTaskModal();
                return;
            }

            const completeBtn = ev.target.closest('[data-action="toggle-complete"]');
            if (completeBtn && completeBtn.dataset.taskId) {
                ev.stopPropagation();
                try {
                    const res = await api.post(`/api/tasks/${completeBtn.dataset.taskId}/complete`);
                    ui.showToast(res.message);
                    afterMutation(res);
                } catch (err) {
                    ui.showToast(err.message, 'error');
                }
                return;
            }

            const impBtn = ev.target.closest('[data-action="toggle-important"]');
            if (impBtn && impBtn.dataset.taskId) {
                ev.stopPropagation();
                try {
                    const res = await api.post(`/api/tasks/${impBtn.dataset.taskId}/important`);
                    ui.showToast(res.message);
                    afterMutation(res);
                } catch (err) {
                    ui.showToast(err.message, 'error');
                }
                return;
            }

            const delBtn = ev.target.closest('[data-action="delete-task"]');
            if (delBtn && delBtn.dataset.taskId) {
                ev.stopPropagation();
                const ok = await ui.confirmDialog('Delete Task', 'Are you sure you want to delete this task?', 'Delete');
                if (!ok) return;
                try {
                    const res = await api.delete(`/api/tasks/${delBtn.dataset.taskId}`);
                    ui.showToast(res.message || 'Task deleted.');
                    afterMutation(res);
                } catch (err) {
                    ui.showToast(err.message, 'error');
                }
                return;
            }

            const openTaskEl = ev.target.closest('[data-action="open-task"]');
            if (openTaskEl && openTaskEl.dataset.taskId) {
                ev.preventDefault();
                openTaskDrawer(openTaskEl.dataset.taskId);
                return;
            }

            // Subtask edit / delete
            const delSub = ev.target.closest('[data-action="delete-subtask"]');
            if (delSub && currentDrawerTaskId) {
                try {
                    await api.delete(`/api/subtasks/${delSub.dataset.subtaskId}`);
                    const fresh = await api.get(`/api/tasks/${currentDrawerTaskId}`);
                    renderSubtasks(fresh.task.subtasks || []);
                    reloadTasks();
                } catch (err) {
                    ui.showToast(err.message, 'error');
                }
                return;
            }

            const editSub = ev.target.closest('[data-action="edit-subtask"]');
            if (editSub && currentDrawerTaskId) {
                const current = editSub.textContent || '';
                const updated = window.prompt('Edit checklist item:', current);
                if (updated !== null && updated.trim() !== '' && updated.trim() !== current) {
                    try {
                        await api.put(`/api/subtasks/${editSub.dataset.subtaskId}`, { title: updated.trim() });
                        const fresh = await api.get(`/api/tasks/${currentDrawerTaskId}`);
                        renderSubtasks(fresh.task.subtasks || []);
                    } catch (err) {
                        ui.showToast(err.message, 'error');
                    }
                }
                return;
            }

            // Reminder delete inside drawer
            const delRem = ev.target.closest('[data-action="delete-task-reminder"]');
            if (delRem && currentDrawerTaskId) {
                try {
                    const res = await api.delete(`/api/reminders/${delRem.dataset.reminderId}`);
                    const fresh = await api.get(`/api/tasks/${currentDrawerTaskId}`);
                    renderReminders(fresh.task.reminders || []);
                    if (window.TaskFlowNotifications) window.TaskFlowNotifications.renderNotifications(res.notifications);
                    reloadTasks();
                } catch (err) {
                    ui.showToast(err.message, 'error');
                }
                return;
            }

            // Note delete
            const delNote = ev.target.closest('[data-action="delete-note"]');
            if (delNote && currentDrawerTaskId) {
                try {
                    await api.delete(`/api/notes/${delNote.dataset.noteId}`);
                    const fresh = await api.get(`/api/tasks/${currentDrawerTaskId}`);
                    renderNotes(fresh.task.notes || []);
                    reloadTasks();
                } catch (err) {
                    ui.showToast(err.message, 'error');
                }
            }
        });

        // Subtask checkbox toggle
        document.addEventListener('change', async (ev) => {
            const subCheck = ev.target.closest('[data-action="toggle-subtask"]');
            if (subCheck && currentDrawerTaskId) {
                try {
                    await api.put(`/api/subtasks/${subCheck.dataset.subtaskId}`, { is_completed: subCheck.checked });
                    const fresh = await api.get(`/api/tasks/${currentDrawerTaskId}`);
                    renderSubtasks(fresh.task.subtasks || []);
                    reloadTasks();
                } catch (err) {
                    ui.showToast(err.message, 'error');
                }
            }
        });
    });

    window.TaskFlowTasks = {
        reload: reloadTasks,
        openNewModal: openNewTaskModal,
        openDrawer: openTaskDrawer,
    };
})();
