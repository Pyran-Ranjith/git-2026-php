<?php
declare(strict_types=1);

/**
 * Simple test program for sending email via Gmail SMTP using PHPMailer.
 *
 * Browser (XAMPP):
 *   Open http://localhost/git-2026-php/G-Ai-Antigravity/05-PhpMailFunctionTest/test_mail.php
 *
 * CLI:
 *   php test_mail.php <gmail_user> <app_password> <to_email> [subject] [message]
 */

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

$composerAutoload = __DIR__ . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} else {
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
}

/**
 * Send a test email through Gmail SMTP using PHPMailer.
 *
 * @return array{success: bool, error: ?string, debug: string}
 */
function sendGmailTest(
    string $gmailUser,
    string $appPassword,
    string $to,
    string $subject,
    string $message,
    int $port = 587,
    bool $enableDebug = false
): array {
    $gmailUser = trim($gmailUser);
    $appPassword = str_replace(' ', '', trim($appPassword));
    $to = trim($to);

    if (!filter_var($gmailUser, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Invalid Gmail username address.', 'debug' => ''];
    }
    if ($appPassword === '') {
        return ['success' => false, 'error' => 'Gmail App Password is required.', 'debug' => ''];
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Invalid recipient ("To") email address.', 'debug' => ''];
    }
    if (!in_array($port, [465, 587], true)) {
        return ['success' => false, 'error' => 'Unsupported SMTP port. Use 587 (STARTTLS) or 465 (SMTPS).', 'debug' => ''];
    }

    $debugLog = '';
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $gmailUser;
        $mail->Password = $appPassword;
        $mail->SMTPSecure = $port === 465
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Timeout = 15;

        if ($enableDebug) {
            $mail->SMTPDebug = SMTP::DEBUG_SERVER;
            $mail->Debugoutput = static function (string $str, int $level) use (&$debugLog): void {
                $debugLog .= "[{$level}] {$str}\n";
            };
        }

        $mail->setFrom($gmailUser, 'PHPMailer Test');
        $mail->addAddress($to);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $message;

        $mail->send();

        return ['success' => true, 'error' => null, 'debug' => $debugLog];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage(),
            'debug' => $debugLog,
        ];
    }
}

$defaultSubject = 'PHPMailer Gmail Test Message';
$defaultMessage = "Hello,\n\nThis is a test email sent via Gmail SMTP using PHPMailer.\nTimestamp: " . date('Y-m-d H:i:s');

// CLI mode
if (PHP_SAPI === 'cli') {
    $gmailUser = $argv[1] ?? '';
    $appPassword = $argv[2] ?? '';
    $to = $argv[3] ?? '';
    $subject = $argv[4] ?? $defaultSubject;
    $message = $argv[5] ?? $defaultMessage;

    if ($gmailUser === '' || $appPassword === '' || $to === '') {
        echo "Usage: php test_mail.php <gmail_user> <app_password> <to_email> [subject] [message]\n";
        echo "Note: Gmail requires a 16-character App Password (with 2-Step Verification enabled).\n";
        exit(0);
    }

    $result = sendGmailTest($gmailUser, $appPassword, $to, $subject, $message, 587, true);
    if ($result['success']) {
        echo "SUCCESS: Email sent via Gmail SMTP to {$to}.\n";
        exit(0);
    }

    fwrite(STDERR, "FAILED: {$result['error']}\n");
    if ($result['debug'] !== '') {
        fwrite(STDERR, "\n--- SMTP Debug ---\n{$result['debug']}\n");
    }
    exit(1);
}

// Browser mode
$gmailUser = $_POST['gmail_user'] ?? '';
$to = $_POST['to'] ?? '';
$subject = $_POST['subject'] ?? $defaultSubject;
$message = $_POST['message'] ?? $defaultMessage;
$port = isset($_POST['port']) ? (int) $_POST['port'] : 587;
$enableDebug = isset($_POST['debug']);
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appPassword = $_POST['app_password'] ?? '';
    $result = sendGmailTest($gmailUser, $appPassword, $to, $subject, $message, $port, $enableDebug);
}

