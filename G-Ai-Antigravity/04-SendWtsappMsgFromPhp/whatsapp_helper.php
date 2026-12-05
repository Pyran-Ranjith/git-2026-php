<?php
/**
 * Helper functions for sending messages via the Meta WhatsApp Cloud API.
 */

/**
 * Normalize a phone number to digits only (country code + subscriber number).
 */
function normalizePhoneNumber(string $phone): string
{
    return preg_replace('/\D+/', '', $phone) ?? '';
}

/**
 * Send a WhatsApp message using Meta's Cloud API.
 *
 * @param array{phone_number_id:string, access_token:string, api_version?:string} $config
 * @param string $to Recipient phone number with country code (e.g. "919876543210")
 * @param string $type Message type: "text" or "template"
 * @param string $message Text body (for "text") or template name (for "template", e.g. "hello_world")
 * @param string $languageCode Template language code (used only when $type === "template")
 * @return array{ok:bool, status:int, response:array|null, raw:string, error:string|null}
 */
function sendWhatsAppMessage(
    array $config,
    string $to,
    string $type = 'text',
    string $message = '',
    string $languageCode = 'en_US'
): array {
    $phoneNumberId = trim((string) ($config['phone_number_id'] ?? ''));
    $accessToken = trim((string) ($config['access_token'] ?? ''));
    $apiVersion = trim((string) ($config['api_version'] ?? 'v21.0'));
    $recipient = normalizePhoneNumber($to);

    if ($phoneNumberId === '' || $phoneNumberId === 'YOUR_PHONE_NUMBER_ID') {
        return [
            'ok' => false,
            'status' => 0,
            'response' => null,
            'raw' => '',
            'error' => 'Please set your phone_number_id in config.php.',
        ];
    }

    if ($accessToken === '' || $accessToken === 'YOUR_ACCESS_TOKEN') {
        return [
            'ok' => false,
            'status' => 0,
            'response' => null,
            'raw' => '',
            'error' => 'Please set your access_token in config.php.',
        ];
    }

    if ($recipient === '' || strlen($recipient) < 8) {
        return [
            'ok' => false,
            'status' => 0,
            'response' => null,
            'raw' => '',
            'error' => 'Please enter a valid recipient phone number with country code.',
        ];
    }

    $payload = [
        'messaging_product' => 'whatsapp',
        'recipient_type'    => 'individual',
        'to'                => $recipient,
        'type'              => $type,
    ];

    if ($type === 'template') {
        $templateName = trim($message) !== '' ? trim($message) : 'hello_world';
        $payload['template'] = [
            'name'     => $templateName,
            'language' => ['code' => $languageCode],
        ];
    } else {
        if (trim($message) === '') {
            return [
                'ok' => false,
                'status' => 0,
                'response' => null,
                'raw' => '',
                'error' => 'Message text cannot be empty.',
            ];
        }
        $payload['type'] = 'text';
        $payload['text'] = [
            'preview_url' => false,
            'body'        => $message,
        ];
    }

    $url = sprintf(
        'https://graph.facebook.com/%s/%s/messages',
        rawurlencode($apiVersion),
        rawurlencode($phoneNumberId)
    );

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_THROW_ON_ERROR),
    ]);

    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return [
            'ok' => false,
            'status' => $httpStatus,
            'response' => null,
            'raw' => '',
            'error' => 'cURL error: ' . $curlError,
        ];
    }

    $decoded = json_decode($raw, true);
    $apiError = $decoded['error']['message'] ?? null;
    $ok = $httpStatus >= 200 && $httpStatus < 300 && $apiError === null;

    return [
        'ok'       => $ok,
        'status'   => $httpStatus,
        'response' => is_array($decoded) ? $decoded : null,
        'raw'      => $raw,
        'error'    => $ok ? null : ($apiError ?? 'Unexpected API response (HTTP ' . $httpStatus . ').'),
    ];
}
