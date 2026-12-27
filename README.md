# TaskFlow — Personal Task Management System

TaskFlow is a minimalist, full-stack personal task management web application inspired by Microsoft To Do, Notion, and modern SaaS productivity dashboards.

Built with **Bootstrap 5.3**, **Bootstrap Icons**, **PHP 8.2+ (PDO / MVC)**, **MySQL**, **Vanilla JS (Fetch/AJAX)**, **FullCalendar**, and **Chart.js**.

---

## Features

- **Modern Responsive UI**: Clean white and light-grey surfaces with dark teal (`#0C383B`) accents, rounded cards, soft shadows, collapsible mobile sidebar, desktop right insights panel, and persisted **Light / Dark mode**.
- **Complete Task CRUD**: Create, edit, delete, complete, reopen, set status (`Pending`, `In Progress`, `Completed`), priority (`Low`, `Medium`, `High`), due date & time, descriptions, custom lists, importance star, and My Day toggle.
- **Quick Add & Full Creation Modal**: Create a task instantaneously with just a title, or expand options / use the full modal for reminders, recurrence, descriptions, and lists.
- **Dedicated Views**:
  - **My Day** — Tasks due today or pinned to My Day, separate Overdue section, pending/completed counters, and daily progress bar.
  - **Important** — Starred tasks with one-click toggle.
  - **Planned** — Grouped automatically into *Overdue*, *Today*, *Tomorrow*, *This Week*, and *Later* with priority & list filters.
  - **All Tasks** — Full workspace overview.
  - **Completed** — Archive of finished tasks (reopen anytime).
  - **Custom Lists** — Create, edit, recolor, pick icons, view live task counts, and safely **move or delete** tasks when removing a list.
- **Subtasks / Checklist**: Inline checklist items per task with completion checkboxes, edit, delete, and progress bar.
- **Task Notes**: Add and manage timestamped notes inside any task.
- **Calendar (FullCalendar)**: Monthly, weekly, and daily views. Click a date to create a task, click an event to open task details, and drag-and-drop events to reschedule.
- **Live Search, Filters & Sorting**: Search across task titles, descriptions, and notes; filter by status/important/overdue/priority/list; sort by due date, priority, created date, or alphabetical order.
- **Reminders & Recurring Tasks**:
  - Recurrence rules: *Daily*, *Weekly*, *Monthly*, *Yearly*, or *Custom interval* (with optional end date). Duplicate prevention is enforced both in code and via a MySQL unique index on `(recurrence_source_id, due_date)`.
  - Server-side cron job (`cron/reminders.php`) plus browser Desktop Notifications when permission is granted, with snooze & dismiss support.
- **Statistics Dashboard (Chart.js)**: Live totals (*Total*, *Pending*, *In Progress*, *Completed*, *Overdue*), weekly completed vs. created bar chart, active priority doughnut chart, today's productivity summary, and progress by list — 100% calculated from database records (no hardcoded or sample data).
- **Security**: PDO prepared statements, `password_hash()` / `password_verify()`, CSRF token validation on every state-changing request, strict output escaping, HttpOnly/SameSite session cookies, session regeneration on login, per-user authorization checks on every query, and `.htaccess` protection for internal folders.

---

## Requirements

- **PHP 8.2+** with extensions: `pdo_mysql`, `mbstring`, `json`, `session`
- **MySQL 8.0+** or **MariaDB 10.6+**
- **Apache** (with `mod_rewrite` enabled) or PHP built-in server for local development

---

## Project Structure

