/**
 * TaskFlow Dashboard Statistics & Chart.js Visualizations (100% live DB data)
 */
(function () {
    'use strict';

    const api = window.TaskFlowAPI;
    const ui = window.TaskFlowUI;
    let weeklyChart = null;
    let priorityChart = null;

    function isDark() {
        return (document.documentElement.getAttribute('data-theme') || 'light') === 'dark';
    }

    function renderCharts(stats) {
        const textColor = isDark() ? '#CBD5E1' : '#4B5563';
        const gridColor = isDark() ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.06)';

        const weeklyCanvas = document.getElementById('weeklyCompletionChart');
        if (weeklyCanvas && typeof Chart !== 'undefined') {
            const data = {
                labels: stats.weekly.labels,
                datasets: [
                    {
                        label: 'Completed',
                        data: stats.weekly.completed,
                        backgroundColor: isDark() ? '#2CA3AC' : '#0C383B',
                        borderRadius: 6,
                        maxBarThickness: 28,
                    },
                    {
                        label: 'Created',
                        data: stats.weekly.created,
                        backgroundColor: isDark() ? 'rgba(96, 165, 250, 0.55)' : 'rgba(37, 99, 235, 0.3)',
                        borderRadius: 6,
                        maxBarThickness: 28,
                    },
                ],
            };
            if (weeklyChart) {
                weeklyChart.data = data;
                weeklyChart.update();
            } else {
                weeklyChart = new Chart(weeklyCanvas, {
                    type: 'bar',
                    data,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12, usePointStyle: true } },
                        },
                        scales: {
                            x: { ticks: { color: textColor }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0, color: textColor }, grid: { color: gridColor } },
                        },
                    },
                });
            }
        }

        const priCanvas = document.getElementById('priorityChart');
        if (priCanvas && typeof Chart !== 'undefined') {
            const p = stats.priority || { high: 0, medium: 0, low: 0 };
            const values = [p.high, p.medium, p.low];
            const data = {
                labels: ['High', 'Medium', 'Low'],
                datasets: [{
                    data: values,
                    backgroundColor: ['#E11D48', '#D97706', '#0D9488'],
                    borderWidth: 0,
                }],
            };
            if (priorityChart) {
                priorityChart.data = data;
                priorityChart.update();
            } else {
                priorityChart = new Chart(priCanvas, {
                    type: 'doughnut',
                    data,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '66%',
                        plugins: {
                            legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12, usePointStyle: true } },
                        },
                    },
                });
            }
        }
    }

    function updateSummaryDom(stats) {
        ui.updateStatsCounters(stats);
        const rateEl = document.getElementById('statsOverallRate');
        if (rateEl) rateEl.textContent = `${stats.totals.completion_rate}% overall`;

        const td = stats.today || {};
        const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val); };
        set('statsTodayPct', `${td.completion_rate ?? 0}%`);
        set('statsTodayTotal', td.total ?? 0);
        set('statsTodayCompleted', td.completed ?? 0);
        set('statsTodayPending', td.pending ?? 0);
        set('statsCompletedAnyToday', td.completed_today_any ?? 0);
        const bar = document.getElementById('statsTodayBar');
        if (bar) bar.style.width = `${td.completion_rate ?? 0}%`;

        const listBox = document.getElementById('statsByListContainer');
        if (listBox && Array.isArray(stats.by_list)) {
            if (stats.by_list.length === 0) {
                listBox.innerHTML = `<div class="text-center py-4 text-muted small">Create tasks to see progress broken down by list.</div>`;
            } else {
                listBox.innerHTML = `<div class="d-flex flex-column gap-3">` + stats.by_list.map((r) => {
                    const tot = Number(r.total || 0);
                    const done = Number(r.completed || 0);
                    const pct = tot > 0 ? Math.round((done / tot) * 100) : 0;
                    return `
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1 small">
                                <span class="d-flex align-items-center gap-2 fw-medium">
                                    <span class="tf-list-dot" style="background-color: ${ui.escapeHtml(r.color)};"></span>
                                    ${ui.escapeHtml(r.name)}
                                </span>
                                <span class="text-muted x-small">${done} / ${tot} (${pct}%)</span>
                            </div>
                            <div class="progress tf-progress" style="height: 7px;">
                                <div class="progress-bar" style="width: ${pct}%; background-color: ${ui.escapeHtml(r.color)};"></div>
                            </div>
                        </div>
                    `;
                }).join('') + `</div>`;
            }
        }
    }

    async function loadStats() {
        try {
            const res = await api.get('/api/stats');
            if (res.counts) ui.updateCounts(res.counts);
            updateSummaryDom(res.stats);
            renderCharts(res.stats);
        } catch (err) {
            ui.showToast(err.message, 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!document.getElementById('weeklyCompletionChart')) return;
        loadStats();
        document.getElementById('tfRefreshStats')?.addEventListener('click', loadStats);
    });
})();
