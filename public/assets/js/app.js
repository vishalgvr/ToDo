/**
 * TaskFlow Core UI Utilities, Theme Toggle, Mini Calendar, List Management, Toasts.
 */
(function () {
    'use strict';

    const cfg = window.TASKFLOW || {};
    const api = window.TaskFlowAPI;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('tfToastContainer');
        if (!container) return;

        const iconMap = {
            success: 'bi-check-circle-fill text-success',
            error: 'bi-exclamation-circle-fill text-danger',
            info: 'bi-info-circle-fill text-primary',
            warning: 'bi-exclamation-triangle-fill text-warning',
        };
        const icon = iconMap[type] || iconMap.info;

        const toastEl = document.createElement('div');
        toastEl.className = 'toast tf-toast align-items-center show border-0';
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML = `
            <div class="d-flex align-items-center px-3 py-2 gap-2">
                <i class="bi ${icon}"></i>
                <div class="toast-body p-0 small flex-grow-1">${escapeHtml(message)}</div>
                <button type="button" class="btn-close btn-close-sm ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;
        container.appendChild(toastEl);
        const bsToast = new bootstrap.Toast(toastEl, { delay: 3200 });
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
        bsToast.show();
    }

    function confirmDialog(title, message, confirmLabel = 'Delete') {
        return new Promise((resolve) => {
            const modalEl = document.getElementById('tfConfirmModal');
            if (!modalEl) {
                resolve(window.confirm(message));
                return;
            }
            document.getElementById('tfConfirmTitle').textContent = title;
            document.getElementById('tfConfirmMessage').textContent = message;
            const confirmBtn = document.getElementById('tfConfirmBtn');
            confirmBtn.textContent = confirmLabel;

            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            let decided = false;

            const onConfirm = () => {
                decided = true;
                cleanup();
                modal.hide();
                resolve(true);
            };
            const onHidden = () => {
                cleanup();
                if (!decided) resolve(false);
            };
            const cleanup = () => {
                confirmBtn.removeEventListener('click', onConfirm);
                modalEl.removeEventListener('hidden.bs.modal', onHidden);
            };

            confirmBtn.addEventListener('click', onConfirm);
            modalEl.addEventListener('hidden.bs.modal', onHidden);
            modal.show();
        });
    }

    function applyTheme(theme) {
        const clean = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', clean);
        document.documentElement.setAttribute('data-theme', clean);
        const toggleBtn = document.getElementById('tfThemeToggle');
        if (toggleBtn) {
            toggleBtn.innerHTML = `<i class="bi ${clean === 'dark' ? 'bi-sun' : 'bi-moon'}"></i>`;
        }
        const prefSelect = document.getElementById('prefTheme');
        if (prefSelect) prefSelect.value = clean;
        if (cfg.settings) cfg.settings.theme = clean;
    }

    function updateCounts(counts) {
        if (!counts) return;
        ['my-day', 'important', 'planned', 'all', 'completed'].forEach((key) => {
            const snake = key.replace('-', '_');
            const val = Number(counts[snake] ?? 0);
            document.querySelectorAll(`[data-count-key="${key}"]`).forEach((el) => {
                el.textContent = String(val);
                el.classList.toggle('d-none', val === 0);
            });
        });

        const setText = (attr, val) => {
            document.querySelectorAll(`[data-stat="${attr}"]`).forEach((el) => {
                el.textContent = String(val);
            });
        };
        setText('today-percent', `${counts.my_day_percent ?? 0}%`);
        setText('today-completed', counts.my_day_completed ?? 0);
        setText('today-pending', counts.my_day ?? 0);
        document.querySelectorAll('[data-stat-bar="today-percent"]').forEach((bar) => {
            bar.style.width = `${counts.my_day_percent ?? 0}%`;
            bar.setAttribute('aria-valuenow', String(counts.my_day_percent ?? 0));
        });
    }

    function updateStatsCounters(stats) {
        if (!stats || !stats.totals) return;
        const t = stats.totals;
        ['total', 'pending', 'in_progress', 'completed', 'overdue'].forEach((k) => {
            document.querySelectorAll(`[data-stat="${k}"]`).forEach((el) => {
                el.textContent = String(t[k] ?? 0);
            });
        });
    }

    function renderListsNav(lists) {
        if (!Array.isArray(lists)) return;
        cfg.lists = lists;

        // Update all sidebar nav containers (desktop + mobile offcanvas)
        document.querySelectorAll('[data-lists-nav]').forEach((container) => {
            if (lists.length === 0) {
                container.innerHTML = `<div class="px-2 py-2 text-muted small fst-italic" data-empty-lists-hint>No custom lists yet</div>`;
                return;
            }
            container.innerHTML = lists.map((list) => {
                const isActive = cfg.activePage === 'list' && Number(cfg.activeListId) === Number(list.id);
                const count = Number(list.pending_count ?? 0);
                return `
                    <div class="tf-list-nav-row ${isActive ? 'active' : ''}" data-list-row="${Number(list.id)}">
                        <a href="${escapeHtml(api.url('/lists/' + list.id))}" class="tf-nav-link flex-grow-1 ${isActive ? 'active' : ''}">
                            <span class="d-flex align-items-center gap-2 text-truncate">
                                <span class="tf-list-dot" style="background-color: ${escapeHtml(list.color)};"></span>
                                <i class="bi ${escapeHtml(list.icon || 'bi-list-task')} small opacity-75"></i>
                                <span class="text-truncate">${escapeHtml(list.name)}</span>
                            </span>
                            <span class="tf-nav-count ${count === 0 ? 'd-none' : ''}" data-list-count="${Number(list.id)}">${count}</span>
                        </a>
                        <div class="tf-list-row-actions">
                            <button type="button" class="btn btn-link p-0 tf-mini-action" title="Edit list"
                                    data-action="edit-list"
                                    data-list-id="${Number(list.id)}"
                                    data-list-name="${escapeHtml(list.name)}"
                                    data-list-color="${escapeHtml(list.color)}"
                                    data-list-icon="${escapeHtml(list.icon || 'bi-list-task')}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn btn-link p-0 tf-mini-action text-danger" title="Delete list"
                                    data-action="delete-list"
                                    data-list-id="${Number(list.id)}"
                                    data-list-name="${escapeHtml(list.name)}"
                                    data-list-total="${Number(list.total_count ?? 0)}">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        });

        // Update all <select> elements listing custom lists
        document.querySelectorAll('[data-lists-select], #tfQuickListId, #tfListFilter').forEach((sel) => {
            const currentVal = sel.value;
            const firstOpt = sel.options[0] ? sel.options[0].outerHTML : '<option value="">No List</option>';
            sel.innerHTML = firstOpt + lists.map((l) =>
                `<option value="${Number(l.id)}">${escapeHtml(l.name)}</option>`
            ).join('');
            sel.value = currentVal;
        });
    }

    function formatDateShort(dateStr) {
        if (!dateStr) return '';
        const today = cfg.today || new Date().toISOString().slice(0, 10);
        const tomorrowDt = new Date(today + 'T00:00:00');
        tomorrowDt.setDate(tomorrowDt.getDate() + 1);
        const tomorrow = tomorrowDt.toISOString().slice(0, 10);
        const yesterdayDt = new Date(today + 'T00:00:00');
        yesterdayDt.setDate(yesterdayDt.getDate() - 1);
        const yesterday = yesterdayDt.toISOString().slice(0, 10);

        if (dateStr === today) return 'Today';
        if (dateStr === tomorrow) return 'Tomorrow';
        if (dateStr === yesterday) return 'Yesterday';

        const dt = new Date(dateStr + 'T00:00:00');
        if (Number.isNaN(dt.getTime())) return dateStr;
        return dt.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function formatTimeShort(timeStr) {
        if (!timeStr) return '';
        const parts = timeStr.split(':');
        if (parts.length < 2) return timeStr;
        const h = parseInt(parts[0], 10);
        const m = parts[1];
        if ((cfg.settings && cfg.settings.time_format) === '24h') {
            return `${String(h).padStart(2, '0')}:${m}`;
        }
        const suffix = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${h12}:${m} ${suffix}`;
    }

    // Mini Calendar Widget
    function initMiniCalendar() {
        const container = document.getElementById('tfMiniCalendar');
        const titleEl = document.getElementById('tfMiniCalTitle');
        if (!container || !titleEl) return;

        const now = new Date();
        let viewYear = now.getFullYear();
        let viewMonth = now.getMonth();
        const weekStartsOn = Number((cfg.settings && cfg.settings.week_starts_on) ?? 1);

        function render() {
            const first = new Date(viewYear, viewMonth, 1);
            titleEl.textContent = first.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });

            const dows = weekStartsOn === 1
                ? ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su']
                : ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

            let startOffset = first.getDay() - weekStartsOn;
            if (startOffset < 0) startOffset += 7;

            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const daysInPrev = new Date(viewYear, viewMonth, 0).getDate();
            const todayStr = cfg.today || now.toISOString().slice(0, 10);

            let html = '<div class="tf-mini-cal-grid">';
            dows.forEach((d) => { html += `<div class="tf-mini-cal-dow">${d}</div>`; });

            for (let i = startOffset - 1; i >= 0; i--) {
                html += `<span class="tf-mini-cal-day is-other">${daysInPrev - i}</span>`;
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const ds = `${viewYear}-${String(viewMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const isToday = ds === todayStr;
                html += `<a href="${escapeHtml(api.url('/calendar?date=' + ds))}" class="tf-mini-cal-day ${isToday ? 'is-today' : ''}">${d}</a>`;
            }
            const totalCells = startOffset + daysInMonth;
            const rem = (7 - (totalCells % 7)) % 7;
            for (let i = 1; i <= rem; i++) {
                html += `<span class="tf-mini-cal-day is-other">${i}</span>`;
            }
            html += '</div>';
            container.innerHTML = html;
        }

        document.getElementById('tfMiniCalPrev')?.addEventListener('click', () => {
            viewMonth -= 1;
            if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
            render();
        });
        document.getElementById('tfMiniCalNext')?.addEventListener('click', () => {
            viewMonth += 1;
            if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
            render();
        });
        render();
    }

    // List Create / Edit / Delete Modals
    function initListModals() {
        const listModalEl = document.getElementById('tfListModal');
        const listForm = document.getElementById('tfListModalForm');
        const deleteModalEl = document.getElementById('tfDeleteListModal');
        const deleteForm = document.getElementById('tfDeleteListForm');

        if (!listModalEl || !listForm) return;
        const listModal = bootstrap.Modal.getOrCreateInstance(listModalEl);
        const deleteModal = deleteModalEl ? bootstrap.Modal.getOrCreateInstance(deleteModalEl) : null;

        // Swatch selection
        document.querySelectorAll('#lmColorSwatches .tf-color-swatch').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#lmColorSwatches .tf-color-swatch').forEach((b) => b.classList.remove('selected'));
                btn.classList.add('selected');
                document.getElementById('lmColor').value = btn.dataset.color || '#0C383B';
            });
        });

        function selectColor(color) {
            const upper = String(color || '#0C383B').toUpperCase();
            let matched = false;
            document.querySelectorAll('#lmColorSwatches .tf-color-swatch').forEach((b) => {
                const isMatch = (b.dataset.color || '').toUpperCase() === upper;
                b.classList.toggle('selected', isMatch);
                if (isMatch) matched = true;
            });
            if (!matched) {
                const first = document.querySelector('#lmColorSwatches .tf-color-swatch');
                if (first) first.classList.add('selected');
            }
            document.getElementById('lmColor').value = upper;
        }

        document.addEventListener('click', (ev) => {
            const newBtn = ev.target.closest('[data-action="open-new-list"]');
            if (newBtn) {
                document.getElementById('tfListModalTitle').textContent = 'New List';
                document.getElementById('lmListId').value = '';
                document.getElementById('lmName').value = '';
                document.getElementById('lmIcon').value = 'bi-list-task';
                selectColor('#0C383B');
                listModal.show();
                setTimeout(() => document.getElementById('lmName').focus(), 200);
                return;
            }

            const editBtn = ev.target.closest('[data-action="edit-list"]');
            if (editBtn) {
                document.getElementById('tfListModalTitle').textContent = 'Edit List';
                document.getElementById('lmListId').value = editBtn.dataset.listId || '';
                document.getElementById('lmName').value = editBtn.dataset.listName || '';
                document.getElementById('lmIcon').value = editBtn.dataset.listIcon || 'bi-list-task';
                selectColor(editBtn.dataset.listColor || '#0C383B');
                listModal.show();
                return;
            }

            const delBtn = ev.target.closest('[data-action="delete-list"]');
            if (delBtn && deleteModal) {
                const listId = Number(delBtn.dataset.listId);
                const listName = delBtn.dataset.listName || 'this list';
                const total = Number(delBtn.dataset.listTotal || 0);

                document.getElementById('dlmListId').value = String(listId);
                document.getElementById('dlmListName').textContent = listName;
                document.getElementById('dlmTaskCountNote').textContent =
                    total > 0
                        ? `This list currently contains ${total} task${total === 1 ? '' : 's'}.`
                        : 'This list has no tasks.';
                document.getElementById('dlmOptions').classList.toggle('d-none', total === 0);
                document.getElementById('dlmActionMove').checked = true;

                const targetSel = document.getElementById('dlmTargetList');
                const others = (cfg.lists || []).filter((l) => Number(l.id) !== listId);
                targetSel.innerHTML = '<option value="">No List (Unlisted)</option>' +
                    others.map((l) => `<option value="${Number(l.id)}">${escapeHtml(l.name)}</option>`).join('');

                deleteModal.show();
            }
        });

        listForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const submitBtn = document.getElementById('lmSubmitBtn');
            const id = document.getElementById('lmListId').value;
            const payload = {
                name: document.getElementById('lmName').value.trim(),
                color: document.getElementById('lmColor').value,
                icon: document.getElementById('lmIcon').value,
            };
            if (!payload.name) return;

            submitBtn.disabled = true;
            try {
                const res = id
                    ? await api.put(`/api/lists/${id}`, payload)
                    : await api.post('/api/lists', payload);
                renderListsNav(res.lists);
                listModal.hide();
                showToast(res.message || 'List saved.');

                if (id && Number(cfg.activeListId) === Number(id)) {
                    const titleEl = document.getElementById('tfCurrentListTitle');
                    if (titleEl) titleEl.textContent = payload.name;
                    const badgeEl = document.querySelector('.tf-list-title-badge');
                    if (badgeEl) {
                        badgeEl.style.backgroundColor = payload.color;
                        badgeEl.innerHTML = `<i class="bi ${escapeHtml(payload.icon)}"></i>`;
                    }
                }
            } catch (err) {
                showToast(err.message, 'error');
            } finally {
                submitBtn.disabled = false;
            }
        });

        if (deleteForm && deleteModal) {
            deleteForm.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const btn = document.getElementById('dlmConfirmBtn');
                const listId = Number(document.getElementById('dlmListId').value);
                const action = document.querySelector('input[name="dlm_action"]:checked')?.value || 'move';
                const targetListId = document.getElementById('dlmTargetList').value || null;

                btn.disabled = true;
                try {
                    const res = await api.delete(`/api/lists/${listId}`, {
                        action,
                        target_list_id: targetListId ? Number(targetListId) : null,
                    });
                    renderListsNav(res.lists);
                    updateCounts(res.counts);
                    deleteModal.hide();
                    showToast(res.message || 'List deleted.');

                    if (cfg.activePage === 'list' && Number(cfg.activeListId) === listId) {
                        window.location.href = api.url('/all');
                    } else if (window.TaskFlowTasks && typeof window.TaskFlowTasks.reload === 'function') {
                        window.TaskFlowTasks.reload();
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    btn.disabled = false;
                }
            });
        }
    }

    // Boot
    document.addEventListener('DOMContentLoaded', () => {
        if (cfg.flash && cfg.flash.success) showToast(cfg.flash.success, 'success');
        if (cfg.flash && cfg.flash.error) showToast(cfg.flash.error, 'error');

        document.getElementById('tfThemeToggle')?.addEventListener('click', async () => {
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            try {
                await api.post('/api/settings/preferences', { theme: next });
            } catch (err) {
                showToast(err.message, 'error');
            }
        });

        // Keyboard shortcuts: '/' or Ctrl+K focuses search
        document.addEventListener('keydown', (ev) => {
            const tag = (ev.target.tagName || '').toLowerCase();
            if (ev.key === 'k' && (ev.ctrlKey || ev.metaKey)) {
                const s = document.getElementById('tfSearchInput');
                if (s) { ev.preventDefault(); s.focus(); }
            } else if (ev.key === '/' && !['input', 'textarea', 'select'].includes(tag)) {
                const s = document.getElementById('tfSearchInput');
                if (s) { ev.preventDefault(); s.focus(); }
            }
        });

        initMiniCalendar();
        initListModals();
    });

    window.TaskFlowUI = {
        escapeHtml,
        showToast,
        confirmDialog,
        applyTheme,
        updateCounts,
        updateStatsCounters,
        renderListsNav,
        formatDateShort,
        formatTimeShort,
    };
})();
