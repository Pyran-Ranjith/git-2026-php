<?php
/**
 * Simple CLI script to send a WhatsApp message.
 *
 * Usage:
 *   php send_cli.php 919876543210 "Hello from PHP!"
 *   php send_cli.php 919876543210 hello_world template
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/whatsapp_helper.php';

$to      = $argv[1] ?? ($config['default_to'] ?? '');
$message = $argv[2] ?? 'Hello from PHP!';
$type    = $argv[3] ?? 'text'; // 'text' or 'template'

$result = sendWhatsAppMessage($config, $to, $type, $message);

if ($result['ok']) {
    $msgId = $result['response']['messages'][0]['id'] ?? 'unknown';
    echo "Message sent successfully! Message ID: {$msgId}\n";
    exit(0);
}

fwrite(STDERR, "Failed to send message (HTTP {$result['status']}): {$result['error']}\n");
if ($result['raw'] !== '') {
    fwrite(STDERR, "Response: {$result['raw']}\n");
}
exit(1);
