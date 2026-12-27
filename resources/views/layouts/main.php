<?php
$theme = ($settings['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
$hideRight = !empty($hideRightSidebar);
$appBootstrap = [
    'baseUrl' => rtrim(base_path(), '/'),
    'csrfToken' => \App\Core\Csrf::token(),
    'activePage' => $activePage ?? 'my-day',
    'activeListId' => $activeListId ?? null,
    'viewKey' => $viewKey ?? ($activePage ?? 'my-day'),
    'today' => date('Y-m-d'),
    'user' => [
        'id' => (int) ($user['id'] ?? 0),
        'name' => (string) ($user['name'] ?? ''),
        'email' => (string) ($user['email'] ?? ''),
    ],
    'settings' => $settings ?? [],
    'lists' => $lists ?? [],
    'flash' => [
        'success' => $flashSuccess ?? null,
        'error' => $flashError ?? null,
    ],
];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= e($theme) ?>" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e($pageTitle ?? 'TaskFlow') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?php if (!empty($activePage) && $activePage === 'calendar'): ?>
        <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="app-body">
    <div class="app-shell <?= $hideRight ? 'no-right-sidebar' : '' ?>">
        <!-- Mobile Sidebar Offcanvas -->
        <div class="offcanvas offcanvas-start tf-offcanvas-sidebar" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
            <div class="offcanvas-header pb-2">
                <div class="d-flex align-items-center gap-2" id="mobileSidebarLabel">
                    <img src="<?= e(asset('images/logo.svg')) ?>" alt="TaskFlow" width="30" height="30">
                    <span class="fw-bold fs-5 tf-brand-text">TaskFlow</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body p-0">
                <?= \App\Core\View::partial('partials/sidebar', get_defined_vars() + ['isMobile' => true]) ?>
            </div>
        </div>

        <!-- Desktop Left Sidebar -->
        <aside class="tf-sidebar d-none d-lg-flex flex-column" aria-label="Primary navigation">
            <?= \App\Core\View::partial('partials/sidebar', get_defined_vars() + ['isMobile' => false]) ?>
        </aside>

        <!-- Main Column -->
        <div class="tf-main-column d-flex flex-column min-vh-100">
            <?= \App\Core\View::partial('partials/header', get_defined_vars()) ?>

            <main class="tf-main-content flex-grow-1" id="mainContent">
                <?= $content ?>
            </main>
        </div>

        <!-- Desktop Right Sidebar -->
        <?php if (!$hideRight): ?>
            <aside class="tf-right-sidebar d-none d-xl-flex flex-column" aria-label="Insights and calendar">
                <?= \App\Core\View::partial('partials/right-sidebar', get_defined_vars()) ?>
            </aside>
        <?php endif; ?>
    </div>

    <!-- Reusable Modals & Drawers -->
    <?= \App\Core\View::partial('partials/task-modal', ['lists' => $lists ?? [], 'activePage' => $activePage ?? 'my-day', 'activeListId' => $activeListId ?? null]) ?>
    <?= \App\Core\View::partial('partials/task-detail-drawer', ['lists' => $lists ?? []]) ?>
    <?= \App\Core\View::partial('partials/list-modal', []) ?>
    <?= \App\Core\View::partial('partials/delete-list-modal', ['lists' => $lists ?? []]) ?>

    <!-- Generic Confirmation Modal -->
    <div class="modal fade" id="tfConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content tf-modal">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fs-6 fw-bold" id="tfConfirmTitle">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="text-muted small mb-0" id="tfConfirmMessage">Are you sure you want to continue?</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm px-3 rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3 rounded-3" id="tfConfirmBtn">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3 tf-toast-container" id="tfToastContainer"></div>

    <script>
        window.TASKFLOW = <?= json_encode($appBootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php if (!empty($activePage) && $activePage === 'calendar'): ?>
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <?php endif; ?>
    <?php if (!empty($activePage) && $activePage === 'dashboard'): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <?php endif; ?>
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
    <script src="<?= e(asset('js/notifications.js')) ?>"></script>
    <script src="<?= e(asset('js/tasks.js')) ?>"></script>
    <?php if (!empty($activePage) && $activePage === 'calendar'): ?>
        <script src="<?= e(asset('js/calendar.js')) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($activePage) && $activePage === 'dashboard'): ?>
        <script src="<?= e(asset('js/stats.js')) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($activePage) && $activePage === 'settings'): ?>
        <script src="<?= e(asset('js/settings.js')) ?>"></script>
    <?php endif; ?>
</body>
</html>
