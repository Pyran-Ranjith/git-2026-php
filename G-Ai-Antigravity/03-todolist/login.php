<?php
/**
 * TaskFlow Login Page
 *
 * Implements CSRF verification, IP+email rate limiting (5 attempts / 15 min),
 * session fixation protection, and optional 30-day Remember-Me cookie.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

redirect_if_authenticated();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('login.php');

    $email      = mb_strtolower(sanitize_string($_POST['email'] ?? '', 191), 'UTF-8');
    $password   = (string) ($_POST['password'] ?? '');
    $rememberMe = isset($_POST['remember_me']);
    $clientIp   = get_client_ip();

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } elseif (is_login_rate_limited($clientIp, $email)) {
        $error = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
    } else {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string) $user['password_hash'])) {
            clear_failed_logins($clientIp, $email);
            login_user_session($user);

            if ($rememberMe) {
                $rawToken  = bin2hex(random_bytes(32));
                $tokenHash = password_hash($rawToken, PASSWORD_DEFAULT);
                $upd       = $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
                $upd->execute([$tokenHash, (int) $user['id']]);
                set_remember_cookie((int) $user['id'], $rawToken);
            } else {
                $upd = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
                $upd->execute([(int) $user['id']]);
                clear_remember_cookie();
            }

            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect('dashboard.php');
        } else {
            record_failed_login($clientIp, $email);
            $error = 'Invalid email address or password.';
        }
    }
}

$pageTitle   = 'Sign In';
$currentPage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-1">Welcome Back</h1>
                    <p class="text-muted small mb-4">Sign in to manage your tasks and reminders.</p>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i><?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="login.php" class="needs-validation" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($email) ?>" maxlength="191" required autofocus
                                   autocomplete="email">
                            <div class="invalid-feedback">Please enter your email address.</div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="password" class="form-label mb-1">Password</label>
                                <a href="forgot-password.php" class="small text-decoration-none">Forgot password?</a>
                            </div>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password"
                                       maxlength="128" required autocomplete="current-password">
                                <button class="btn btn-outline-secondary js-toggle-password" type="button"
                                        data-target="password" aria-label="Show password">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me" value="1">
                            <label class="form-check-label" for="remember_me">
                                Remember me for 30 days
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"
                                data-loading-text="Signing In...">
                            <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Sign In
                        </button>
                    </form>

                    <p class="text-center text-muted small mt-4 mb-0">
                        Don't have an account? <a href="register.php" class="fw-semibold">Create one</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
