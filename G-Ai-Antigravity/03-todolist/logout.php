<?php
/**
 * TaskFlow Logout Handler
 *
 * Clears the DB remember_token, destroys the active PHP session,
 * removes the Remember-Me cookie, and redirects to login.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

init_session();

$userId = current_user_id();
if ($userId > 0) {
    try {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
        $stmt->execute([$userId]);
    } catch (Throwable $e) {
        error_log('[TaskFlow Logout Error] ' . $e->getMessage());
    }
}

clear_remember_cookie();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => (bool) $params['secure'],
        'httponly' => (bool) $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}
session_destroy();

// Start a fresh session solely to deliver the logout confirmation flash
init_session();
set_flash('info', 'You have been logged out securely.');
redirect('login.php');
