# Php Mail funtion test
All course files for the tutorial series on 

## #0 Important Note from DS
- Google application password Php Mailer / uren xmcd nfpq cxbp

- You're very welcome! 🎉 Glad it's working — getting `mail()` or PHPMailer to actually deliver on XAMPP is one of those milestones that feels great once it clicks.

Quick recap of what you've now got working end-to-end:

- ✅ Composer installed + zip extension enabled
- ✅ PHPMailer installed via Composer
- ✅ Gmail 2-Step Verification + App Password generated
- ✅ SMTP connection from PHP → Gmail successful

### A few things to keep in mind as you move into your TaskFlow project

1. **Never commit the App Password** — put it in your `.env` file (which is already in `.gitignore`), and use `PHPMailer`'s `SMTPDebug = 0` in production (set to `2` only while debugging).
2. **Gmail sending limits** — a free Gmail account can send roughly **500 emails/day** (Workspace is ~2000). Fine for testing, but if your To-Do reminder cron fires for many users, you'll want a transactional provider (Mailgun, SendGrid, Brevo, Amazon SES) later.
3. **Rate-limit your reminder cron** — since `cron/reminder.php` may send many emails in one run, add a small `sleep(1)` between sends and wrap each send in `try/catch` so one bad address doesn't kill the whole batch.
4. **Same pattern for SMS/WhatsApp** — the credentials go in `.env`, the send logic lives in `config/notifications.php`, and failures get logged to `notifications_log` with `status = 'failed'`.

If you hit any snags when wiring PHPMailer into the actual `reminder.php` cron (HTML template, attachment, BCC, etc.), or when you move on to the Twilio SMS/WhatsApp part, just drop the code here and I'll help you debug.

Happy building! 🚀

## #1
[Video link]()


