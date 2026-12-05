<?php
/**
 * TaskFlow Reset Password Page
 *
 * Validates the emailed token (1-hour expiry) and sets a new bcrypt password.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

redirect_if_authenticated();

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$user  = null;
$error = '';

if ($token !== '' && ctype_xdigit($token)) {
    $tokenHash = hash('sha256', $token);
    $pdo       = get_pdo();
    $stmt      = $pdo->prepare(
        'SELECT id, email FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $user = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('reset-password.php?token=' . urlencode($token));

    if (!$user) {
        $error = 'This password reset link is invalid or has expired.';
    } else {
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($password) < 8 || strlen($password) > 128) {
            $error = 'Password must be between 8 and 128 characters.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Password confirmation does not match.';
        } else {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo     = get_pdo();
            $upd     = $pdo->prepare(
                'UPDATE users
                 SET password_hash = ?, reset_token = NULL, reset_expires = NULL, remember_token = NULL
                 WHERE id = ?'
            );
            $upd->execute([$newHash, (int) $user['id']]);

            set_flash('success', 'Your password has been updated. You may now sign in.');
            redirect('login.php');
        }
    }
}

$pageTitle   = 'Reset Password';
$currentPage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-1">Set New Password</h1>
                    <p class="text-muted small mb-4">Choose a strong password for your TaskFlow account.</p>

                    <?php if (!$user): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>
                            This password reset link is invalid or has expired.
                        </div>
                        <a href="forgot-password.php" class="btn btn-primary w-100">Request a New Link</a>
                    <?php else: ?>
                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                        <?php endif; ?>

                        <form method="post" action="reset-password.php?token=<?= e(urlencode($token)) ?>"
                              class="needs-validation" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($token) ?>">

                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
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

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                       minlength="8" maxlength="128" required autocomplete="new-password">
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"
                                    data-loading-text="Updating Password...">
                                Update Password
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