```text
TaskFlow/
├── app/
│   ├── bootstrap.php
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── BaseAppController.php
│   │   ├── CalendarController.php
│   │   ├── DashboardController.php
│   │   ├── ListController.php
│   │   ├── NoteController.php
│   │   ├── ReminderController.php
│   │   ├── SettingsController.php
│   │   ├── StatsController.php
│   │   ├── SubtaskController.php
│   │   └── TaskController.php
│   ├── Core/
│   │   ├── Auth.php
│   │   ├── Csrf.php
│   │   ├── Database.php
│   │   ├── Env.php
│   │   ├── Helpers.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Router.php
│   │   ├── Session.php
│   │   ├── Validator.php
│   │   └── View.php
│   ├── Models/
│   │   ├── Reminder.php
│   │   ├── Subtask.php
│   │   ├── Task.php
│   │   ├── TaskList.php
│   │   ├── TaskNote.php
│   │   ├── User.php
│   │   └── UserSetting.php
│   └── Services/
│       ├── RecurrenceService.php
│       ├── ReminderService.php
│       └── StatsService.php
├── config/
│   ├── app.php
│   └── database.php
├── cron/
│   └── reminders.php
├── database/
│   └── database.sql
├── public/
│   ├── .htaccess
│   ├── index.php
│   ├── install.php
│   ├── login.php
│   ├── register.php
│   └── assets/
│       ├── css/app.css
│       ├── images/logo.svg
│       └── js/
│           ├── api.js
│           ├── app.js
│           ├── calendar.js
│           ├── notifications.js
│           ├── settings.js
│           ├── stats.js
│           └── tasks.js
├── resources/views/
│   ├── auth/
│   ├── calendar/
│   ├── dashboard/
│   ├── errors/
│   ├── layouts/
│   ├── partials/
│   ├── settings/
│   └── tasks/
├── routes/
│   ├── api.php
│   └── web.php
├── storage/
│   ├── logs/
│   └── uploads/
├── .env.example
├── .htaccess
└── README.md
```

---

## Installation

### Option A: Guided Web Installer (Recommended)

1. Place this folder in your web server root (e.g., `htdocs/TaskFlow` in XAMPP or `www/TaskFlow` in Laragon) or point your VirtualHost document root to `TaskFlow/public`.
2. Make sure `TaskFlow/storage/` and the project root (to write `.env`) are writable by PHP.
3. Open `http://localhost/TaskFlow/public/install.php` (or `http://your-host/install.php`).
4. Enter your MySQL credentials, application settings, and create your personal account.
5. Click **Install TaskFlow**. The installer will:
   - Create the database if it doesn't exist
   - Import `database/database.sql` (7 tables, no sample data)
   - Create your admin/user account with a secure `password_hash()` password
   - Write `.env`
   - Lock itself via `storage/installed.lock`
6. Sign in at `/login`.

### Option B: Manual CLI Setup

1. Copy `.env.example` to `.env` and fill in your MySQL credentials:
   ```bash
   cp .env.example .env
   ```
2. Create the database and import the schema:
   ```bash
   mysql -u root -p -e "CREATE DATABASE taskflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p taskflow < database/database.sql
   ```
3. Run with PHP's built-in server for quick local testing:
   ```bash
   php -S localhost:8000 -t public public/index.php
   ```
4. Open `http://localhost:8000/register` — when no users exist in the database, TaskFlow allows you to create your initial account and automatically locks public registration afterwards (unless `ALLOW_REGISTRATION=true` is set in `.env`).

---

## Database Schema

All 7 tables are defined in `database/database.sql`:

1. `users` — Accounts, hashed passwords, roles, timestamps
2. `task_lists` — Custom lists with colors, icons, ordering
3. `tasks` — Core tasks, priorities, statuses, My Day flags, recurrence rules & deduplication key
4. `subtasks` — Checklist items linked to tasks
5. `reminders` — Scheduled reminders with delivery status
6. `task_notes` — Timestamped notes attached to tasks
7. `user_settings` — Persisted theme, default view, date/time format, and notification preferences

---

## Setting Up Scheduled Reminders (Cron)

TaskFlow includes `cron/reminders.php` so reminders are processed server-side even when the browser is closed.

### Linux / macOS (`crontab -e`)

```cron
* * * * * /usr/bin/php /path/to/TaskFlow/cron/reminders.php >> /path/to/TaskFlow/storage/logs/cron.log 2>&1
```

### Windows Task Scheduler

1. Create a Basic Task running every 1 minute (or 5 minutes).
2. Action: **Start a program**
   - Program: `C:\xampp\php\php.exe` (adjust to your PHP path)
   - Arguments: `D:\Projects\ToDo\cron\reminders.php`

Logs are written to `storage/logs/reminders.log`.

To enable email delivery in addition to web/browser notifications, configure PHP's mail transport (`sendmail`/SMTP) and set in `.env`:

```env
MAIL_ENABLED=true
MAIL_FROM=noreply@yourdomain.com
```

---

## Production Security Checklist

- Set `APP_DEBUG=false` and `APP_ENV=production` in `.env`
- Keep `ALLOW_REGISTRATION=false` for single-user personal use
- Delete `public/install.php` after installation
- Serve over HTTPS so session cookies are marked `Secure`
- Ensure `storage/logs/` and `storage/uploads/` are not publicly accessible (handled by root `.htaccess`)
