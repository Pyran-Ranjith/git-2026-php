<?php
/**
 * WhatsApp Cloud API Configuration
 *
 * Get these values from Meta for Developers:
 * https://developers.facebook.com/apps/ -> WhatsApp -> API Setup
 */

$config = [
    // Your WhatsApp Business Phone Number ID (not the phone number itself)
    'phone_number_id' => 'YOUR_PHONE_NUMBER_ID',

    // Temporary or Permanent System User Access Token
    'access_token'    => 'YOUR_ACCESS_TOKEN',

    // Graph API version
    'api_version'     => 'v21.0',

    // Default recipient (country code + number, digits only, e.g., 919876543210)
    'default_to'      => '919876543210',
];

// Optional: load local overrides without modifying this file
$localConfigPath = __DIR__ . '/config.local.php';
if (file_exists($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $config = array_merge($config, $localConfig);
    }
}

return $config;
