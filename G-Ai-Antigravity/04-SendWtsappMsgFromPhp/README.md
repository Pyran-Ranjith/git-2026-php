# Send WhatsApp Message from PHP

A simple, dependency-free PHP program using cURL and the official **Meta WhatsApp Cloud API** to send WhatsApp messages from a web form or the command line.

## Files

- `config.php` — API credentials (`phone_number_id`, `access_token`) and default recipient.
- `whatsapp_helper.php` — Core `sendWhatsAppMessage()` helper function.
- `index.php` — Simple web UI form (works in XAMPP).
- `send_cli.php` — Command-line script.

## Setup (Meta WhatsApp Cloud API)

1. Go to [Meta for Developers](https://developers.facebook.com/) and create an app (type: **Business**).
2. Add the **WhatsApp** product to your app and open **WhatsApp > API Setup**.
3. Copy your **Phone number ID** [1839905280468126] and **Temporary access token**. [EAAaJYlSppJ4BTBS84nZCdb2vgzEhniTQ50pZCnLZAVZC3ZBj4TRxpmrSd9mEPl0ZAlW4zilMS4cmAPUnYQi96E1JDjt9zKEsSOUeTkmRwaXNEwxAItKIP6GkdnjXVJDUeVCkIrZCduLHISLaOoq4SS28Bn7kHQmItzDTmgCqeRNIWmUd8WKKqSVVkZAK2p5BtSNy1wRiaV0mIGtLZBiZAjZBWmkjmAjj3W5rDb23Iuoa1tW6J0ZCG4VmM3k3Gc0BSA7fb6GyUw8r50Da4iP6XcK2Ue2U3UwZD]
4. Under **To**, add and verify the recipient phone number you want to test with.
5. Open `config.php` and replace `YOUR_PHONE_NUMBER_ID` and `YOUR_ACCESS_TOKEN` (or create a `config.local.php` returning an array with those keys).

## Usage

### Option 1: Web Browser (XAMPP)

1. Start Apache in XAMPP.
2. Open: `http://localhost/git-2026-php/G-Ai-Antigravity/04-SendWtsappMsgFromPhp/`
3. Enter the recipient number (with country code, e.g., `919876543210`) and send a `hello_world` template message first.

### Option 2: Command Line (CLI)

```powershell
# Send the starter template message (required before free-form text if user hasn't replied in 24h)
php send_cli.php 919876543210 hello_world template

# Send a custom text message
php send_cli.php 919876543210 "Hello from PHP!"
```
