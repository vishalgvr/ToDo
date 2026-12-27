<?php
$user = $user ?? [];
$settings = $settings ?? [];
?>
<div class="tf-page-header mb-4">
    <h1 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
        <i class="bi bi-gear text-teal"></i><?= e($heading) ?>
    </h1>
    <p class="text-muted small mb-0"><?= e($subheading) ?></p>
</div>

<div class="row g-4" style="max-width: 960px;">
    <!-- Profile -->
    <div class="col-12">
        <div class="tf-widget-card p-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-person me-2 text-teal"></i>Profile Information</h2>
            <form id="tfProfileForm" class="row g-3">
                <div class="col-md-6">
                    <label for="profName" class="form-label small fw-medium">Full Name</label>
                    <input type="text" id="profName" name="name" class="form-control" value="<?= e($user['name'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="profEmail" class="form-label small fw-medium">Email Address</label>
                    <input type="email" id="profEmail" name="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-teal btn-sm rounded-3 px-4" id="profSaveBtn">Save Profile</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Preferences -->
    <div class="col-12">
        <div class="tf-widget-card p-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-sliders me-2 text-teal"></i>Appearance &amp; Preferences</h2>
            <form id="tfPreferencesForm" class="row g-3">
                <div class="col-md-4">
                    <label for="prefTheme" class="form-label small fw-medium">Theme</label>
                    <select id="prefTheme" name="theme" class="form-select">
                        <option value="light" <?= ($settings['theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light Mode</option>
                        <option value="dark" <?= ($settings['theme'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Dark Mode</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="prefDefaultView" class="form-label small fw-medium">Default View</label>
                    <select id="prefDefaultView" name="default_view" class="form-select">
                        <?php foreach ([
                            'my-day' => 'My Day',
                            'important' => 'Important',
                            'planned' => 'Planned',
                            'all' => 'All Tasks',
                            'calendar' => 'Calendar',
                            'dashboard' => 'Statistics Dashboard',
                        ] as $k => $lbl): ?>
                            <option value="<?= $k ?>" <?= ($settings['default_view'] ?? 'my-day') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="prefWeekStart" class="form-label small fw-medium">Week Starts On</label>
                    <select id="prefWeekStart" name="week_starts_on" class="form-select">
                        <option value="1" <?= (int) ($settings['week_starts_on'] ?? 1) === 1 ? 'selected' : '' ?>>Monday</option>
                        <option value="0" <?= (int) ($settings['week_starts_on'] ?? 1) === 0 ? 'selected' : '' ?>>Sunday</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="prefDateFormat" class="form-label small fw-medium">Date Format</label>
                    <select id="prefDateFormat" name="date_format" class="form-select">
                        <?php foreach (['M j, Y' => 'Dec 27, 2026', 'Y-m-d' => '2026-12-27', 'd/m/Y' => '27/12/2026', 'm/d/Y' => '12/27/2026', 'd M Y' => '27 Dec 2026'] as $fmt => $example): ?>
                            <option value="<?= e($fmt) ?>" <?= ($settings['date_format'] ?? 'M j, Y') === $fmt ? 'selected' : '' ?>><?= e($example) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="prefTimeFormat" class="form-label small fw-medium">Time Format</label>
                    <select id="prefTimeFormat" name="time_format" class="form-select">
                        <option value="12h" <?= ($settings['time_format'] ?? '12h') === '12h' ? 'selected' : '' ?>>12-hour (2:30 PM)</option>
                        <option value="24h" <?= ($settings['time_format'] ?? '12h') === '24h' ? 'selected' : '' ?>>24-hour (14:30)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="prefLeadMinutes" class="form-label small fw-medium">Default Reminder Lead (min)</label>
                    <input type="number" id="prefLeadMinutes" name="reminder_lead_minutes" class="form-control" min="0" max="10080" value="<?= (int) ($settings['reminder_lead_minutes'] ?? 15) ?>">
                </div>

                <div class="col-12 pt-2">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="prefBrowserNotif" name="browser_notifications" value="1" <?= !empty($settings['browser_notifications']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="prefBrowserNotif">Enable browser desktop notifications for reminders</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="prefEmailNotif" name="email_notifications" value="1" <?= !empty($settings['email_notifications']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="prefEmailNotif">Enable server-side email reminders (requires cron &amp; mail config)</label>
                    </div>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-teal btn-sm rounded-3 px-4" id="prefSaveBtn">Save Preferences</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="col-12">
        <div class="tf-widget-card p-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-shield-lock me-2 text-teal"></i>Change Password</h2>
            <form id="tfPasswordForm" class="row g-3">
                <div class="col-md-4">
                    <label for="pwCurrent" class="form-label small fw-medium">Current Password</label>
                    <input type="password" id="pwCurrent" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="col-md-4">
                    <label for="pwNew" class="form-label small fw-medium">New Password (min 8 chars)</label>
                    <input type="password" id="pwNew" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="col-md-4">
                    <label for="pwConfirm" class="form-label small fw-medium">Confirm New Password</label>
                    <input type="password" id="pwConfirm" name="new_password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-teal btn-sm rounded-3 px-4" id="pwSaveBtn">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
