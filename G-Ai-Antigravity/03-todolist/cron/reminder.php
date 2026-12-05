<?php
/**
 * TaskFlow Automated Reminder Dispatcher (CLI Only)
 *
 * Queries pending tasks due within the next 24 hours and dispatches
 * Email (PHPMailer), SMS (Twilio), and WhatsApp (Twilio / Meta Cloud API)
 * reminders according to each user's opt-in preferences.
 *
 * Example Cron (every 15 minutes):
 *   *\/15 * * * * php /path/to/taskflow/cron/reminder.php >> /var/log/taskflow-cron.log 2>&1
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: This script may only be executed from the CLI.\n");
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/notifications.php';

load_env();

$startedAt = date('Y-m-d H:i:s');
echo "[{$startedAt}] TaskFlow reminder worker started.\n";

try {
    $pdo = get_pdo();

    // Fetch pending tasks due between NOW() and NOW() + 24 hours that still have
    // at least one unsent reminder channel.
    $sql = "SELECT
                t.id AS task_id,
                t.user_id,
                t.title,
                t.description,
                t.due_date,
                t.priority,
                t.reminder_sent_email,
                t.reminder_sent_sms,
                t.reminder_sent_whatsapp,
                u.name AS user_name,
                u.email AS user_email,
                u.phone AS user_phone,
                u.whatsapp AS user_whatsapp,
                u.email_optin,
                u.sms_optin,
                u.whatsapp_optin
            FROM tasks t
            INNER JOIN users u ON u.id = t.user_id
            WHERE t.status = 'pending'
              AND t.due_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
              AND (
                  t.reminder_sent_email = 0
                  OR t.reminder_sent_sms = 0
                  OR t.reminder_sent_whatsapp = 0
              )
            ORDER BY t.due_date ASC";

    $stmt  = $pdo->query($sql);
    $tasks = $stmt ? $stmt->fetchAll() : [];

    echo 'Found ' . count($tasks) . " candidate task(s) within the next 24 hours.\n";

    $sentCount   = 0;
    $failedCount = 0;

    foreach ($tasks as $row) {
        $taskId  = (int) $row['task_id'];
        $userId  = (int) $row['user_id'];
        $taskUrl = app_url('task-view.php?id=' . $taskId);
        $dueText = format_datetime((string) $row['due_date']);

        $shortMsg = sprintf(
            'TaskFlow Reminder: "%s" is due on %s (Priority: %s). View: %s',
            (string) $row['title'],
            $dueText,
            ucfirst((string) $row['priority']),
            $taskUrl
        );

        // 1. Email Reminder
        if ((int) $row['reminder_sent_email'] === 0 && (int) $row['email_optin'] === 1) {
            try {
                $emailPayload = build_task_reminder_email($row, ['name' => $row['user_name']], $taskUrl);
                $res = send_email_notification(
                    (string) $row['user_email'],
                    (string) $row['user_name'],
                    $emailPayload['subject'],
                    $emailPayload['html'],
                    $emailPayload['text']
                );
                log_notification($pdo, $taskId, $userId, 'email', $res['success'], $res['message']);

                if ($res['success']) {
                    $upd = $pdo->prepare('UPDATE tasks SET reminder_sent_email = 1 WHERE id = ?');
                    $upd->execute([$taskId]);
                    $sentCount++;
                    echo "  [OK]   Task #{$taskId} -> Email sent to {$row['user_email']}\n";
                } else {
                    $failedCount++;
                    echo "  [FAIL] Task #{$taskId} -> Email failed: {$res['message']}\n";
                }
            } catch (Throwable $e) {
                $failedCount++;
                log_notification($pdo, $taskId, $userId, 'email', false, $e->getMessage());
                echo "  [ERR]  Task #{$taskId} -> Email exception: {$e->getMessage()}\n";
            }
        }

        // 2. SMS Reminder
        if ((int) $row['reminder_sent_sms'] === 0 && (int) $row['sms_optin'] === 1) {
            try {
                $res = send_sms_notification((string) ($row['user_phone'] ?? ''), $shortMsg);
                log_notification($pdo, $taskId, $userId, 'sms', $res['success'], $res['message']);

                if ($res['success']) {
                    $upd = $pdo->prepare('UPDATE tasks SET reminder_sent_sms = 1 WHERE id = ?');
                    $upd->execute([$taskId]);
                    $sentCount++;
                    echo "  [OK]   Task #{$taskId} -> SMS sent to {$row['user_phone']}\n";
                } else {
                    $failedCount++;
                    echo "  [FAIL] Task #{$taskId} -> SMS failed: {$res['message']}\n";
                }
            } catch (Throwable $e) {
                $failedCount++;
                log_notification($pdo, $taskId, $userId, 'sms', false, $e->getMessage());
                echo "  [ERR]  Task #{$taskId} -> SMS exception: {$e->getMessage()}\n";
            }
        }

        // 3. WhatsApp Reminder
        if ((int) $row['reminder_sent_whatsapp'] === 0 && (int) $row['whatsapp_optin'] === 1) {
            try {
                $res = send_whatsapp_notification((string) ($row['user_whatsapp'] ?? ''), $shortMsg);
                log_notification($pdo, $taskId, $userId, 'whatsapp', $res['success'], $res['message']);

                if ($res['success']) {
                    $upd = $pdo->prepare('UPDATE tasks SET reminder_sent_whatsapp = 1 WHERE id = ?');
                    $upd->execute([$taskId]);
                    $sentCount++;
                    echo "  [OK]   Task #{$taskId} -> WhatsApp sent to {$row['user_whatsapp']}\n";
                } else {
                    $failedCount++;
                    echo "  [FAIL] Task #{$taskId} -> WhatsApp failed: {$res['message']}\n";
                }
            } catch (Throwable $e) {
                $failedCount++;
                log_notification($pdo, $taskId, $userId, 'whatsapp', false, $e->getMessage());
                echo "  [ERR]  Task #{$taskId} -> WhatsApp exception: {$e->getMessage()}\n";
            }
        }
    }

    echo '[' . date('Y-m-d H:i:s') . "] Done. Sent: {$sentCount}, Failed: {$failedCount}.\n";
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] Fatal reminder worker error: ' . $e->getMessage() . "\n");
    exit(1);
}
