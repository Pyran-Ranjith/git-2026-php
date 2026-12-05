<?php
/**
 * TaskFlow User Registration Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

redirect_if_authenticated();

$errors = [];
$old = [
    'name'           => '',
    'email'          => '',
    'phone'          => '',
    'whatsapp'       => '',
    'email_optin'    => 1,
    'sms_optin'      => 0,
    'whatsapp_optin' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('register.php');

    $old['name']           = sanitize_string($_POST['name'] ?? '', 100);
    $old['email']          = mb_strtolower(sanitize_string($_POST['email'] ?? '', 191), 'UTF-8');
    $old['phone']          = sanitize_string($_POST['phone'] ?? '', 30);
    $old['whatsapp']       = sanitize_string($_POST['whatsapp'] ?? '', 30);
    $old['email_optin']    = isset($_POST['email_optin']) ? 1 : 0;
    $old['sms_optin']      = isset($_POST['sms_optin']) ? 1 : 0;
    $old['whatsapp_optin'] = isset($_POST['whatsapp_optin']) ? 1 : 0;

    $password        = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($old['name'] === '' || mb_strlen($old['name'], 'UTF-8') < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8 || strlen($password) > 128) {
        $errors[] = 'Password must be between 8 and 128 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }
    if (!validate_phone($old['phone'])) {
        $errors[] = 'Phone number must be in E.164 format (e.g. +14155552671) or left blank.';
    }
    if (!validate_phone($old['whatsapp'])) {
        $errors[] = 'WhatsApp number must be in E.164 format (e.g. +14155552671) or left blank.';
    }
    if ($old['sms_optin'] === 1 && $old['phone'] === '') {
        $errors[] = 'Please provide a phone number to enable SMS reminders.';
    }
    if ($old['whatsapp_optin'] === 1 && $old['whatsapp'] === '') {
        $errors[] = 'Please provide a WhatsApp number to enable WhatsApp reminders.';
    }

    if (empty($errors)) {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$old['email']]);

        if ($stmt->fetch()) {
            $errors[] = 'An account with this email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, phone, whatsapp, email_optin, sms_optin, whatsapp_optin)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $old['name'],
                $old['email'],
                $hash,
                $old['phone'] !== '' ? $old['phone'] : null,
                $old['whatsapp'] !== '' ? $old['whatsapp'] : null,
                $old['email_optin'],
                $old['sms_optin'],
                $old['whatsapp_optin'],
            ]);

            set_flash('success', 'Your TaskFlow account has been created! Please sign in.');
            redirect('login.php');
        }
    }
}

$pageTitle   = 'Create Account';
$currentPage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-1">Create Your Account</h1>
                    <p class="text-muted small mb-4">Start managing tasks and receiving automated reminders.</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="register.php" class="needs-validation" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= e($old['name']) ?>" minlength="2" maxlength="100" required
                                   autocomplete="name">
                            <div class="invalid-feedback">Please enter your name (at least 2 characters).</div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($old['email']) ?>" maxlength="191" required
                                   autocomplete="email">
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="phone" class="form-label">Phone (SMS)</label>
                                <input type="tel" class="form-control" id="phone" name="phone"
                                       value="<?= e($old['phone']) ?>" maxlength="30"
                                       placeholder="+14155552671" pattern="^\+[1-9]\d{6,14}$"
                                       autocomplete="tel">
                                <div class="form-text">Optional E.164 format.</div>
                            </div>
                            <div class="col-sm-6">
                                <label for="whatsapp" class="form-label">WhatsApp Number</label>
                                <input type="tel" class="form-control" id="whatsapp" name="whatsapp"
                                       value="<?= e($old['whatsapp']) ?>" maxlength="30"
                                       placeholder="+14155552671" pattern="^\+[1-9]\d{6,14}$">
                                <div class="form-text">Optional E.164 format.</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password"
                                           minlength="8" maxlength="128" required autocomplete="new-password">
                                    <button class="btn btn-outline-secondary js-toggle-password" type="button"
                                            data-target="password" aria-label="Show password">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="form-text">Minimum 8 characters.</div>
                            </div>
                            <div class="col-sm-6">
                                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                       minlength="8" maxlength="128" required autocomplete="new-password">
                            </div>
                        </div>

                        <fieldset class="mb-4 p-3 bg-light rounded border">
                            <legend class="fs-6 fw-semibold mb-2">Reminder Preferences</legend>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="email_optin" name="email_optin"
                                       value="1" <?= $old['email_optin'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="email_optin">Email reminders</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="sms_optin" name="sms_optin"
                                       value="1" <?= $old['sms_optin'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sms_optin">SMS reminders</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="whatsapp_optin" name="whatsapp_optin"
                                       value="1" <?= $old['whatsapp_optin'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="whatsapp_optin">WhatsApp reminders</label>
                            </div>
                        </fieldset>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"
                                data-loading-text="Creating Account...">
                            <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Register
                        </button>
                    </form>

                    <p class="text-center text-muted small mt-4 mb-0">
                        Already have an account? <a href="login.php" class="fw-semibold">Sign in here</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
