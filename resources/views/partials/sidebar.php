<?php
$counts = $counts ?? [];
$lists = $lists ?? [];
$activePage = $activePage ?? 'my-day';
$activeListId = $activeListId ?? null;
$isMobile = !empty($isMobile);
$navItems = [
    ['key' => 'my-day', 'label' => 'My Day', 'icon' => 'bi-sun', 'href' => url('my-day'), 'count' => (int) ($counts['my_day'] ?? 0)],
    ['key' => 'important', 'label' => 'Important', 'icon' => 'bi-star', 'href' => url('important'), 'count' => (int) ($counts['important'] ?? 0)],
    ['key' => 'planned', 'label' => 'Planned', 'icon' => 'bi-calendar-event', 'href' => url('planned'), 'count' => (int) ($counts['planned'] ?? 0)],
    ['key' => 'all', 'label' => 'All Tasks', 'icon' => 'bi-inboxes', 'href' => url('all'), 'count' => (int) ($counts['all'] ?? 0)],
    ['key' => 'completed', 'label' => 'Completed', 'icon' => 'bi-check2-circle', 'href' => url('completed'), 'count' => (int) ($counts['completed'] ?? 0)],
];
$extraItems = [
    ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'bi-calendar3', 'href' => url('calendar')],
    ['key' => 'dashboard', 'label' => 'Statistics', 'icon' => 'bi-bar-chart-line', 'href' => url('dashboard')],
];
?>
<div class="tf-sidebar-inner d-flex flex-column h-100">
    <?php if (!$isMobile): ?>
        <div class="tf-sidebar-brand px-3 pt-4 pb-3 d-flex align-items-center gap-2">
            <a href="<?= e(url('my-day')) ?>" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="<?= e(asset('images/logo.svg')) ?>" alt="TaskFlow" width="34" height="34">
                <span class="fw-bold fs-5 tf-brand-text">TaskFlow</span>
            </a>
        </div>
    <?php endif; ?>

    <nav class="tf-sidebar-nav flex-grow-1 px-2 overflow-y-auto">
        <div class="tf-nav-section mb-3">
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="tf-nav-link <?= $activePage === $item['key'] ? 'active' : '' ?>"
                   data-nav-key="<?= e($item['key']) ?>">
                    <span class="d-flex align-items-center gap-2 text-truncate">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span class="text-truncate"><?= e($item['label']) ?></span>
                    </span>
                    <span class="tf-nav-count <?= $item['count'] === 0 ? 'd-none' : '' ?>" data-count-key="<?= e($item['key']) ?>">
                        <?= $item['count'] ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="tf-nav-section mb-3 pt-2 border-top tf-divider">
            <?php foreach ($extraItems as $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="tf-nav-link <?= $activePage === $item['key'] ? 'active' : '' ?>">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Custom Lists -->
        <div class="tf-nav-section pt-2 border-top tf-divider">
            <div class="d-flex align-items-center justify-content-between px-2 mb-1">
                <span class="tf-nav-label">My Lists</span>
                <button type="button" class="btn btn-link btn-sm p-0 tf-icon-btn" title="Create new list" data-action="open-new-list">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div class="tf-custom-lists-container" data-lists-nav>
                <?php if ($lists === []): ?>
                    <div class="px-2 py-2 text-muted small fst-italic" data-empty-lists-hint>
                        No custom lists yet
                    </div>
                <?php else: ?>
                    <?php foreach ($lists as $list): ?>
                        <?php $lActive = $activePage === 'list' && (int) $activeListId === (int) $list['id']; ?>
                        <div class="tf-list-nav-row <?= $lActive ? 'active' : '' ?>" data-list-row="<?= (int) $list['id'] ?>">
                            <a href="<?= e(url('lists/' . (int) $list['id'])) ?>" class="tf-nav-link flex-grow-1 <?= $lActive ? 'active' : '' ?>">
                                <span class="d-flex align-items-center gap-2 text-truncate">
                                    <span class="tf-list-dot" style="background-color: <?= e($list['color']) ?>;"></span>
                                    <i class="bi <?= e($list['icon'] ?: 'bi-list-task') ?> small opacity-75"></i>
                                    <span class="text-truncate"><?= e($list['name']) ?></span>
                                </span>
                                <span class="tf-nav-count <?= (int) $list['pending_count'] === 0 ? 'd-none' : '' ?>" data-list-count="<?= (int) $list['id'] ?>">
                                    <?= (int) $list['pending_count'] ?>
                                </span>
                            </a>
                            <div class="tf-list-row-actions">
                                <button type="button" class="btn btn-link p-0 tf-mini-action" title="Edit list"
                                        data-action="edit-list"
                                        data-list-id="<?= (int) $list['id'] ?>"
                                        data-list-name="<?= e($list['name']) ?>"
                                        data-list-color="<?= e($list['color']) ?>"
                                        data-list-icon="<?= e($list['icon'] ?: 'bi-list-task') ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-link p-0 tf-mini-action text-danger" title="Delete list"
                                        data-action="delete-list"
                                        data-list-id="<?= (int) $list['id'] ?>"
                                        data-list-name="<?= e($list['name']) ?>"
                                        data-list-total="<?= (int) $list['total_count'] ?>">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" class="tf-nav-link tf-new-list-btn w-100 border-0 bg-transparent text-start mt-1" data-action="open-new-list">
                <span class="d-flex align-items-center gap-2 text-muted">
                    <i class="bi bi-plus-circle"></i>
                    <span>New List</span>
                </span>
            </button>
        </div>
    </nav>

    <div class="tf-sidebar-footer p-2 border-top tf-divider">
        <a href="<?= e(url('settings')) ?>" class="tf-nav-link <?= $activePage === 'settings' ? 'active' : '' ?>">
            <span class="d-flex align-items-center gap-2">
                <i class="bi bi-gear"></i>
                <span>Settings</span>
            </span>
        </a>
        <form method="post" action="<?= e(url('logout')) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <button type="submit" class="tf-nav-link w-100 border-0 bg-transparent text-start text-danger-emphasis">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Sign Out</span>
                </span>
            </button>
        </form>
    </div>
</div>
