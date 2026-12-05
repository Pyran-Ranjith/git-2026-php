<?php
$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/whatsapp_helper.php';

$to = $_POST['to'] ?? ($config['default_to'] ?? '');
$type = $_POST['type'] ?? 'template';
$message = $_POST['message'] ?? 'hello_world';
$language = $_POST['language'] ?? 'en_US';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = sendWhatsAppMessage($config, $to, $type, $message, $language);
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send WhatsApp Message (PHP)</title>
    <style>
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: #f4f6f8;
            color: #1f2937;
            margin: 0;
            padding: 2rem 1rem;
        }
        .card {
            max-width: 540px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
        }
        h1 {
            margin-top: 0;
            font-size: 1.35rem;
            color: #075e54;
        }
        label {
            display: block;
            font-weight: 600;
            margin: 0.9rem 0 0.35rem;
            font-size: 0.92rem;
        }
        input, select, textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 0.6rem 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        textarea {
            min-height: 90px;
            resize: vertical;
        }
        .hint {
            font-size: 0.8rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        button {
            margin-top: 1.2rem;
            width: 100%;
            padding: 0.75rem;
            background: #25d366;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover {
            background: #1ebe5d;
        }
        .alert {
            margin-top: 1.2rem;
            padding: 0.9rem;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        pre {
            margin: 0.5rem 0 0;
            white-space: pre-wrap;
            word-break: break-word;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
<div class="card">
    <h1>Send WhatsApp Message</h1>
    <form method="post">
        <label for="to">Recipient Phone Number</label>
        <input id="to" name="to" type="text" value="<?= e($to) ?>" placeholder="919876543210" required>
        <div class="hint">Include country code, digits only (e.g., 919876543210).</div>

        <label for="type">Message Type</label>
        <select id="type" name="type" onchange="toggleLanguage()">
            <option value="template" <?= $type === 'template' ? 'selected' : '' ?>>Template (e.g. hello_world)</option>
            <option value="text" <?= $type === 'text' ? 'selected' : '' ?>>Custom Text Message</option>
        </select>
        <div class="hint">Use <strong>Template</strong> to start a new conversation; <strong>Custom Text</strong> works within 24 hours of a user reply.</div>

        <div id="language-group">
            <label for="language">Template Language Code</label>
            <input id="language" name="language" type="text" value="<?= e($language) ?>" placeholder="en_US">
        </div>

        <label for="message" id="message-label">Message / Template Name</label>
        <textarea id="message" name="message" required><?= e($message) ?></textarea>

        <button type="submit">Send WhatsApp Message</button>
    </form>

    <?php if ($result !== null): ?>
        <div class="alert <?= $result['ok'] ? 'alert-success' : 'alert-error' ?>">
            <strong><?= $result['ok'] ? 'Success!' : 'Error:' ?></strong>
            <?= e($result['ok'] ? 'Message sent (HTTP ' . $result['status'] . ').' : ($result['error'] ?? 'Unknown error')) ?>
            <?php if ($result['raw'] !== ''): ?>
                <pre><?= e($result['raw']) ?></pre>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleLanguage() {
    const type = document.getElementById('type').value;
    const langGroup = document.getElementById('language-group');
    const msgLabel = document.getElementById('message-label');
    if (type === 'template') {
        langGroup.style.display = 'block';
        msgLabel.textContent = 'Template Name';
    } else {
        langGroup.style.display = 'none';
        msgLabel.textContent = 'Message Text';
    }
}
toggleLanguage();
</script>
</body>
</html>
