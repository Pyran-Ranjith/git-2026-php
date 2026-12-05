# TaskFlow — Multi-Page To-Do List & Reminder System

TaskFlow is a production-structured, multi-page PHP 8 + MySQL 8 + Bootstrap 5.3 To-Do List application featuring session/cookie authentication, task prioritization, overdue highlighting, and automated 24-hour advance reminders via **Email (PHPMailer SMTP)**, **SMS (Twilio)**, and **WhatsApp (Twilio / Meta Cloud API)**.

---

## Features

- **Multi-page architecture** (public landing, auth flows, dashboard, CRUD tasks, profile & preferences, notification delivery log)
- **Authentication & Security**
  - `password_hash()` / `password_verify()` (`PASSWORD_DEFAULT`)
  - `session_regenerate_id(true)` on login + 30-minute inactivity timeout
  - Signed Remember-Me cookie (30 days, hashed token in DB, `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS) + automatic re-authentication on session expiry
  - CSRF tokens on every `POST` form
  - IP + email login rate limiting (5 failed attempts per 15 minutes)
  - 1-hour expiring password reset tokens emailed via PHPMailer
  - PDO prepared statements across all SQL queries + `htmlspecialchars()` escaping
- **Task & Event Management**
  - Create, view, edit, delete (Bootstrap modal confirmation), and toggle Done/Pending
  - Filter by **All | Pending | Completed | Overdue**, search by title, paginate (10/page)
  - Dashboard stats + next 5 upcoming tasks + overdue red highlighting
- **Automated & Manual Multi-Channel Reminders**
  - CLI cron script (`cron/reminder.php`) for tasks due within 24 hours
  - Fail-safe channel dispatchers (never crash on missing/invalid API keys; errors logged to `notifications_log`)
  - Manual **"Send Test Notification"** tool inside `profile.php`

---

## Setup Instructions

### 1. Prerequisites
- PHP **8.1+** with `pdo_mysql`, `curl`, `openssl`, `mbstring`
- MySQL **8.x** (or MariaDB **10.4+**)
- Apache (e.g., XAMPP) with `mod_rewrite` enabled (or PHP built-in server for local testing)
- [PHPMailer](https://github.com/PHPMailer/PHPMailer) (for SMTP email delivery)

### 2. Import Database Schema
1. Start Apache and MySQL (e.g., via XAMPP Control Panel).
2. Import `schema.sql` using phpMyAdmin or CLI:
   ```bash
   mysql -u root -p < schema.sql
   ```
   This creates the `taskflow` database, all tables (`users`, `tasks`, `notifications_log`, `login_attempts`), indexes, foreign keys, and demo seed data.

### 3. Configure `.env`
1. Copy `.env.example` to `.env`:
   ```bash
   cp .env.example .env
   ```
   *(Recommended for production: place `.env` one directory **above** your web root. `includes/functions.php` checks `../.env` first, then `./.env`. Root `.htaccess` also blocks HTTP access to `.env`.)*
2. Update `.env` with:
   - `APP_URL`: Your base URL (e.g., `http://localhost/git-2026-php/G-Ai-Antigravity/03-todolist`)
   - `APP_KEY`: A random 32+ character secret key
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`

### 4. Install PHPMailer (Email Support)
Choose either method:
- **Via Composer** (recommended):
  ```bash
  composer require phpmailer/phpmailer
  ```
- **Without Composer (Manual)**:
  Download PHPMailer from GitHub and place its `src/` folder at `includes/phpmailer/src/` (containing `PHPMailer.php`, `SMTP.php`, `Exception.php`). `config/notifications.php` auto-detects both `vendor/autoload.php` and `includes/phpmailer/src/`.

### 5. Configure SMTP, Twilio SMS & WhatsApp in `.env`
- **SMTP (e.g., Gmail App Password or Mailtrap)**:
  ```env
  SMTP_HOST="smtp.gmail.com"
  SMTP_PORT="587"
  SMTP_USER="your-email@gmail.com"
  SMTP_PASS="your-16-char-app-password"
  SMTP_ENCRYPTION="tls"
  SMTP_FROM_EMAIL="no-reply@yourdomain.com"
  SMTP_FROM_NAME="TaskFlow Reminders"
  ```
- **Twilio SMS & WhatsApp**:
  ```env
  TWILIO_SID="ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
  TWILIO_TOKEN="your_twilio_auth_token"
  TWILIO_FROM="+15005550006"
  WHATSAPP_PROVIDER="twilio"
  TWILIO_WHATSAPP_FROM="whatsapp:+14155238886"
  ```
  *(Optional)* To use **Meta WhatsApp Cloud API** instead of Twilio WhatsApp, set `WHATSAPP_PROVIDER="meta"` and fill `META_WA_TOKEN` and `META_WA_PHONE_ID`.

### 6. Set Up Cron Job (Automated Reminders)
- **Linux / macOS crontab** (runs every 15 minutes):
  ```cron
  */15 * * * * php /var/www/html/taskflow/cron/reminder.php >> /var/log/taskflow-cron.log 2>&1
  ```
- **Windows Task Scheduler (XAMPP)**:
  - Program/script: `C:\xampp\php\php.exe`
  - Arguments: `-f "C:\xampp\htdocs\git-2026-php\G-Ai-Antigravity\03-todolist\cron\reminder.php"`
  - Trigger: Every 15 minutes
- **Manual CLI test**:
  ```bash
  php cron/reminder.php
  ```

---

## Demo Test Credentials

`schema.sql` seeds 1 demo user and 3 sample tasks (1 upcoming due in 6 hours, 1 overdue, 1 completed):
- **Email:** `demo@taskflow.local`
- **Password:** `Password123!`

---

## Assumptions Made

1. **HTTPS & Cookie `Secure` Flag**: Session and Remember-Me cookies automatically set `Secure = true` when served over HTTPS and fall back to `false` on local HTTP (`http://localhost/...`) so local XAMPP development works without silently dropping cookies.
2. **`notifications_log.task_id` Nullable**: Made `task_id` nullable (`ON DELETE CASCADE`) so manual **"Send Test Notification"** runs from `profile.php` are logged alongside automated task reminders.
3. **Rescheduling Resets Reminder Flags**: Editing a task's `due_date` in `task-edit.php` resets `reminder_sent_email`, `reminder_sent_sms`, and `reminder_sent_whatsapp` to `0` so reminders fire for the new deadline.
4. **Retry on Failed Dispatch**: `cron/reminder.php` sets `reminder_sent_<channel> = 1` only when delivery succeeds; failed attempts are logged with `status = 'failed'` so transient outages or fixed credentials can retry on the next cron run.
5. **E.164 Phone Format**: SMS and WhatsApp numbers expect international E.164 formatting (e.g., `+14155552671`).
6. **`login_attempts` Table**: Added to `schema.sql` for persistent IP+email rate limiting (with automatic session fallback if the table is unavailable).
