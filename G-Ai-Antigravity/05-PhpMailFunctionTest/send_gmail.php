<?php
declare(strict_types=1);

/**
 * Reusable Gmail SMTP sender (no HTML form) using PHPMailer.
 *
 * 1) Include from any PHP file in the project:
 *      require_once __DIR__ . '/send_gmail.php'; // adjust path as needed
 *      $res = sendGmail(
 *          'yourname@gmail.com',
 *          'xxxx xxxx xxxx xxxx',
 *          'recipient@example.com',
 *          'Subject here',
 *          'Message body here'
 *      );
 *      if (!$res['success']) {
 *          error_log($res['error']);
 *      }
 *
 * 2) Direct HTTP request (POST/GET form-encoded or JSON body -> JSON response):
 *      POST send_gmail.php with gmail_user, app_password, to, subject, message
 *      (optional: port, debug, from_name, is_html)
 *
 * 3) Direct CLI call:
 *      php send_gmail.php <gmail_user> <app_password> <to> <subject> <message> [port] [debug]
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

if (!function_exists('sendGmail')) {
    /**
     * Send an email through Gmail SMTP using PHPMailer.
     *
     * @param string   $gmailUser   Sender Gmail address and SMTP username
     * @param string   $appPassword 16-character Gmail App Password (spaces are stripped)
     * @param string   $to          Recipient email (or comma-separated emails)
     * @param string   $subject     Email subject
     * @param string   $message     Email body (plain text or HTML when $isHtml = true)
     * @param int      $port        587 (STARTTLS) or 465 (SMTPS)
     * @param bool     $enableDebug Capture SMTP server debug output in 'debug'
     * @param string   $fromName    Optional sender display name
     * @param bool     $isHtml      Send body as HTML (auto-generates plain AltBody)
     * @param string[] $attachments Optional list of local file paths to attach
     *
     * @return array{success: bool, error: ?string, debug: string}
     */
    function sendGmail(
        string $gmailUser,
        string $appPassword,
        string $to,
        string $subject,
        string $message,
        int $port = 587,
        bool $enableDebug = false,
        string $fromName = '',
        bool $isHtml = false,
        array $attachments = []
    ): array {
        $gmailUser = trim($gmailUser);
        $appPassword = str_replace(' ', '', trim($appPassword));
        $subject = trim($subject);

        if (!filter_var($gmailUser, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid Gmail username address.', 'debug' => ''];
        }
        if ($appPassword === '') {
            return ['success' => false, 'error' => 'Gmail App Password is required.', 'debug' => ''];
        }
        if ($subject === '') {
            return ['success' => false, 'error' => 'Email subject is required.', 'debug' => ''];
        }
        if (trim($message) === '') {
            return ['success' => false, 'error' => 'Email message is required.', 'debug' => ''];
        }
        if (!in_array($port, [465, 587], true)) {
            return ['success' => false, 'error' => 'Unsupported SMTP port. Use 587 (STARTTLS) or 465 (SMTPS).', 'debug' => ''];
        }

        $recipients = array_values(array_filter(array_map('trim', explode(',', $to)), static fn(string $v): bool => $v !== ''));
        if ($recipients === []) {
            return ['success' => false, 'error' => 'Invalid recipient ("To") email address.', 'debug' => ''];
        }
        foreach ($recipients as $recipient) {
            if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'error' => "Invalid recipient (\"To\") email address: {$recipient}", 'debug' => ''];
            }
        }

        foreach ($attachments as $filePath) {
            if (!is_string($filePath) || !is_file($filePath)) {
                return ['success' => false, 'error' => 'Attachment file not found: ' . (string) $filePath, 'debug' => ''];
            }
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

            $mail->setFrom($gmailUser, $fromName);
            foreach ($recipients as $recipient) {
                $mail->addAddress($recipient);
            }
            foreach ($attachments as $filePath) {
                $mail->addAttachment($filePath);
            }

            $mail->isHTML($isHtml);
            $mail->Subject = $subject;
            $mail->Body = $message;
            if ($isHtml) {
                $mail->AltBody = trim(strip_tags($message));
            }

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
}

// Execute direct CLI or HTTP endpoint behavior ONLY when invoked directly (not when required/included).
$isDirectExecution = isset($_SERVER['SCRIPT_FILENAME'])
    && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__);

if ($isDirectExecution) {
    if (PHP_SAPI === 'cli') {
        $gmailUser = $argv[1] ?? '';
        $appPassword = $argv[2] ?? '';
        $to = $argv[3] ?? '';
        $subject = $argv[4] ?? '';
        $message = $argv[5] ?? '';
        $port = isset($argv[6]) ? (int) $argv[6] : 587;
        $enableDebug = isset($argv[7]) && filter_var($argv[7], FILTER_VALIDATE_BOOLEAN);

        if ($gmailUser === '' || $appPassword === '' || $to === '' || $subject === '' || $message === '') {
            fwrite(STDERR, "Usage: php send_gmail.php <gmail_user> <app_password> <to> <subject> <message> [port] [debug]\n");
            exit(1);
        }

        $result = sendGmail($gmailUser, $appPassword, $to, $subject, $message, $port, $enableDebug);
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

    // Direct HTTP JSON/parameter endpoint (no HTML form)
    header('Content-Type: application/json; charset=utf-8');

    $rawInput = file_get_contents('php://input');
    $jsonBody = is_string($rawInput) && $rawInput !== '' ? json_decode($rawInput, true) : null;
    $params = is_array($jsonBody) ? $jsonBody : array_merge($_GET, $_POST);

    $gmailUser = (string) ($params['gmail_user'] ?? '');
    $appPassword = (string) ($params['app_password'] ?? '');
    $to = (string) ($params['to'] ?? '');
    $subject = (string) ($params['subject'] ?? '');
    $message = (string) ($params['message'] ?? '');
    $port = isset($params['port']) ? (int) $params['port'] : 587;
    $enableDebug = filter_var($params['debug'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $fromName = (string) ($params['from_name'] ?? '');
    $isHtml = filter_var($params['is_html'] ?? false, FILTER_VALIDATE_BOOLEAN);

    if ($gmailUser === '' || $appPassword === '' || $to === '' || $subject === '' || $message === '') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Missing required parameters: gmail_user, app_password, to, subject, message.',
            'debug' => '',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $result = sendGmail($gmailUser, $appPassword, $to, $subject, $message, $port, $enableDebug, $fromName, $isHtml);
    http_response_code($result['success'] ? 200 : 400);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}
