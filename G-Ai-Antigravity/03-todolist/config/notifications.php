<?php
/**
 * TaskFlow Notification Configuration & Multi-Channel Dispatchers
 *
 * Loads SMTP (PHPMailer), Twilio SMS, and Twilio/Meta WhatsApp settings from .env.
 * Every channel dispatcher is fail-safe: misconfigurations or network errors are
 * caught, logged, and returned as structured ['success' => bool, 'message' => string]
 * arrays without ever crashing the web app or CLI cron script.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

load_env();

// Optionally load manual PHPMailer installation if Composer wasn't used
$manualPhpMailer = __DIR__ . '/../includes/phpmailer/src/PHPMailer.php';
if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer') && is_file($manualPhpMailer)) {
    require_once __DIR__ . '/../includes/phpmailer/src/Exception.php';
    require_once __DIR__ . '/../includes/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/../includes/phpmailer/src/SMTP.php';
}

/**
 * Return normalized notification configuration loaded from .env.
 */
function get_notification_config(): array
{
    return [
        'smtp' => [
            'host'       => (string) env('SMTP_HOST', ''),
            'port'       => (int) env('SMTP_PORT', '587'),
            'user'       => (string) env('SMTP_USER', ''),
            'pass'       => (string) env('SMTP_PASS', ''),
            'encryption' => strtolower((string) env('SMTP_ENCRYPTION', 'tls')),
            'from_email' => (string) env('SMTP_FROM_EMAIL', 'no-reply@taskflow.local'),
            'from_name'  => (string) env('SMTP_FROM_NAME', 'TaskFlow Reminders'),
        ],
        'twilio' => [
            'sid'           => (string) env('TWILIO_SID', ''),
            'token'         => (string) env('TWILIO_TOKEN', ''),
            'from'          => (string) env('TWILIO_FROM', ''),
            'whatsapp_from' => (string) env('TWILIO_WHATSAPP_FROM', ''),
        ],
        'whatsapp' => [
            'provider'    => strtolower((string) env('WHATSAPP_PROVIDER', 'twilio')),
            'meta_token'  => (string) env('META_WA_TOKEN', ''),
            'meta_phone'  => (string) env('META_WA_PHONE_ID', ''),
            'meta_ver'    => (string) env('META_WA_API_VERSION', 'v19.0'),
        ],
    ];
}

/**
 * Check whether an environment value is missing or still an unedited placeholder.
 */
function is_placeholder_credential(string $value): bool
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return true;
    }
    $placeholders = [
        'your-email@gmail.com',
        'your-app-password',
        'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
        'your_twilio_auth_token',
    ];
    return in_array($trimmed, $placeholders, true);
}

/**
 * Send an HTML email using PHPMailer (SMTP). Fails safely if unconfigured.
 *
 * @return array{success: bool, message: string}
 */
function send_email_notification(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $altBody = ''
): array {
    $cfg  = get_notification_config()['smtp'];
    $toEmail = trim($toEmail);

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid recipient email address.'];
    }

    if (
        $cfg['host'] === '' ||
        is_placeholder_credential($cfg['user']) ||
        is_placeholder_credential($cfg['pass'])
    ) {
        return [
            'success' => false,
            'message' => 'SMTP is not configured. Set real SMTP_HOST, SMTP_USER, and SMTP_PASS values in .env.',
        ];
    }

    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return [
            'success' => false,
            'message' => 'PHPMailer is not installed. Run "composer require phpmailer/phpmailer" or place PHPMailer src/ under includes/phpmailer/.',
        ];
    }

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['user'];
        $mail->Password   = $cfg['pass'];
        $mail->Port       = $cfg['port'] > 0 ? $cfg['port'] : 587;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        if ($cfg['encryption'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($cfg['encryption'] === 'tls' || $cfg['encryption'] === 'starttls') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $fromEmail = filter_var($cfg['from_email'], FILTER_VALIDATE_EMAIL)
            ? $cfg['from_email']
            : $cfg['user'];

        $mail->setFrom($fromEmail, $cfg['from_name'] !== '' ? $cfg['from_name'] : 'TaskFlow');
        $mail->addAddress($toEmail, $toName !== '' ? $toName : $toEmail);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $altBody !== '' ? $altBody : strip_tags($htmlBody);

        $mail->send();
        return ['success' => true, 'message' => 'Email sent successfully via PHPMailer SMTP.'];
    } catch (Throwable $e) {
        error_log('[TaskFlow Email Error] ' . $e->getMessage());
        return ['success' => false, 'message' => 'SMTP error: ' . $e->getMessage()];
    }
}

/**
 * Send an SMS message using the Twilio REST API via cURL.
 *
 * @return array{success: bool, message: string}
 */
