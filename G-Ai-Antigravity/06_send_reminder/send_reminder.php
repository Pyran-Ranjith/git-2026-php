<?php
declare(strict_types=1);

/**
 * Daily Diary Reminder Sender
 *
 * Fetches pending entries from `ranjith_personal.diary` that have not yet been
 * reminded (`reminder_sent_date IS NULL AND DATE_SUB(date, INTERVAL days_before DAY) = :today`),
 * sends a reminder email via `sendGmail()`, and updates `reminder_sent_date`
 * and `reminder_sent_time` to prevent duplicate reminders.
 *
 * Usage:
 *   CLI:     php send_reminder.php [--dry-run]
 *   Browser: http://localhost/git-2026-php/G-Ai-Antigravity/06_send_reminder/send_reminder.php
 */

date_default_timezone_set('Asia/Colombo');

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$mailerPath = __DIR__ . '/../05-PhpMailFunctionTest/send_gmail.php';
if (!is_file($mailerPath)) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Mailer not found: {$mailerPath}\n");
    } else {
        http_response_code(500);
        echo "Mailer not found: {$mailerPath}\n";
    }
    exit(1);
}
require_once $mailerPath;

// Database configuration
$dbHost = '127.0.0.1';
$dbPort = 3306;
$dbName = 'ranjith_personal';
$dbUser = 'root';
$dbPass = '';

// Gmail configuration (matching 05-PhpMailFunctionTest/send_gmail_test.php)
$gmailUser = 'ranjithimas@gmail.com';
$gmailAppPassword = 'uren xmcd nfpq cxbp';
$recipientEmail = 'ranjithimas@gmail.com';

$isDryRun = PHP_SAPI === 'cli'
    ? in_array('--dry-run', $argv ?? [], true)
    : filter_var($_GET['dry_run'] ?? false, FILTER_VALIDATE_BOOLEAN);

$today = date('Y-m-d');
$logFile = __DIR__ . '/logs/send_reminder.log';

$appendLog = static function (string $line) use ($logFile): void {
    $dir = dirname($logFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] ' . $line . "\n", FILE_APPEND);
};

// Skip quietly if XAMPP MySQL is not started yet
$mysqlSocket = @fsockopen($dbHost, $dbPort, $errno, $errstr, 1);
if ($mysqlSocket === false) {
    echo '[' . date('Y-m-d H:i:s') . "] MySQL is not running ({$dbHost}:{$dbPort}); skipping.\n";
    exit(0);
}
fclose($mysqlSocket);

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Select pending diary entries not yet reminded whose advance reminder date matches today
    $selectSql = "
        SELECT id, date, status, category, event, days_before, reminder_sent_date, reminder_sent_time
        FROM diary
        WHERE status = 'pending'
          AND reminder_sent_date IS NULL
          AND DATE_SUB(`date`, INTERVAL days_before DAY) = :today
        ORDER BY date ASC, id ASC
    ";
    $stmt = $pdo->prepare($selectSql);
    $stmt->execute([':today' => $today]);
    $entries = $stmt->fetchAll();

    echo '[' . date('Y-m-d H:i:s') . '] Daily Diary Reminder' . ($isDryRun ? ' (DRY RUN)' : '') . "\n";
    echo "Pending entries eligible for reminder today ({$today}): " . count($entries) . "\n\n";

    if ($entries === []) {
        echo "No reminders to send.\n";
        exit(0);
    }

    $updateStmt = $pdo->prepare("
        UPDATE diary
        SET reminder_sent_date = :sent_date,
            reminder_sent_time = :sent_time
        WHERE id = :id
    ");

    $sentCount = 0;
    $failedCount = 0;

    foreach ($entries as $entry) {
        $id = (int) $entry['id'];
        $entryDate = (string) $entry['date'];
        $category = (string) $entry['category'];
        $status = (string) $entry['status'];
        $event = (string) $entry['event'];
        $daysBefore = (int) $entry['days_before'];

        $subject = "Diary Reminder [{$entryDate}] ({$category})";
        $message = implode("\n", [
            'Daily Diary Reminder',
            '====================',
            "Entry ID    : #{$id}",
            "Date        : {$entryDate}",
            "Days Before : {$daysBefore}",
            "Category    : {$category}",
            "Status      : {$status}",
            '',
            'Event:',
            $event,
            '',
            '--',
            'Sent by send_reminder.php',
        ]);

        if ($isDryRun) {
            echo "[DRY-RUN] Would send reminder for ID #{$id} ({$entryDate} | {$category}): {$event}\n";
            continue;
        }

        $result = sendGmail(
            $gmailUser,
            $gmailAppPassword,
            $recipientEmail,
            $subject,
            $message,
            fromName: 'Diary Reminder'
        );

        if ($result['success']) {
            $sentDate = date('Y-m-d');
            $sentTime = date('H:i:s');
            $updateStmt->execute([
                ':sent_date' => $sentDate,
                ':sent_time' => $sentTime,
                ':id' => $id,
            ]);
            $sentCount++;
            $line = "[SENT]   ID #{$id} ({$entryDate} | {$category}) at {$sentDate} {$sentTime}";
            echo $line . "\n";
            $appendLog($line);
        } else {
            $failedCount++;
            $line = "[FAILED] ID #{$id} ({$entryDate} | {$category}): {$result['error']}";
            echo $line . "\n";
            $appendLog($line);
        }
    }

    if (!$isDryRun) {
        echo "\nSummary: {$sentCount} sent, {$failedCount} failed.\n";
    }
} catch (Throwable $e) {
    $appendLog('Error: ' . $e->getMessage());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    } else {
        http_response_code(500);
        echo 'Error: ' . $e->getMessage() . "\n";
    }
    exit(1);
}
