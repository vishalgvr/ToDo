/**
 * TaskFlow FullCalendar Integration (Month / Week / Day views + Drag-and-Drop Reschedule)
 */
(function () {
    'use strict';

    const api = window.TaskFlowAPI;
    const ui = window.TaskFlowUI;
    const cfg = window.TASKFLOW || {};
    let calendar = null;

    document.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('tfFullCalendar');
        if (!el || typeof FullCalendar === 'undefined') return;

        const params = new URLSearchParams(window.location.search);
        const initialDate = params.get('date') || undefined;
        const firstDay = Number((cfg.settings && cfg.settings.week_starts_on) ?? 1);

        calendar = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            initialDate,
            firstDay,
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay',
            },
            height: 'auto',
            editable: true,
            dayMaxEvents: 3,
            selectable: true,
            events: async (info, successCallback, failureCallback) => {
                try {
                    const q = new URLSearchParams({
                        start: info.startStr.slice(0, 10),
                        end: info.endStr.slice(0, 10),
                    });
                    const res = await fetch(api.url(`/api/calendar/events?${q.toString()}`), {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!res.ok) throw new Error('Failed to load calendar events.');
                    const events = await res.json();
                    successCallback(events);
                } catch (err) {
                    failureCallback(err);
                    ui.showToast(err.message, 'error');
                }
            },
            dateClick: (info) => {
                if (window.TaskFlowTasks) {
                    window.TaskFlowTasks.openNewModal({ due_date: info.dateStr.slice(0, 10) });
                }
            },
            eventClick: (info) => {
                info.jsEvent.preventDefault();
                const taskId = info.event.extendedProps?.taskId || info.event.id;
                if (window.TaskFlowTasks) {
                    window.TaskFlowTasks.openDrawer(taskId);
                }
            },
            eventDrop: async (info) => {
                const taskId = info.event.extendedProps?.taskId || info.event.id;
                const newDate = info.event.startStr.slice(0, 10);
                const hasTime = !info.event.allDay && info.event.startStr.includes('T');
                const newTime = hasTime ? info.event.startStr.slice(11, 16) : null;
                try {
                    const payload = { due_date: newDate };
                    if (hasTime) payload.due_time = newTime;
                    const res = await api.put(`/api/tasks/${taskId}`, payload);
                    ui.showToast('Task rescheduled.');
                    if (res.counts) ui.updateCounts(res.counts);
                } catch (err) {
                    info.revert();
                    ui.showToast(err.message, 'error');
                }
            },
        });

        calendar.render();
    });

    window.TaskFlowCalendar = {
        refetch: () => { if (calendar) calendar.refetchEvents(); },
    };
})();