function send_sms_notification(string $toPhone, string $message): array
{
    $cfg     = get_notification_config()['twilio'];
    $toPhone = trim($toPhone);

    if ($toPhone === '' || !validate_phone($toPhone)) {
        return ['success' => false, 'message' => 'Invalid or missing recipient phone number (expected E.164 format, e.g. +14155552671).'];
    }

    if (
        is_placeholder_credential($cfg['sid']) ||
        is_placeholder_credential($cfg['token']) ||
        $cfg['from'] === ''
    ) {
        return [
            'success' => false,
            'message' => 'Twilio SMS is not configured. Set real TWILIO_SID, TWILIO_TOKEN, and TWILIO_FROM in .env.',
        ];
    }

    if (!function_exists('curl_init')) {
        return ['success' => false, 'message' => 'PHP cURL extension is required for Twilio SMS.'];
    }

    try {
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($cfg['sid']) . '/Messages.json';
        $postFields = http_build_query([
            'From' => $cfg['from'],
            'To'   => $toPhone,
            'Body' => $message,
        ]);

        $ch = curl_init($url);
        if ($ch === false) {
            return ['success' => false, 'message' => 'Failed to initialize cURL for Twilio SMS.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_USERPWD        => $cfg['sid'] . ':' . $cfg['token'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 15,
        ]);

        $body      = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $curlError !== '') {
            return ['success' => false, 'message' => 'Twilio SMS cURL error: ' . $curlError];
        }

        $decoded = json_decode((string) $body, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            $sid = is_array($decoded) ? (string) ($decoded['sid'] ?? 'OK') : 'OK';
            return ['success' => true, 'message' => 'SMS sent (SID: ' . $sid . ').'];
        }

        $errMsg = is_array($decoded) && isset($decoded['message'])
            ? (string) $decoded['message']
            : 'HTTP ' . $httpCode;
        return ['success' => false, 'message' => 'Twilio SMS failed: ' . $errMsg];
    } catch (Throwable $e) {
        error_log('[TaskFlow SMS Error] ' . $e->getMessage());
        return ['success' => false, 'message' => 'SMS exception: ' . $e->getMessage()];
    }
}

/**
 * Send a WhatsApp message using Twilio WhatsApp API or Meta Cloud API via cURL.
 *
 * @return array{success: bool, message: string}
 */
function send_whatsapp_notification(string $toWhatsapp, string $message): array
{
    $allCfg     = get_notification_config();
    $waCfg      = $allCfg['whatsapp'];
    $twilioCfg  = $allCfg['twilio'];
    $toWhatsapp = trim($toWhatsapp);

    $cleanNumber = preg_replace('/^whatsapp:/i', '', $toWhatsapp) ?? '';
    if ($cleanNumber === '' || !validate_phone($cleanNumber)) {
        return ['success' => false, 'message' => 'Invalid or missing WhatsApp number (expected E.164 format, e.g. +14155552671).'];
    }

    if (!function_exists('curl_init')) {
        return ['success' => false, 'message' => 'PHP cURL extension is required for WhatsApp delivery.'];
    }

    // Option A: Meta WhatsApp Cloud API
    if ($waCfg['provider'] === 'meta') {
        if ($waCfg['meta_token'] === '' || $waCfg['meta_phone'] === '') {
            return [
                'success' => false,
                'message' => 'Meta WhatsApp Cloud API is not configured. Set META_WA_TOKEN and META_WA_PHONE_ID in .env.',
            ];
        }

        try {
            $ver = $waCfg['meta_ver'] !== '' ? $waCfg['meta_ver'] : 'v19.0';
            $url = "https://graph.facebook.com/{$ver}/" . rawurlencode($waCfg['meta_phone']) . '/messages';
            $payload = json_encode([
                'messaging_product' => 'whatsapp',
                'to'                => ltrim($cleanNumber, '+'),
                'type'              => 'text',
                'text'              => ['body' => $message],
            ], JSON_THROW_ON_ERROR);

            $ch = curl_init($url);
            if ($ch === false) {
                return ['success' => false, 'message' => 'Failed to initialize cURL for Meta WhatsApp.'];
            }

            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $waCfg['meta_token'],
                    'Content-Type: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 15,
            ]);

            $body      = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($body === false || $curlError !== '') {
                return ['success' => false, 'message' => 'Meta WhatsApp cURL error: ' . $curlError];
            }

            $decoded = json_decode((string) $body, true);
            if ($httpCode >= 200 && $httpCode < 300) {
                $msgId = $decoded['messages'][0]['id'] ?? 'OK';
                return ['success' => true, 'message' => 'WhatsApp sent via Meta Cloud API (ID: ' . $msgId . ').'];
            }

            $errMsg = $decoded['error']['message'] ?? ('HTTP ' . $httpCode);
            return ['success' => false, 'message' => 'Meta WhatsApp failed: ' . $errMsg];
        } catch (Throwable $e) {
            error_log('[TaskFlow Meta WhatsApp Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Meta WhatsApp exception: ' . $e->getMessage()];
        }
    }

    // Option B (default): Twilio WhatsApp API
    if (
        is_placeholder_credential($twilioCfg['sid']) ||
        is_placeholder_credential($twilioCfg['token']) ||
        $twilioCfg['whatsapp_from'] === ''
    ) {
        return [
            'success' => false,
            'message' => 'Twilio WhatsApp is not configured. Set real TWILIO_SID, TWILIO_TOKEN, and TWILIO_WHATSAPP_FROM in .env.',
        ];
    }

    try {
        $from = str_starts_with(strtolower($twilioCfg['whatsapp_from']), 'whatsapp:')
            ? $twilioCfg['whatsapp_from']
            : 'whatsapp:' . $twilioCfg['whatsapp_from'];

        $to = 'whatsapp:' . $cleanNumber;

        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($twilioCfg['sid']) . '/Messages.json';
        $postFields = http_build_query([
            'From' => $from,
            'To'   => $to,
            'Body' => $message,
        ]);

        $ch = curl_init($url);
        if ($ch === false) {
            return ['success' => false, 'message' => 'Failed to initialize cURL for Twilio WhatsApp.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_USERPWD        => $twilioCfg['sid'] . ':' . $twilioCfg['token'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 15,
        ]);

        $body      = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $curlError !== '') {
            return ['success' => false, 'message' => 'Twilio WhatsApp cURL error: ' . $curlError];
        }

        $decoded = json_decode((string) $body, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            $sid = is_array($decoded) ? (string) ($decoded['sid'] ?? 'OK') : 'OK';
            return ['success' => true, 'message' => 'WhatsApp sent (SID: ' . $sid . ').'];
        }

        $errMsg = is_array($decoded) && isset($decoded['message'])
            ? (string) $decoded['message']
            : 'HTTP ' . $httpCode;
        return ['success' => false, 'message' => 'Twilio WhatsApp failed: ' . $errMsg];
    } catch (Throwable $e) {
        error_log('[TaskFlow Twilio WhatsApp Error] ' . $e->getMessage());
        return ['success' => false, 'message' => 'WhatsApp exception: ' . $e->getMessage()];
    }
}