$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHPMailer Gmail SMTP Test</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 680px; margin: 2rem auto; padding: 0 1rem; color: #222; }
        label { display: block; margin-top: 1rem; font-weight: 600; }
        input, select, textarea { width: 100%; padding: 0.5rem; margin-top: 0.25rem; box-sizing: border-box; font: inherit; }
        .inline { display: flex; align-items: center; gap: 0.5rem; margin-top: 1rem; font-weight: 400; }
        .inline input { width: auto; margin-top: 0; }
        button { margin-top: 1.25rem; padding: 0.6rem 1.25rem; cursor: pointer; font: inherit; }
        .status { margin-top: 1rem; padding: 0.75rem 1rem; border-radius: 4px; }
        .ok { background: #e6f4ea; border: 1px solid #34a853; color: #137333; }
        .err { background: #fce8e6; border: 1px solid #d93025; color: #a50e0e; }
        .note { margin-top: 1.5rem; background: #f6f8fa; padding: 0.75rem 1rem; border-radius: 4px; font-size: 0.9rem; }
        pre { background: #1e1e1e; color: #d4d4d4; padding: 0.75rem; border-radius: 4px; overflow-x: auto; font-size: 0.85rem; }
        code { background: #eee; padding: 0.1rem 0.3rem; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>PHPMailer Gmail SMTP Test</h1>

    <?php if ($result !== null): ?>
        <?php if ($result['success']): ?>
            <div class="status ok">
                <strong>Success:</strong> Email sent via <code>smtp.gmail.com</code>.
            </div>
        <?php else: ?>
            <div class="status err">
                <strong>Failed:</strong> <?= $esc((string) $result['error']) ?>
            </div>
        <?php endif; ?>

        <?php if ($result['debug'] !== ''): ?>
            <h3>SMTP Debug Log</h3>
            <pre><?= $esc($result['debug']) ?></pre>
        <?php endif; ?>
    <?php endif; ?>

    <form method="post">
        <label for="gmail_user">Gmail Address (From &amp; SMTP Username)</label>
        <input id="gmail_user" name="gmail_user" type="email" required placeholder="yourname@gmail.com" value="<?= $esc($gmailUser) ?>">

        <label for="app_password">Gmail App Password (16 characters)</label>
        <input id="app_password" name="app_password" type="password" required placeholder="xxxx xxxx xxxx xxxx" autocomplete="off">

        <label for="to">To</label>
        <input id="to" name="to" type="email" required placeholder="recipient@example.com" value="<?= $esc($to) ?>">

        <label for="port">SMTP Port / Encryption</label>
        <select id="port" name="port">
            <option value="587" <?= $port === 587 ? 'selected' : '' ?>>587 (STARTTLS - Recommended)</option>
            <option value="465" <?= $port === 465 ? 'selected' : '' ?>>465 (SMTPS / SSL)</option>
        </select>

        <label for="subject">Subject</label>
        <input id="subject" name="subject" type="text" required value="<?= $esc($subject) ?>">

        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5" required><?= $esc($message) ?></textarea>

        <label class="inline">
            <input type="checkbox" name="debug" value="1" <?= $enableDebug ? 'checked' : '' ?>>
            Show SMTP debug log
        </label>

        <button type="submit">Send via Gmail</button>
    </form>

    <div class="note">
        <strong>Gmail setup notes:</strong>
        <ul>
            <li>Enable <strong>2-Step Verification</strong> on your Google Account and generate a <strong>Gmail App Password</strong> (regular Gmail passwords are rejected by SMTP).</li>
            <li>PHPMailer version loaded: <code><?= $esc(PHPMailer::VERSION) ?></code> | OpenSSL extension: <code><?= extension_loaded('openssl') ? 'enabled' : 'disabled' ?></code>.</li>
        </ul>
    </div>
</body>
</html>
