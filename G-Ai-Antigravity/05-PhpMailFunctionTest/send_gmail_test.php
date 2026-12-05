<?php
require_once __DIR__ . '/send_gmail.php'; // adjust relative/full path as needed

$result = sendGmail(
    'ranjithimas@gmail.com',
    'uren xmcd nfpq cxbp',
    'ranjithimas@gmail.com',
    'send_gmail_test.php',
    'Hello from anywhere in the project!'
);

if (!$result['success']) {
    echo 'Mail error: ' . $result['error'];
}