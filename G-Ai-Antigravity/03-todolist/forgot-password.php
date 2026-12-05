<?php
/**
 * TaskFlow Forgot Password Page
 *
 * Generates a 1-hour password reset token stored hashed in the database and
 * emails the reset link via PHPMailer. Uses non-enumerating response messages.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/notifications.php';

redirect_if_authenticated();

$sent = false;
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('forgot-password.php');

    $email = mb_strtolower(sanitize_string($_POST['email'] ?? '', 191), 'UTF-8');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $rawToken  = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);

            $upd = $pdo->prepare(
                'UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?'
            );
            $upd->execute([$tokenHash, (int) $user['id']]);

            $resetUrl = app_url('reset-password.php?token=' . urlencode($rawToken));
            $safeName = e((string) $user['name']);
            $safeUrl  = e($resetUrl);

            $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Reset Your TaskFlow Password</title></head>
<body style="font-family:Arial,sans-serif;background:#f1f5f9;padding:24px;color:#0f172a;">
  <div style="max-width:540px;margin:0 auto;background:#ffffff;border-radius:10px;padding:24px;border:1px solid #e2e8f0;">
    <h2 style="margin-top:0;color:#0d6efd;">Password Reset Request</h2>
    <p>Hi {$safeName},</p>
    <p>We received a request to reset your TaskFlow password. Click the button below to choose a new password. This link expires in <strong>1 hour</strong>.</p>
    <p style="margin:24px 0;">
      <a href="{$safeUrl}" style="background:#0d6efd;color:#fff;text-decoration:none;padding:12px 20px;border-radius:6px;font-weight:bold;">Reset Password</a>
    </p>
    <p style="font-size:12px;color:#64748b;">If you did not request this, you can safely ignore this email.</p>
  </div>
</body>
</html>
HTML;

            $result = send_email_notification(
                (string) $user['email'],
                (string) $user['name'],
                'Reset Your TaskFlow Password',
                $html,
                "Reset your TaskFlow password (valid for 1 hour): {$resetUrl}"
            );

            // Fail-safe logging: never crash or leak whether the email exists
            if (!$result['success']) {
                error_log('[TaskFlow Password Reset Mail Warning] ' . $result['message']);
            }
        }

        $sent = true;
    }
}

$pageTitle   = 'Forgot Password';
$currentPage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-1">Forgot Password</h1>
                    <p class="text-muted small mb-4">Enter your email address and we'll send you a reset link.</p>

                    <?php if ($sent): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="bi bi-envelope-check me-2" aria-hidden="true"></i>
                            If an account with <strong><?= e($email) ?></strong> exists, a password reset link has been sent (valid for 1 hour).
                        </div>
                        <a href="login.php" class="btn btn-outline-primary w-100">Back to Sign In</a>
                    <?php else: ?>
                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                        <?php endif; ?>

                        <form method="post" action="forgot-password.php" class="needs-validation" novalidate>
                            <?= csrf_field() ?>

                            <div class="mb-4">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= e($email) ?>" maxlength="191" required autofocus>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"
                                    data-loading-text="Sending Link...">
                                Send Reset Link
                            </button>
                        </form>

                        <p class="text-center small mt-4 mb-0">
                            Remembered your password? <a href="login.php" class="fw-semibold">Sign in</a>.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
