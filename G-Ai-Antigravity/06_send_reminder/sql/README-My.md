# 06-send_reminder
All course files for the tutorial series on 

## #0 Important Note from DS
- Google application password Php Mailer / uren xmcd nfpq cxbp

## #1
[Video link]()

## #1.1
- To run php code, you need to run it on a local server like XAMPP or WAMP. You can access the PHP file using the following link in your browser:
[Php link](http://localhost/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/??.php/)

-----------------------------------------
## #2 My Peompt
- create simple php pgm to send daily reminders of diary entries to the gmail address of ranjithimas@gmail.com. 
- add fields in the diary table to update the sent reminder date and time.
- pgm name: send_reminder.php
- use existing table: diary of datamase ranjith_personal (for sql script ranjith_personal.sql: C:\xampp\htdocs\git-2026-php\G-Ai-Antigravity\06_send_reminder\sql\sql-backup-ranjith_personal-05-12-2026\ranjith_personal.sql)
- to send email use php mailer pgm (C:\xampp\htdocs\git-2026-php\G-Ai-Antigravity\05-PhpMailFunctionTest\send_gmail_test.php)
- check the sent reminder date in the diary table to avoid sending duplicate reminders for the same diary entry. 

## #2.1 Antigravity Solution
Ran list workspace files
Analyzing C:
Analyzed send_gmail_test.php:L1-14
Ran find diary table in SQL dump
Analyzed send_gmail.php:L1-220
Ran list sibling project folders
Ran check live MySQL diary table · Exited with code 1
Ran check PHP version and MySQL process · Exited with code 1
Ran check 03-todolist files
Ran check live MySQL diary table
Ran list PHPMailer test folder
Ran inspect diary entries and statuses
Ran check pending diary rows
Ran list htdocs folders
Ran check cron and WhatsApp examples
Analyzed README-My.md:L1-162
Analyzed reminder.php:L1-100
Analyzing reminder.php:L1-100
Ran view all diary rows by status
Ran check MySQL time and diary columns
Ran check PHP default timezone
Created add_reminder_fields.sql
Ran add reminder columns to diary table
Ran check PHP extensions pdo_mysql and openssl
Created send_reminder.php
Edited send_reminder.php
Edited send_reminder.php
Ran lint send_reminder.php syntax
Ran dry-run send_reminder.php against MySQL · Exited with code 1
Ran dry-run send_reminder.php against MySQL
Ran verify duplicate reminder filter in transaction · Exited with code 1
Ran verify duplicate reminder filter in transaction · Exited with code 1
Created test_filter.php
Ran verify duplicate reminder filter in transaction

Added the reminder tracking columns to `ranjith_personal.diary` and created [send_reminder.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/send_reminder.php) to send daily Gmail reminders using [send_gmail.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/send_gmail.php) (the same helper and credentials used by [send_gmail_test.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/send_gmail_test.php)).

### Changes Made

1. **Database Schema (`ranjith_personal.diary`)**
   - Saved migration script: [add_reminder_fields.sql](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/sql/add_reminder_fields.sql)
   - Executed `ALTER TABLE` on the live `ranjith_personal.diary` table to add:
     - `reminder_sent_date` (`DATE NULL DEFAULT NULL`)
     - `reminder_sent_time` (`TIME NULL DEFAULT NULL`)
   - Left the backup dump [ranjith_personal.sql](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/sql/sql-backup-ranjith_personal-05-12-2026/ranjith_personal.sql) untouched.

2. **Reminder Script ([send_reminder.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/send_reminder.php))**
   - Sets PHP timezone to `Asia/Colombo` so date/time checks match local MySQL time.
   - Queries `diary` for all rows where `status = 'pending'` and `(reminder_sent_date IS NULL OR reminder_sent_date < :today)`.
   - Sends one email per eligible entry to `ranjithimas@gmail.com` via `sendGmail()`.
   - Updates `reminder_sent_date` and `reminder_sent_time` immediately after each successful send so re-running the script on the same day skips already-reminded entries, while reminding again on subsequent days if `status` remains `'pending'`.
   - Supports optional dry-run mode (`--dry-run` in CLI, `?dry_run=1` in browser).

### Verification

- `php -l send_reminder.php`: No syntax errors detected.
- `DESCRIBE ranjith_personal.diary`: Confirmed `reminder_sent_date` (`date`, nullable) and `reminder_sent_time` (`time`, nullable) exist.
- `php send_reminder.php --dry-run`: Connected to `ranjith_personal` and listed all `7` eligible `pending` entries for `2026-12-05`.
- Rolled-back PDO transaction test: Confirmed marking `id=1` with today's date reduced eligible entries from `7` to `6`, while marking `id=1` with yesterday's date kept it eligible (`7`).
- *Note*: Live Gmail SMTP sending was not executed during verification so your `diary` rows remain unmarked (`NULL`) for your first real run.

### How to Run

- **CLI**:
  ```powershell
  C:\xampp\php\php.exe C:\xampp\htdocs\git-2026-php\G-Ai-Antigravity\06_send_reminder\send_reminder.php
  ```
- **Browser**: `http://localhost/git-2026-php/G-Ai-Antigravity/06_send_reminder/send_reminder.php` (add `?dry_run=1` to preview without sending).

## #2.2 Antigravity Solution Modify Prompt
 - add numeric field `days_before` to `ranjith_personal.diary` to allow each entry to specify how many days in advance the reminder should be sent (default `1` for same-day reminders).
 - change condition as follows:
 Fetches pending entries from `ranjith_personal.diary` that have not yet been
reminded today (`reminder_sent_date IS NULL AND date - days_before = :today`),

Analyzed send_reminder.php:L1-154
Analyzed add_reminder_fields.sql:L1-5
Ran add days_before column to diary table
Edited add_reminder_fields.sql
Edited send_reminder.php
Edited send_reminder.php
Edited send_reminder.php
Ran lint updated send_reminder.php
Edited test_filter.php
Ran dry-run updated send_reminder.php · Exited with code 1
Ran verify days_before filter in transaction · Exited with code 1
Ran dry-run updated send_reminder.php
Ran verify days_before filter in transaction
Ran check pending rows and DATE_SUB output
Edited test_filter.php
Ran verify days_before filter in transaction

Updated `ranjith_personal.diary` and [send_reminder.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/send_reminder.php) to support advance reminders with `days_before`.

### Changes Made

1. **Database Schema (`ranjith_personal.diary`)**
   - Added `days_before` (`INT NOT NULL DEFAULT 1`) after `event` on the live `ranjith_personal.diary` table and updated [add_reminder_fields.sql](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/sql/add_reminder_fields.sql).

2. **Reminder Query & Email Body ([send_reminder.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/send_reminder.php))**
   - Updated the `SELECT` query filter to:
     ```sql
     WHERE status = 'pending'
       AND reminder_sent_date IS NULL
       AND DATE_SUB(`date`, INTERVAL days_before DAY) = :today
     ```
     Using `DATE_SUB(\`date\`, INTERVAL days_before DAY)` ensures calendar date subtraction works properly across month and year boundaries (unlike raw `date - days_before`, which performs numeric subtraction on `YYYYMMDD`).
   - Added `Days Before` to the email message body.

### Verification

- `php -l send_reminder.php`: No syntax errors detected.
- `DESCRIBE ranjith_personal.diary`: Confirmed `days_before` (`int(11)`, `NOT NULL`, default `1`) exists alongside `reminder_sent_date` and `reminder_sent_time`.
- `php send_reminder.php --dry-run`: Ran cleanly and reported `0` eligible entries for `2026-12-05`.
- Rolled-back PDO transaction test: Verified that with `reminder_sent_date = NULL`, setting `id=2` (`date=2026-12-24`) to `days_before=19` and `id=3` to `date=2027-01-01, days_before=27` matched both `[2,3]` for `2026-12-05`, and marking `id=2` with `reminder_sent_date` excluded it (`[3]`).

> [!NOTE]
> All 7 existing `pending` rows currently have `reminder_sent_date = 2026-12-05` from an earlier run. If you want future entries such as `id=2` (`2026-12-24`) or `id=3` (`2026-12-29`) to be reminded again under the new `reminder_sent_date IS NULL` condition, reset their `reminder_sent_date` (and `reminder_sent_time`) to `NULL`.

## #2.3 Antigravity Solution Modify Prompt: Schedule it with Windows Task Scheduler 
Ran check existing scheduled tasks and user
Ran check XAMPP PHP and control executables
Ran check existing scheduled tasks and user
Analyzed send_reminder.php:L45-157
Edited send_reminder.php
Edited send_reminder.php
Edited send_reminder.php
Ran lint updated send_reminder.php
Ran register DailyDiaryReminder scheduled task
Ran test send_reminder.php when MySQL unavailable
Ran verify scheduled task run and dry-run

Scheduled `DailyDiaryReminder` in **Windows Task Scheduler** so your reminders run automatically whenever XAMPP MySQL is running, without popping up any console window.

### How It Works

1. **XAMPP-Safe Background Check ([send_reminder.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder/send_reminder.php))**
   - Checks `127.0.0.1:3306` before connecting with PDO: if XAMPP MySQL is not running yet, it exits cleanly with exit code `0` (`MySQL is not running (127.0.0.1:3306); skipping.`).
   - Once you start XAMPP (MySQL), the next scheduled check queries `ranjith_personal.diary`, sends any due reminders, and updates `reminder_sent_date` / `reminder_sent_time` so repeated checks never send duplicates.
   - Appends `[SENT]`, `[FAILED]`, or error entries to `logs/send_reminder.log` inside [06_send_reminder](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/06_send_reminder) (keeping the log empty when XAMPP is off or no reminders are due).

2. **Windows Scheduled Task (`DailyDiaryReminder`)**
   - **Program**: `C:\xampp\php\php-win.exe` (silent background execution, no cmd popup)
   - **Script**: `C:\xampp\htdocs\git-2026-php\G-Ai-Antigravity\06_send_reminder\send_reminder.php`
   - **Triggers**: At logon for `ranji`, plus repeating every **15 minutes** (on AC or battery).

### Verification

- `php -l send_reminder.php`: No syntax errors detected.
- Tested when MySQL is unreachable: exited with code `0` and printed `MySQL is not running (127.0.0.1:3306); skipping.`.
- `Start-ScheduledTask -TaskName 'DailyDiaryReminder'`: Ran successfully (`LastTaskResult: 0`, `NextRunTime: 05-12-2026 11:00:00`).
- `php send_reminder.php --dry-run`: Ran cleanly against `ranjith_personal.diary` (`0` eligible entries for `2026-12-05`).

### Useful Commands

- **Check task status**: `Get-ScheduledTaskInfo -TaskName 'DailyDiaryReminder'` (or open **Task Scheduler** and look for `DailyDiaryReminder`)
- **Run immediately on demand**: `Start-ScheduledTask -TaskName 'DailyDiaryReminder'`
- **Remove task if needed**: `Unregister-ScheduledTask -TaskName 'DailyDiaryReminder' -Confirm:$false`