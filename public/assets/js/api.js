/**
 * TaskFlow Fetch / AJAX API helper with automatic CSRF token & base URL handling.
 */
(function () {
    'use strict';

    const cfg = window.TASKFLOW || {};
    const baseUrl = (cfg.baseUrl || '').replace(/\/+$/, '');

    function buildUrl(path) {
        if (/^https?:\/\//i.test(path)) return path;
        const clean = '/' + String(path || '').replace(/^\/+/, '');
        return baseUrl + clean;
    }

    function getCsrf() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return (meta && meta.content) || cfg.csrfToken || '';
    }

    async function request(method, path, body = null) {
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (method !== 'GET' && method !== 'HEAD') {
            headers['X-CSRF-Token'] = getCsrf();
        }

        const options = { method, headers, credentials: 'same-origin' };
        if (body !== null && method !== 'GET') {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const res = await fetch(buildUrl(path), options);
        let data = {};
        try {
            data = await res.json();
        } catch (_) {
            data = { success: false, message: 'Unexpected server response.' };
        }

        if (!res.ok || data.success === false) {
            const err = new Error(data.message || `Request failed (${res.status})`);
            err.status = res.status;
            err.data = data;
            if (res.status === 401) {
                window.location.href = buildUrl('/login');
            }
            throw err;
        }
        return data;
    }

    window.TaskFlowAPI = {
        url: buildUrl,
        get: (path) => request('GET', path),
        post: (path, body) => request('POST', path, body),
        put: (path, body) => request('PUT', path, body),
        patch: (path, body) => request('PATCH', path, body),
        delete: (path, body) => request('DELETE', path, body),
    };
})();
