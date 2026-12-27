/**
 * TaskFlow Notifications & Browser Desktop Reminders
 */
(function () {
    'use strict';

    const api = window.TaskFlowAPI;
    const ui = window.TaskFlowUI;
    const cfg = window.TASKFLOW || {};
    const notifiedIds = new Set();

    function renderNotifications(data) {
        const badge = document.getElementById('tfNotifBadge');
        const body = document.getElementById('tfNotifBody');
        if (!data) return;

        const count = Number(data.badge_count ?? 0);
        if (badge) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.classList.toggle('d-none', count === 0);
        }

        if (!body) return;
        const reminders = data.reminders || [];
        const overdue = data.overdue || [];
        const dueToday = data.due_today || [];

        if (reminders.length === 0 && overdue.length === 0 && dueToday.length === 0) {
            body.innerHTML = `
                <div class="text-center py-4 px-3 text-muted small">
                    <i class="bi bi-bell-slash fs-4 d-block mb-2 opacity-50"></i>
                    You're all caught up! No overdue or pending reminders.
                </div>`;
            return;
        }

        let html = '';
        if (reminders.length > 0) {
            html += `<div class="px-3 pt-2 pb-1 text-uppercase x-small fw-semibold text-muted">Scheduled Reminders</div>`;
            html += reminders.map((r) => `
                <div class="tf-notif-item px-3 py-2 border-bottom tf-divider" data-reminder-row="${Number(r.id)}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <a href="#" class="text-decoration-none fw-medium small tf-notif-link" data-action="open-task" data-task-id="${Number(r.task_id)}">
                            <i class="bi bi-alarm text-primary me-1"></i>${ui.escapeHtml(r.task_title)}
                        </a>
                        <button type="button" class="btn btn-link p-0 text-muted x-small" title="Dismiss" data-action="dismiss-reminder" data-reminder-id="${Number(r.id)}">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <span class="x-small text-muted">${ui.escapeHtml(r.remind_at)}</span>
                        <button type="button" class="btn btn-link p-0 x-small tf-link text-decoration-none" data-action="snooze-reminder" data-reminder-id="${Number(r.id)}">Snooze 30m</button>
                    </div>
                </div>
            `).join('');
        }

        if (overdue.length > 0) {
            html += `<div class="px-3 pt-2 pb-1 text-uppercase x-small fw-semibold text-danger">Overdue (${overdue.length})</div>`;
            html += overdue.map((t) => `
                <div class="tf-notif-item px-3 py-2 border-bottom tf-divider">
                    <a href="#" class="text-decoration-none d-block" data-action="open-task" data-task-id="${Number(t.id)}">
                        <div class="small fw-medium text-truncate">${ui.escapeHtml(t.title)}</div>
                        <div class="x-small text-danger">Due ${ui.escapeHtml(ui.formatDateShort(t.due_date))}</div>
                    </a>
                </div>
            `).join('');
        }

        if (dueToday.length > 0) {
            html += `<div class="px-3 pt-2 pb-1 text-uppercase x-small fw-semibold text-muted">Due Today</div>`;
            html += dueToday.map((t) => `
                <div class="tf-notif-item px-3 py-2 border-bottom tf-divider">
                    <a href="#" class="text-decoration-none d-block" data-action="open-task" data-task-id="${Number(t.id)}">
                        <div class="small fw-medium text-truncate">${ui.escapeHtml(t.title)}</div>
                        <div class="x-small text-muted">${t.due_time ? 'At ' + ui.escapeHtml(ui.formatTimeShort(t.due_time)) : 'Anytime today'}</div>
                    </a>
                </div>
            `).join('');
        }
        body.innerHTML = html;

        maybeTriggerBrowserNotifications(reminders);
    }

    function maybeTriggerBrowserNotifications(reminders) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;
        if (cfg.settings && Number(cfg.settings.browser_notifications) === 0) return;

        const nowMs = Date.now();
        reminders.forEach((r) => {
            if (notifiedIds.has(r.id)) return;
            const remMs = new Date(String(r.remind_at).replace(' ', 'T')).getTime();
            if (!Number.isNaN(remMs) && remMs <= nowMs) {
                notifiedIds.add(r.id);
                try {
                    new Notification('TaskFlow Reminder', {
                        body: r.task_title,
                        icon: api.url('/assets/images/logo.svg'),
                    });
                } catch (_) {
                    // Ignore silently if browser blocks background Notification constructor
                }
            }
        });
    }

    async function refresh() {
        try {
            const res = await api.get('/api/notifications');
            renderNotifications(res.notifications);
        } catch (_) {
            // Silent polling failure
        }
    }

    document.addEventListener('click', async (ev) => {
        const enableBtn = ev.target.closest('#tfEnableBrowserNotif');
        if (enableBtn) {
            if (!('Notification' in window)) {
                ui.showToast('Browser notifications are not supported on this device.', 'warning');
                return;
            }
            const perm = await Notification.requestPermission();
            if (perm === 'granted') {
                ui.showToast('Desktop notifications enabled!');
            } else {
                ui.showToast('Desktop notification permission was not granted.', 'info');
            }
            return;
        }

        const dismissBtn = ev.target.closest('[data-action="dismiss-reminder"]');
        if (dismissBtn) {
            ev.preventDefault();
            ev.stopPropagation();
            const id = dismissBtn.dataset.reminderId;
            try {
                const res = await api.post(`/api/reminders/${id}/dismiss`);
                renderNotifications(res.notifications);
                ui.showToast('Reminder dismissed.');
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
            return;
        }

        const snoozeBtn = ev.target.closest('[data-action="snooze-reminder"]');
        if (snoozeBtn) {
            ev.preventDefault();
            ev.stopPropagation();
            const id = snoozeBtn.dataset.reminderId;
            try {
                const res = await api.post(`/api/reminders/${id}/snooze`, { minutes: 30 });
                renderNotifications(res.notifications);
                ui.showToast(res.message || 'Snoozed 30 minutes.');
            } catch (err) {
                ui.showToast(err.message, 'error');
            }
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        // Poll every 60 seconds for server-processed reminders & overdue updates
        setInterval(refresh, 60000);
    });

    window.TaskFlowNotifications = { refresh, renderNotifications };
})();
