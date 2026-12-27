<?php
$user = $user ?? [];
$notifications = $notifications ?? ['badge_count' => 0];
$settings = $settings ?? [];
$badgeCount = (int) ($notifications['badge_count'] ?? 0);
$initials = '';
foreach (explode(' ', trim((string) ($user['name'] ?? 'U'))) as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if (mb_strlen($initials) >= 2) {
        break;
    }
}
$firstName = explode(' ', trim((string) ($user['name'] ?? 'there')))[0];
?>
<header class="tf-header px-3 px-md-4 py-2 d-flex align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
        <button class="btn tf-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Open menu">
            <i class="bi bi-list fs-4"></i>
        </button>
        <div class="min-w-0 d-none d-sm-block">
            <div class="tf-greeting text-truncate">
                <?= e(dynamic_greeting()) ?>, <span class="fw-semibold" data-user-first-name><?= e($firstName) ?></span>
            </div>
            <div class="tf-header-date text-muted small">
                <?= e(format_user_date(date('Y-m-d'), 'l, ' . ($settings['date_format'] ?? 'M j, Y'))) ?>
            </div>
        </div>
        <div class="d-sm-none fw-bold tf-brand-text d-flex align-items-center gap-2">
            <img src="<?= e(asset('images/logo.svg')) ?>" alt="TaskFlow" width="26" height="26">
            <span>TaskFlow</span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-teal btn-sm rounded-3 px-3 d-none d-md-inline-flex align-items-center gap-1" data-action="open-new-task">
            <i class="bi bi-plus-lg"></i>
            <span>New Task</span>
        </button>

        <!-- Theme Toggle -->
        <button type="button" class="btn tf-icon-btn" id="tfThemeToggle" title="Toggle light / dark mode" aria-label="Toggle theme">
            <i class="bi <?= ($settings['theme'] ?? 'light') === 'dark' ? 'bi-sun' : 'bi-moon' ?>"></i>
        </button>

        <!-- Notifications Dropdown -->
        <div class="dropdown">
            <button type="button" class="btn tf-icon-btn position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" id="tfNotifBtn" title="Notifications">
                <i class="bi bi-bell"></i>
                <span class="tf-notif-badge <?= $badgeCount === 0 ? 'd-none' : '' ?>" id="tfNotifBadge">
                    <?= $badgeCount > 99 ? '99+' : $badgeCount ?>
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-end tf-notif-menu p-0 shadow-lg border-0" id="tfNotifDropdown">
                <?= \App\Core\View::partial('partials/notifications-dropdown', ['notifications' => $notifications, 'settings' => $settings]) ?>
            </div>
        </div>

        <!-- User Menu -->
        <div class="dropdown">
            <button type="button" class="btn tf-avatar-btn rounded-circle p-0" data-bs-toggle="dropdown" aria-expanded="false" title="<?= e($user['name'] ?? '') ?>">
                <span class="tf-avatar-circle" data-user-initials><?= e($initials ?: 'U') ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 tf-dropdown-menu">
                <li class="px-3 py-2 border-bottom tf-divider">
                    <div class="fw-semibold small text-truncate" data-user-name><?= e($user['name'] ?? '') ?></div>
                    <div class="text-muted x-small text-truncate" data-user-email><?= e($user['email'] ?? '') ?></div>
                </li>
                <li><a class="dropdown-item small py-2" href="<?= e(url('dashboard')) ?>"><i class="bi bi-bar-chart-line me-2"></i>Statistics</a></li>
                <li><a class="dropdown-item small py-2" href="<?= e(url('settings')) ?>"><i class="bi bi-gear me-2"></i>Settings</a></li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form method="post" action="<?= e(url('logout')) ?>" class="m-0">
                        <?= \App\Core\Csrf::field() ?>
                        <button type="submit" class="dropdown-item small py-2 text-danger">
                            <i class="bi bi-box-arrow-left me-2"></i>Sign Out
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
