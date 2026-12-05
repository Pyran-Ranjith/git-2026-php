# todolist
All course files for the tutorial series on 

## #0 Important Note

## #1
[Video link]()


- To run php code, you need to run it on a local server like XAMPP or WAMP. You can access the PHP file using the following link in your browser:
[Php link](https://localhost/git-2026-php/F-FrontEndFunn/bootstrap-v3-sidebar-main/index.php/)

-----------------------------------------
## #2 My Peompt
- create todolist multy page system 
- backend with php and mysql database
- front end with bootstrap 5 html css js
- login/register user system with session and cookies 
- header and footer needed
- events dates should be notified to user by email and sms and whtsapp

## #2 DS Created Peompt
You are an expert full-stack developer. Build a complete, production-quality
multi-page To-Do List web application from scratch. Follow every requirement
below precisely. Do not skip features. Ask no clarifying questions — make
reasonable professional assumptions and document them in a README.md.

=====================================================================
1. PROJECT OVERVIEW
=====================================================================
Build a multi-page (NOT single-page) To-Do List system called "TaskFlow".
Users can register, log in, manage personal tasks with due dates, and
receive automated reminders via Email, SMS, and WhatsApp before a task/event
date arrives.

=====================================================================
2. TECH STACK (STRICT)
=====================================================================
- Backend      : PHP 8.1+ (procedural + PDO, no heavy frameworks)
- Database     : MySQL 8.x (InnoDB, utf8mb4)
- Frontend     : HTML5, CSS3, JavaScript (vanilla), Bootstrap 5.3 (CDN)
- Auth         : PHP Sessions + secure Remember-Me Cookies
- Email        : PHPMailer (SMTP) 
- SMS          : Twilio API (REST via cURL)
- WhatsApp     : Twilio WhatsApp API or Meta WhatsApp Cloud API (cURL)
- Scheduler    : Cron job + PHP CLI script for reminder dispatch
- Env config   : .env file parsed by a small helper (no Composer needed
                 for env parsing; use vlucas/phpdotenv if Composer allowed)

=====================================================================
3. PAGES REQUIRED (Multi-page architecture)
=====================================================================
Public pages:
  - index.php            → Landing / marketing page
  - register.php         → User registration form
  - login.php            → Login form (with "Remember me" checkbox)
  - forgot-password.php  → Request reset link
  - reset-password.php   → Set new password via token

Protected pages (redirect to login.php if not authenticated):
  - dashboard.php        → Overview stats + upcoming reminders
  - tasks.php            → List all tasks (filter: all/pending/done/overdue)
  - task-create.php      → Create new task/event
  - task-edit.php?id=X   → Edit task
  - task-view.php?id=X   → Task details
  - profile.php          → Edit profile, phone number, WhatsApp number,
                           notification preferences
  - notifications.php    → Notification log (sent reminders)
  - logout.php           → Destroy session + cookie

Shared includes:
  - includes/header.php  → Bootstrap navbar, user menu, session state
  - includes/footer.php  → Footer with links, copyright, year auto
  - includes/auth.php    → Session check middleware
  - includes/db.php      → PDO connection
  - includes/functions.php → Helpers (sanitize, redirect, flash, csrf)

=====================================================================
4. DATABASE SCHEMA (create schema.sql)
=====================================================================
Tables:
  users
    id PK, name, email UNIQUE, password_hash, phone, whatsapp,
    email_optin TINYINT, sms_optin TINYINT, whatsapp_optin TINYINT,
    remember_token, reset_token, reset_expires, created_at, updated_at

  tasks
    id PK, user_id FK, title, description, due_date DATETIME,
    priority ENUM('low','medium','high'), status ENUM('pending','done'),
    reminder_sent_email TINYINT, reminder_sent_sms TINYINT,
    reminder_sent_whatsapp TINYINT, created_at, updated_at

  notifications_log
    id PK, task_id FK, user_id FK, channel ENUM('email','sms','whatsapp'),
    status ENUM('sent','failed'), response TEXT, sent_at

Include indexes on tasks(user_id, due_date, status) and FKs with
ON DELETE CASCADE.

=====================================================================
5. AUTHENTICATION REQUIREMENTS
=====================================================================
- Passwords hashed with password_hash() (PASSWORD_DEFAULT).
- Login sets $_SESSION['user_id'], $_SESSION['user_name'].
- "Remember me" sets a signed cookie (token stored hashed in DB,
  HttpOnly, Secure, SameSite=Lax, 30 days).
- Auto-login via remember token on session expiry.
- CSRF token on ALL POST forms (hidden input + verify in handler).
- Rate-limit login attempts (max 5 per 15 min per IP+email, log in DB
  or session).
- Password reset via emailed token (expires in 1 hour).
- Session fixation protection: session_regenerate_id(true) on login.
- Session timeout: 30 minutes inactivity.

=====================================================================
6. TASK / EVENT FEATURES
=====================================================================
- CRUD tasks (create, read, update, delete, mark done/undone).
- Fields: title, description, due date + time, priority.
- Filters on tasks.php: All | Pending | Completed | Overdue.
- Search by title.
- Pagination (10 per page).
- Dashboard: counts (total, pending, done, overdue) + next 5 upcoming.
- Overdue tasks visually highlighted in red.

=====================================================================
7. REMINDER SYSTEM (Email + SMS + WhatsApp)
=====================================================================
Create cron/reminder.php (CLI runnable) that:
  - Finds tasks with due_date BETWEEN NOW() AND NOW()+24h
    where reminder_sent_<channel> = 0.
  - For each, checks the user's opt-in flag for that channel.
  - Sends reminder, logs result, marks reminder_sent_<channel> = 1.

Email: PHPMailer, HTML template, task title + due date + link.
SMS   : Twilio REST API via cURL.
WhatsApp: Twilio WhatsApp API via cURL (or Meta Cloud API).

Also provide:
  - config/notifications.php → credentials loaded from .env
  - .env.example with all required keys (SMTP_*, TWILIO_SID,
    TWILIO_TOKEN, TWILIO_FROM, TWILIO_WHATSAPP_FROM, etc.)
  - Cron example: */15 * * * * php /path/cron/reminder.php
  - A manual "Send test notification" button in profile.php.

Important: Make notifications FAIL-SAFE — if a channel is misconfigured,
log the error and continue; never crash the app.

=====================================================================
8. HEADER & FOOTER
=====================================================================
Header:
  - Bootstrap 5 navbar (brand "TaskFlow", nav links change based on
    auth state, user dropdown with Profile/Logout).
  - Flash message area below navbar.

Footer:
  - 3-column footer (About, Quick Links, Contact).
  - Auto-updating © <?= date('Y') ?> TaskFlow.
  - Sticky to bottom of viewport.

=====================================================================
9. UI / UX REQUIREMENTS
=====================================================================
- Bootstrap 5.3 via CDN + custom style.css for tweaks.
- Fully responsive (mobile-first).
- Use Bootstrap components: cards, badges for priority, modals for
  delete confirmation, toasts for flash messages.
- Form validation (client-side HTML5 + server-side PHP).
- Accessible: labels, aria attributes, sufficient contrast.
- Loading spinner on form submit.

=====================================================================
10. SECURITY CHECKLIST (must implement)
=====================================================================
- PDO prepared statements everywhere (no string-concat SQL).
- htmlspecialchars() on all output.
- CSRF protection on all POST.
- Password hashing (password_hash / password_verify).
- Session cookie flags: HttpOnly, Secure, SameSite.
- .env excluded from web root; .htaccess deny for includes/ and config/.
- Input validation + length limits.
- No credentials hard-coded anywhere.

=====================================================================
11. PROJECT FILE STRUCTURE (follow exactly)
=====================================================================
taskflow/
├── .env.example
├── .htaccess
├── README.md
├── schema.sql
├── index.php
├── register.php
├── login.php
├── logout.php
├── forgot-password.php
├── reset-password.php
├── dashboard.php
├── tasks.php
├── task-create.php
├── task-edit.php
├── task-view.php
├── profile.php
├── notifications.php
├── includes/
│   ├── db.php
│   ├── auth.php
│   ├── functions.php
│   ├── header.php
│   └── footer.php
├── config/
│   └── notifications.php
├── cron/
│   └── reminder.php
└── assets/
    ├── css/style.css
    └── js/app.js

=====================================================================
12. DELIVERABLES
=====================================================================
1. All files above, complete and runnable.
2. schema.sql with sample seed data (1 demo user, 3 sample tasks).
3. README.md containing:
   - Setup steps (DB import, .env, SMTP, Twilio config)
   - Cron setup instructions
   - Test credentials for the demo user
   - Assumptions made
4. Inline comments on non-obvious logic.
5. A final summary listing what was built and what needs
   real credentials (SMTP/Twilio) to function end-to-end.

Begin now. Generate every file in full — no placeholders, no "TODO"
stubs except where a real API key is required (mark those clearly).

## Antigravity Note
Ran check workspace and PHP tools · Exited with code 1
Analyzed README-My.md:L1-235
Ran check PHP modules, Composer, and MySQL
Ran check if MySQL is running · Exited with code 1
Ran generate bcrypt hash for demo user
Created .env.example
Created .htaccess
Created schema.sql
Created functions.php
Created db.php
Created auth.php
Created notifications.php
Created header.php
Created footer.php
Created style.css
Created app.js
Edited app.js
Created index.php
Created register.php
Created login.php
Created logout.php
Created forgot-password.php
Created reset-password.php
Created dashboard.php
Created tasks.php
Created task-create.php
Created task-edit.php
Created task-view.php
Created profile.php
Created notifications.php
Created reminder.php
Created README.md
Ran run PHP syntax check on all files
Ran verify helpers and project file tree
Ran run PHP helper and fail-safe notification test · Exited with code 1
Created verify.php
Edited verify.php
Ran run PHP verification script

Built the complete **TaskFlow** multi-page To-Do List and multi-channel reminder web application in `c:\xampp\htdocs\git-2026-php\G-Ai-Antigravity\03-todolist`.

---

### What Was Built

#### 1. Configuration, Security & Database
- [schema.sql](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/schema.sql): `taskflow` MySQL 8.x / MariaDB InnoDB `utf8mb4` schema with `users`, `tasks` (indexed on `(user_id, due_date, status)`), `notifications_log`, `login_attempts`, `ON DELETE CASCADE` foreign keys, plus 1 seeded demo user (`demo@taskflow.local` / `Password123!`) and 3 sample tasks (upcoming, overdue, completed).
- [.env.example](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/.env.example): Environment template for app, DB, SMTP, Twilio SMS, and Twilio/Meta WhatsApp settings.
- [.htaccess](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/.htaccess): Blocks directory listing and direct HTTP access to `includes/`, `config/`, `cron/`, `.env`, `schema.sql`, and `README.md`, and sets security response headers.
- [includes/db.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/includes/db.php): Singleton PDO connection with `ERRMODE_EXCEPTION` and `ATTR_EMULATE_PREPARES => false`.
- [includes/functions.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/includes/functions.php): Zero-dependency `.env` loader (also supports `vlucas/phpdotenv` via Composer if installed), `e()` escaping, input sanitization, CSRF token generation/verification, flash messages, session cookie setup (`HttpOnly`, `SameSite=Lax`, adaptive `Secure` for HTTPS), and 30-minute inactivity timeout.
- [includes/auth.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/includes/auth.php): `require_auth()`, `session_regenerate_id(true)` on login, signed Remember-Me cookie verification with DB `password_hash` storage and token rotation on auto-login, and IP + email login rate limiting (5 failed attempts / 15 min).

#### 2. Shared Layout & Frontend Assets
- [includes/header.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/includes/header.php): Bootstrap 5.3.3 CDN navbar (adapts links to auth state, user dropdown for Profile/Logout) and Bootstrap Toast flash notifications below the navbar.
- [includes/footer.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/includes/footer.php): Sticky 3-column footer (About, Quick Links, Contact & Support) with auto-updating copyright year.
- [assets/css/style.css](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/assets/css/style.css) & [assets/js/app.js](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/assets/js/app.js): Overdue red highlighting, Toast auto-show, Bootstrap client-side validation + submit loading spinners (preserving submit button names/values), delete confirmation modal binding, and password visibility toggles.

#### 3. Public & Authentication Pages
- [index.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/index.php): Marketing/landing page.
- [register.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/register.php): Registration with `password_hash(..., PASSWORD_DEFAULT)`, optional E.164 phone/WhatsApp fields, and opt-in checkboxes.
- [login.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/login.php): Login with Remember-Me checkbox, CSRF, and rate limiting.
- [logout.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/logout.php): Clears DB `remember_token`, Remember-Me cookie, and PHP session.
- [forgot-password.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/forgot-password.php) & [reset-password.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/reset-password.php): 1-hour SHA-256 hashed reset token emailed via `send_email_notification()`.

#### 4. Protected Task & Notification Pages
- [dashboard.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/dashboard.php): Total/Pending/Completed/Overdue stat cards, next 5 upcoming tasks, overdue alert section, and channel opt-in summary.
- [tasks.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/tasks.php): Filter pills (`all`, `pending`, `done`, `overdue`), title search, 10-per-page pagination, overdue red row highlights, quick completion toggle, and Bootstrap delete confirmation modal.
- [task-create.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/task-create.php), [task-edit.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/task-edit.php), [task-view.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/task-view.php): Full CRUD with `user_id` ownership checks, reminder flag reset when `due_date` changes, and per-task reminder history.
- [profile.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/profile.php): Edit profile, phone/WhatsApp numbers, opt-ins, password change, and manual **Send Test Notification** form (Email / SMS / WhatsApp).
- [notifications.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/notifications.php): Paginated delivery log filterable by channel.

#### 5. Reminder Dispatch & Documentation
- [config/notifications.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/config/notifications.php): Fail-safe dispatchers for **PHPMailer SMTP**, **Twilio SMS (cURL)**, and **Twilio WhatsApp / Meta WhatsApp Cloud API (cURL)**.
- [cron/reminder.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/cron/reminder.php): CLI-only script finding pending tasks due within 24 hours (`BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)`), dispatching opted-in channels, logging to `notifications_log`, and setting `reminder_sent_<channel> = 1` on success.
- [README.md](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/README.md): Full setup guide, cron instructions, demo credentials, and documented assumptions.

---

### Verification Performed
- Ran `php -l` across all 20 `.php` files: **0 syntax errors**.
- Executed CLI assertions against [includes/auth.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/includes/auth.php) and [config/notifications.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/config/notifications.php): verified E.164 phone validation, XSS escaping, overdue detection, HTML email template escaping, and fail-safe unconfigured Email/SMS/WhatsApp returns (`ALL_ASSERTIONS_PASSED`).
- Note: MySQL was not running locally during verification, so live DB queries and end-to-end HTTP form submissions were not executed against a live MySQL instance yet.

---

### What Is Needed for End-to-End Execution
1. **Database & `.env`**: Start MySQL, import [schema.sql](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/schema.sql), and copy [.env.example](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/.env.example) to `.env` with your `DB_*` credentials and a random `APP_KEY`.
2. **PHPMailer**: Composer is not installed in the current environment; install PHPMailer via `composer require phpmailer/phpmailer` or drop PHPMailer's `src/` folder into `includes/phpmailer/src/`.
3. **Real Messaging Credentials in `.env`**:
   - **Email**: Real `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL`.
   - **SMS**: Real `TWILIO_SID`, `TWILIO_TOKEN`, `TWILIO_FROM`.
   - **WhatsApp**: Real `TWILIO_WHATSAPP_FROM` (or `WHATSAPP_PROVIDER="meta"` with `META_WA_TOKEN` and `META_WA_PHONE_ID`).
4. **Cron / Task Scheduler**: Schedule `php cron/reminder.php` every 15 minutes as documented in [README.md](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/03-todolist/README.md).