- To run php code, you need to run it on a local server like XAMPP or WAMP. You can access the PHP file using the following link in your browser:
[Php link](http://localhost/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/test_mail.php/)

-----------------------------------------
## #2 My Peompt
- create simple test pgm for PHPMailer function

## #2.1 Antigravity Solution
Ran check Composer and PHP OpenSSL extension

Checking whether Composer and the PHP `openssl` extension are available; waiting for the check to complete.

Ran check for existing PHPMailer or Composer installations
Ran inspect local PHPMailer files and version

Error: API error (attempt 1): transport error (Unavailable, HTTP 503): No capacity available for model gemini-4-hydrogen-high on the server: UNAVAILABLE (code 503): No capacity available for model gemini-4-hydrogen-high on the server (Error ID: b65db19f-ab2f-4bd8-93f8-13ad4664d918-26-2010)

Ran list PHPMailer directory contents
Ran copy PHPMailer library into workspace
Edited test_mail.php
Edited test_mail.php
Ran lint and verify PHPMailer test script · Exited with code 1
Ran verify PHPMailer class loading and version

Rewrote [test_mail.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/test_mail.php) to send email through Gmail SMTP using **PHPMailer** (`6.9.3`), and added the self-contained PHPMailer library under [PHPMailer/](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/PHPMailer/src/PHPMailer.php).

### What changed
- **`sendGmailTest()`** ([test_mail.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/test_mail.php#L30-L92)):
  - Connects to `smtp.gmail.com` with `SMTPAuth = true`.
  - Supports port `587` (`PHPMailer::ENCRYPTION_STARTTLS`, default) and port `465` (`PHPMailer::ENCRYPTION_SMTPS`).
  - Strips spaces from the 16-character Gmail App Password, sets `From` to the authenticated Gmail address, and optionally captures `SMTP::DEBUG_SERVER` output.
- **Browser form mode**: Adds fields for Gmail Address, Gmail App Password, To, Port/Encryption (`587` or `465`), Subject, Message, and a checkbox to display the SMTP debug log.
- **CLI mode**:
  ```powershell
  php test_mail.php yourname@gmail.com "xxxx xxxx xxxx xxxx" recipient@example.com
  ```

### Gmail requirement
- Regular Gmail account passwords are rejected by Google SMTP. You need **2-Step Verification** enabled on your Google Account and a generated **16-character Gmail App Password**.

### Verification
- `php -l test_mail.php`: `No syntax errors detected in test_mail.php`.
- Verified `PHPMailer\PHPMailer\PHPMailer::VERSION` loads as `6.9.3` (with `openssl` enabled in PHP `8.2.12`).
- Verified CLI usage output (`php test_mail.php`) and email validation (`FAILED: Invalid Gmail username address.`). Actual Gmail SMTP delivery was not run because it requires your Gmail address and App Password.

-----------------------------------------
## #3 My Peompt
- your test_mail.php work perfect, thank yoy soo much
- now i  want a pgm called send_gmail.php without form but  sending the paramters to achive same task in order to call it from enywhre in th project

## #3.1 Antigravity Solution
Error: API error (attempt 1): transport error (Unavailable, HTTP 503): No capacity available for model gemini-4-hydrogen-high on the server: UNAVAILABLE (code 503): No capacity available for model gemini-4-hydrogen-high on the server (Error ID: 563664b4-1b26-47c3-b8a4-25b09537b1b8-1-2010)

Error: API error (attempt 2): transport error (Unavailable, HTTP 503): No capacity available for model gemini-4-hydrogen-high on the server: UNAVAILABLE (code 503): No capacity available for model gemini-4-hydrogen-high on the server (Error ID: 563664b4-1b26-47c3-b8a4-25b09537b1b8-2-2010)

Error: API error (attempt 3): transport error (Unavailable, HTTP 503): No capacity available for model gemini-4-hydrogen-high on the server: UNAVAILABLE (code 503): No capacity available for model gemini-4-hydrogen-high on the server (Error ID: 563664b4-1b26-47c3-b8a4-25b09537b1b8-3-2010)

Error: API error (attempt 4): transport error (Unavailable, HTTP 503): No capacity available for model gemini-4-hydrogen-high on the server: UNAVAILABLE (code 503): No capacity available for model gemini-4-hydrogen-high on the server (Error ID: 563664b4-1b26-47c3-b8a4-25b09537b1b8-4-2010)

Analyzed test_mail.php:L1-224
Ran list workspace files

Checking the workspace files first so `send_gmail.php` matches the existing PHPMailer setup.

Analyzed README-My.md:L1-74
Ran check PHP version
Created send_gmail.php
Ran lint and test send_gmail.php include behavior · Exited with code 1
Ran verify include mode and parameter validation · Exited with code 1
Ran verify direct CLI mode validation · Exited with code 1
Created verify_send_gmail.php
Ran run include and validation tests for send_gmail.php

Created [send_gmail.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/send_gmail.php) with no HTML form, ready to be called from anywhere in your project.

### What was added
- **`sendGmail()`** ([send_gmail.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/send_gmail.php#L56-L143)):
  - Uses PHPMailer with `smtp.gmail.com` (`587` STARTTLS by default, or `465` SMTPS).
  - Supports single or comma-separated recipients (`$to`), optional `$fromName`, HTML emails (`$isHtml = true`, with auto-generated plain `AltBody`), file `$attachments`, and `$enableDebug`.
  - Returns `['success' => bool, 'error' => ?string, 'debug' => string]`.
- **Direct HTTP / CLI modes** ([send_gmail.php](file:///c:/xampp/htdocs/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/send_gmail.php#L146-L203)): Only execute when `send_gmail.php` is called directly, so including it with `require_once` from another PHP page produces no output.

---

### How to call it from anywhere in your project

#### 1. Include & call in any PHP file (recommended)
```php
<?php
require_once __DIR__ . '/send_gmail.php'; // adjust relative/full path as needed

$result = sendGmail(
    'yourname@gmail.com',
    'xxxx xxxx xxxx xxxx',
    'recipient@example.com',
    'Subject line',
    'Hello from anywhere in the project!'
);

if (!$result['success']) {
    echo 'Mail error: ' . $result['error'];
}
```

With optional parameters (e.g., HTML body, sender name, attachments):
```php
$result = sendGmail(
    gmailUser: 'yourname@gmail.com',
    appPassword: 'xxxx xxxx xxxx xxxx',
    to: 'user1@example.com, user2@example.com',
    subject: 'Task Reminder',
    message: '<h2>Reminder</h2><p>Your task is due today.</p>',
    fromName: 'My App',
    isHtml: true,
    attachments: [__DIR__ . '/report.pdf']
);
```

#### 2. Call as a CLI command
```powershell
php send_gmail.php yourname@gmail.com "xxxx xxxx xxxx xxxx" recipient@example.com "Subject" "Message body"
```

#### 3. Call over HTTP (POST / JSON, returns JSON)
Send `gmail_user`, `app_password`, `to`, `subject`, `message` (and optional `port`, `debug`, `from_name`, `is_html`) to `send_gmail.php`; it returns JSON such as `{"success":true,"error":null,"debug":""}`.

---

### Verification
- `php -l send_gmail.php` → `No syntax errors detected in send_gmail.php`.
- Verified `require_once` from a separate script produces zero output, allows repeated `require_once`, exposes `sendGmail()`, and validates Gmail address, recipient, subject, port (`465`/`587`), and attachment paths.
- Verified direct CLI validation (`php send_gmail.php bad pw to@example.com Sub Msg` → `FAILED: Invalid Gmail username address.`). Actual Gmail SMTP delivery was not run here since it requires your credentials.