/**
 * Build HTML and plain-text email content for an upcoming task reminder.
 *
 * @return array{subject: string, html: string, text: string}
 */
function build_task_reminder_email(array $task, array $user, string $taskUrl): array
{
    $userName = e((string) ($user['name'] ?? 'there'));
    $title    = e((string) ($task['title'] ?? 'Task'));
    $dueText  = e(format_datetime((string) ($task['due_date'] ?? '')));
    $priority = e(ucfirst((string) ($task['priority'] ?? 'medium')));
    $desc     = trim((string) ($task['description'] ?? ''));
    $descHtml = $desc !== '' ? '<p style="margin:0 0 16px;color:#475569;">' . nl2br(e($desc)) . '</p>' : '';
    $safeUrl  = e($taskUrl);

    $subject = 'TaskFlow Reminder: "' . (string) ($task['title'] ?? 'Task') . '" is due soon';

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>TaskFlow Reminder</title></head>
<body style="margin:0;padding:24px;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0f172a;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
    <div style="background:#0d6efd;padding:20px 24px;color:#ffffff;">
      <h1 style="margin:0;font-size:20px;">TaskFlow Reminder</h1>
    </div>
    <div style="padding:24px;">
      <p style="margin:0 0 12px;">Hi {$userName},</p>
      <p style="margin:0 0 16px;">This is a friendly reminder that your task is due within the next 24 hours:</p>
      <div style="background:#f8fafc;border-left:4px solid #0d6efd;padding:14px 16px;border-radius:6px;margin-bottom:16px;">
        <div style="font-size:16px;font-weight:700;margin-bottom:6px;">{$title}</div>
        <div style="font-size:14px;color:#334155;"><strong>Due:</strong> {$dueText}</div>
        <div style="font-size:14px;color:#334155;"><strong>Priority:</strong> {$priority}</div>
      </div>
      {$descHtml}
      <p style="margin:20px 0 0;">
        <a href="{$safeUrl}" style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;font-weight:600;">View Task Details</a>
      </p>
    </div>
    <div style="background:#f8fafc;padding:14px 24px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
      You received this email because email reminders are enabled in your TaskFlow profile.
    </div>
  </div>
</body>
</html>
HTML;

    $text = "Hi " . ($user['name'] ?? 'there') . ",\n\n"
        . "Reminder: Your task \"" . ($task['title'] ?? 'Task') . "\" is due on "
        . format_datetime((string) ($task['due_date'] ?? ''))
        . " (Priority: " . ucfirst((string) ($task['priority'] ?? 'medium')) . ").\n\n"
        . "View task: {$taskUrl}\n";

    return [
        'subject' => $subject,
        'html'    => $html,
        'text'    => $text,
    ];
}

/**
 * Persist a notification delivery attempt into notifications_log safely.
 */
function log_notification(
    PDO $pdo,
    ?int $taskId,
    int $userId,
    string $channel,
    bool $success,
    string $response
): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO notifications_log (task_id, user_id, channel, status, response, sent_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $taskId,
            $userId,
            $channel,
            $success ? 'sent' : 'failed',
            mb_substr($response, 0, 2000, 'UTF-8'),
        ]);
    } catch (Throwable $e) {
        error_log('[TaskFlow Notification Log Error] ' . $e->getMessage());
    }
}
