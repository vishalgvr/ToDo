/**
 * TaskFlow Settings Page Handlers (Profile, Preferences, Password)
 */
(function () {
    'use strict';

    const api = window.TaskFlowAPI;
    const ui = window.TaskFlowUI;

    document.addEventListener('DOMContentLoaded', () => {
        // Profile Form
        document.getElementById('tfProfileForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const btn = document.getElementById('profSaveBtn');
            btn.disabled = true;
            try {
                const res = await api.post('/api/settings/profile', {
                    name: document.getElementById('profName').value.trim(),
                    email: document.getElementById('profEmail').value.trim(),
                });
                if (res.user) {
                    const first = String(res.user.name || '').split(' ')[0] || '';
                    document.querySelectorAll('[data-user-first-name]').forEach((el) => { el.textContent = first; });
                    document.querySelectorAll('[data-user-name]').forEach((el) => { el.textContent = res.user.name; });
                    document.querySelectorAll('[data-user-email]').forEach((el) => { el.textContent = res.user.email; });
                    const initials = String(res.user.name || 'U')
                        .split(' ')
                        .filter(Boolean)
                        .map((p) => p[0].toUpperCase())
                        .slice(0, 2)
                        .join('');
                    document.querySelectorAll('[data-user-initials]').forEach((el) => { el.textContent = initials || 'U'; });
                }
                ui.showToast(res.message || 'Profile updated.');
            } catch (err) {
                ui.showToast(err.message, 'error');
            } finally {
                btn.disabled = false;
            }
        });

        // Preferences Form
        document.getElementById('tfPreferencesForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const btn = document.getElementById('prefSaveBtn');
            btn.disabled = true;
            try {
                const payload = {
                    theme: document.getElementById('prefTheme').value,
                    default_view: document.getElementById('prefDefaultView').value,
                    week_starts_on: Number(document.getElementById('prefWeekStart').value),
                    date_format: document.getElementById('prefDateFormat').value,
                    time_format: document.getElementById('prefTimeFormat').value,
                    reminder_lead_minutes: Number(document.getElementById('prefLeadMinutes').value || 15),
                    browser_notifications: document.getElementById('prefBrowserNotif').checked ? 1 : 0,
                    email_notifications: document.getElementById('prefEmailNotif').checked ? 1 : 0,
                };
                const res = await api.post('/api/settings/preferences', payload);
                ui.applyTheme(payload.theme);
                if (window.TASKFLOW) window.TASKFLOW.settings = res.settings;
                ui.showToast(res.message || 'Preferences saved.');
            } catch (err) {
                ui.showToast(err.message, 'error');
            } finally {
                btn.disabled = false;
            }
        });

        // Change Password Form
        document.getElementById('tfPasswordForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const btn = document.getElementById('pwSaveBtn');
            btn.disabled = true;
            try {
                const res = await api.post('/api/settings/password', {
                    current_password: document.getElementById('pwCurrent').value,
                    new_password: document.getElementById('pwNew').value,
                    new_password_confirmation: document.getElementById('pwConfirm').value,
                });
                ev.target.reset();
                ui.showToast(res.message || 'Password updated.');
            } catch (err) {
                ui.showToast(err.message, 'error');
            } finally {
                btn.disabled = false;
            }
        });
    });
})();
