<?php
/**
 * TaskFlow Authentication Middleware & Cookie Auto-Login
 *
 * Handles session hydration, Remember-Me cookie verification + token rotation,
 * login rate limiting, and route protection helpers.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Establish an authenticated session for a user (with session fixation protection).
 */
function login_user_session(array $user): void
{
    init_session();
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int) $user['id'];
    $_SESSION['user_name']     = (string) $user['name'];
    $_SESSION['user_email']    = (string) $user['email'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['session_timed_out']);
}

/**
 * Attempt transparent auto-login using a signed Remember-Me cookie.
 */
function try_remember_me_login(): bool
{
    init_session();

    if (isset($_SESSION['user_id'])) {
        return true;
    }

    $rawCookie = $_COOKIE[TASKFLOW_REMEMBER_COOKIE] ?? '';
    if (!is_string($rawCookie) || $rawCookie === '') {
        return false;
    }

    $decoded = base64_decode($rawCookie, true);
    if ($decoded === false) {
        clear_remember_cookie();
        return false;
    }

    $parts = explode('|', $decoded, 3);
    if (count($parts) !== 3) {
        clear_remember_cookie();
        return false;
    }

    [$userIdStr, $rawToken, $providedSig] = $parts;
    if (!ctype_digit($userIdStr) || $rawToken === '' || $providedSig === '') {
        clear_remember_cookie();
        return false;
    }

    $expectedSig = hash_hmac('sha256', $userIdStr . '|' . $rawToken, app_secret());
    if (!hash_equals($expectedSig, $providedSig)) {
        clear_remember_cookie();
        return false;
    }

    $pdo  = get_pdo();
    $stmt = $pdo->prepare('SELECT id, name, email, remember_token FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $userIdStr]);
    $user = $stmt->fetch();

    if (!$user || empty($user['remember_token']) || !password_verify($rawToken, (string) $user['remember_token'])) {
        clear_remember_cookie();
        return false;
    }

    // Rotate the remember token on every auto-login to mitigate cookie theft replay
    $newRawToken = bin2hex(random_bytes(32));
    $newHash     = password_hash($newRawToken, PASSWORD_DEFAULT);
    $upd         = $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
    $upd->execute([$newHash, (int) $user['id']]);

    set_remember_cookie((int) $user['id'], $newRawToken);
    login_user_session($user);

    return true;
}

/**
 * Return true if the current visitor is authenticated (via session or valid Remember-Me).
 */
function is_authenticated(): bool
{
    init_session();
    if (isset($_SESSION['user_id'])) {
        return true;
    }
    return try_remember_me_login();
}

/**
 * Protect a page: redirects unauthenticated visitors to login.php.
 */
function require_auth(): void
{
    if (!is_authenticated()) {
        if (!empty($_SESSION['session_timed_out'])) {
            unset($_SESSION['session_timed_out']);
            set_flash('warning', 'Your session expired due to 30 minutes of inactivity. Please log in again.');
        } else {
            set_flash('warning', 'Please log in to access that page.');
        }
        redirect('login.php');
    }
}

/**
 * Redirect already-authenticated users away from guest-only pages (login/register).
 */
function redirect_if_authenticated(string $to = 'dashboard.php'): void
{
    if (is_authenticated()) {
        redirect($to);
    }
}

/**
 * Return the authenticated user's ID.
 */
function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/**
 * Fetch the full current user record from the database.
 */
function current_user(): ?array
{
    $id = current_user_id();
    if ($id <= 0) {
        return null;
    }
    $pdo  = get_pdo();
    $stmt = $pdo->prepare(
        'SELECT id, name, email, phone, whatsapp, email_optin, sms_optin, whatsapp_optin, created_at, updated_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    return $user ?: null;
}

/**
 * Check if login is rate-limited (max 5 failed attempts per 15 minutes per IP + email).
 * Falls back gracefully to session tracking if login_attempts table is unavailable.
 */
function is_login_rate_limited(string $ip, string $email): bool
{
    $email = mb_strtolower(trim($email), 'UTF-8');
    try {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = ? AND email = ? AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        );
        $stmt->execute([$ip, $email]);
        return ((int) $stmt->fetchColumn()) >= 5;
    } catch (Throwable) {
        $key      = hash('sha256', $ip . '|' . $email);
        $attempts = $_SESSION['login_rate_limit'][$key] ?? [];
        $cutoff   = time() - 900;
        $recent   = array_filter($attempts, static fn (int $ts): bool => $ts >= $cutoff);
        $_SESSION['login_rate_limit'][$key] = array_values($recent);
        return count($recent) >= 5;
    }
}

/**
 * Record a failed login attempt for rate limiting.
 */
function record_failed_login(string $ip, string $email): void
{
    $email = mb_strtolower(trim($email), 'UTF-8');
    try {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('INSERT INTO login_attempts (ip_address, email, attempted_at) VALUES (?, ?, NOW())');
        $stmt->execute([$ip, $email]);
    } catch (Throwable) {
        $key = hash('sha256', $ip . '|' . $email);
        $_SESSION['login_rate_limit'][$key][] = time();
    }
}

/**
 * Clear failed login attempts upon successful authentication.
 */
function clear_failed_logins(string $ip, string $email): void
{
    $email = mb_strtolower(trim($email), 'UTF-8');
    try {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ? AND email = ?');
        $stmt->execute([$ip, $email]);
    } catch (Throwable) {
        $key = hash('sha256', $ip . '|' . $email);
        unset($_SESSION['login_rate_limit'][$key]);
    }
}
