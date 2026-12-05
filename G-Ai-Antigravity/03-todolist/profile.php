<?php
/**
 * TaskFlow Profile & Notification Preferences Page
 *
 * Allows updating account details, phone/WhatsApp numbers, reminder opt-ins,
 * changing password, and sending a manual test notification across channels.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/notifications.php';

require_auth();

$pdo    = get_pdo();
$userId = current_user_id();
$user   = current_user();

if (!$user) {
    redirect('logout.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('profile.php');
    $formAction = (string) ($_POST['form_action'] ?? 'save_profile');

    if ($formAction === 'save_profile') {
        $name           = sanitize_string($_POST['name'] ?? '', 100);
        $email          = mb_strtolower(sanitize_string($_POST['email'] ?? '', 191), 'UTF-8');
        $phone          = sanitize_string($_POST['phone'] ?? '', 30);
        $whatsapp       = sanitize_string($_POST['whatsapp'] ?? '', 30);
        $emailOptin     = isset($_POST['email_optin']) ? 1 : 0;
        $smsOptin       = isset($_POST['sms_optin']) ? 1 : 0;
        $whatsappOptin  = isset($_POST['whatsapp_optin']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
            $errors[] = 'Name must be at least 2 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!validate_phone($phone)) {
            $errors[] = 'Phone number must be in E.164 format (e.g. +14155552671) or empty.';
        }
        if (!validate_phone($whatsapp)) {
            $errors[] = 'WhatsApp number must be in E.164 format (e.g. +14155552671) or empty.';
        }
        if ($smsOptin === 1 && $phone === '') {
            $errors[] = 'Enter a phone number to enable SMS notifications.';
        }
        if ($whatsappOptin === 1 && $whatsapp === '') {
            $errors[] = 'Enter a WhatsApp number to enable WhatsApp notifications.';
        }

        if (empty($errors) && $email !== (string) $user['email']) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $chk->execute([$email, $userId]);
            if ($chk->fetch()) {
                $errors[] = 'That email address is already registered by another account.';
            }
        }

        if (empty($errors)) {
            $upd = $pdo->prepare(
                'UPDATE users
                 SET name = ?, email = ?, phone = ?, whatsapp = ?,
                     email_optin = ?, sms_optin = ?, whatsapp_optin = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $name,
                $email,
                $phone !== '' ? $phone : null,
                $whatsapp !== '' ? $whatsapp : null,
                $emailOptin,
                $smsOptin,
                $whatsappOptin,
                $userId,
            ]);

            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;

            set_flash('success', 'Profile and notification preferences updated.');
            redirect('profile.php');
        }

        // Preserve user input on validation failure
        $user['name']           = $name;
        $user['email']          = $email;
        $user['phone']          = $phone;
        $user['whatsapp']       = $whatsapp;
        $user['email_optin']    = $emailOptin;
        $user['sms_optin']      = $smsOptin;
        $user['whatsapp_optin'] = $whatsappOptin;
    } elseif ($formAction === 'change_password') {
        $currentPwd = (string) ($_POST['current_password'] ?? '');
        $newPwd     = (string) ($_POST['new_password'] ?? '');
        $confirmPwd = (string) ($_POST['confirm_password'] ?? '');

        $pwdStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $pwdStmt->execute([$userId]);
        $pwdRow = $pwdStmt->fetch();

        if (!$pwdRow || !password_verify($currentPwd, (string) $pwdRow['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPwd) < 8 || strlen($newPwd) > 128) {
            $errors[] = 'New password must be between 8 and 128 characters.';
        } elseif ($newPwd !== $confirmPwd) {
            $errors[] = 'New password confirmation does not match.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($newPwd, PASSWORD_DEFAULT), $userId]);
            set_flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    } elseif ($formAction === 'send_test') {
        $channel = (string) ($_POST['test_channel'] ?? 'email');
        if (!in_array($channel, ['email', 'sms', 'whatsapp'], true)) {
            $channel = 'email';
        }

        $testMessage = 'Hello ' . $user['name'] . '! This is a test ' . strtoupper($channel)
            . ' notification from TaskFlow sent at ' . date('M j, Y g:i A') . '.';

        if ($channel === 'email') {
            $safeName = e((string) $user['name']);
            $html     = "<p>Hi {$safeName},</p><p>This is a <strong>test notification</strong> confirming your TaskFlow email reminders are working.</p>";
            $res      = send_email_notification(
                (string) $user['email'],
                (string) $user['name'],
                'TaskFlow Test Notification',
                $html,
                $testMessage
            );
        } elseif ($channel === 'sms') {
            $res = send_sms_notification((string) ($user['phone'] ?? ''), $testMessage);
        } else {
            $res = send_whatsapp_notification((string) ($user['whatsapp'] ?? ''), $testMessage);
        }

        log_notification($pdo, null, $userId, $channel, $res['success'], $res['message']);

        if ($res['success']) {
            set_flash('success', strtoupper($channel) . ' test notification sent: ' . $res['message']);
        } else {
            set_flash('warning', strtoupper($channel) . ' test could not be delivered (logged safely): ' . $res['message']);
        }
        redirect('profile.php');
    }
}

$pageTitle   = 'Profile & Preferences';
$currentPage = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h1 class="h5 fw-bold mb-0">
                        <i class="bi bi-person-gear text-primary me-2" aria-hidden="true"></i>Profile &amp; Notification Preferences
                    </h1>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="profile.php" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="save_profile">

                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= e((string) $user['name']) ?>" minlength="2" maxlength="100" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e((string) $user['email']) ?>" maxlength="191" required>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label for="phone" class="form-label">Phone Number (SMS)</label>
                                <input type="tel" class="form-control" id="phone" name="phone"
                                       value="<?= e((string) ($user['phone'] ?? '')) ?>" maxlength="30"
                                       placeholder="+14155552671" pattern="^\+[1-9]\d{6,14}$">
                                <div class="form-text">E.164 format with country code.</div>
                            </div>
                            <div class="col-sm-6">
                                <label for="whatsapp" class="form-label">WhatsApp Number</label>
                                <input type="tel" class="form-control" id="whatsapp" name="whatsapp"
                                       value="<?= e((string) ($user['whatsapp'] ?? '')) ?>" maxlength="30"
                                       placeholder="+14155552671" pattern="^\+[1-9]\d{6,14}$">
                                <div class="form-text">E.164 format with country code.</div>
                            </div>
                        </div>

                        <fieldset class="mb-4 p-3 bg-light rounded border">
                            <legend class="fs-6 fw-semibold mb-2">Automated Reminder Opt-Ins</legend>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" id="email_optin" name="email_optin"
                                       value="1" <?= (int) $user['email_optin'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="email_optin">
                                    Receive Email reminders (PHPMailer SMTP)
                                </label>
                            </div>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" id="sms_optin" name="sms_optin"
                                       value="1" <?= (int) $user['sms_optin'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sms_optin">
                                    Receive SMS reminders (Twilio)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="whatsapp_optin" name="whatsapp_optin"
                                       value="1" <?= (int) $user['whatsapp_optin'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="whatsapp_optin">
                                    Receive WhatsApp reminders (Twilio / Meta Cloud API)
                                </label>
                            </div>
                        </fieldset>

                        <button type="submit" class="btn btn-primary px-4" data-loading-text="Saving Profile...">
                            <i class="bi bi-save me-1" aria-hidden="true"></i>Save Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <!-- Manual Test Notification Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 fw-bold mb-0">
                        <i class="bi bi-send-check text-primary me-2" aria-hidden="true"></i>Send Test Notification
                    </h2>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-3">
                        Verify your <code>.env</code> SMTP, Twilio SMS, or WhatsApp configuration by sending a test alert right now. Results are recorded in your <a href="notifications.php">Notification Log</a>.
                    </p>

                    <form method="post" action="profile.php" class="js-loading-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="send_test">

                        <div class="mb-3">
                            <label for="test_channel" class="form-label">Select Channel</label>
                            <select class="form-select" id="test_channel" name="test_channel">
                                <option value="email">Email (<?= e((string) $user['email']) ?>)</option>
                                <option value="sms">SMS (<?= e((string) ($user['phone'] ?: 'no number saved')) ?>)</option>
                                <option value="whatsapp">WhatsApp (<?= e((string) ($user['whatsapp'] ?: 'no number saved')) ?>)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-outline-primary w-100" data-loading-text="Sending Test...">
                            <i class="bi bi-send me-2" aria-hidden="true"></i>Send Test Notification
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password Card -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 fw-bold mb-0">
                        <i class="bi bi-key text-primary me-2" aria-hidden="true"></i>Change Password
                    </h2>
                </div>
                <div class="card-body p-4">
                    <form method="post" action="profile.php" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="change_password">

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password"
                                   minlength="8" maxlength="128" required>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   minlength="8" maxlength="128" required>
                        </div>

                        <button type="submit" class="btn btn-outline-secondary w-100" data-loading-text="Updating...">
                            Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
