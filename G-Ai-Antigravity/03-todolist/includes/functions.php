<?php
/**
 * TaskFlow Core Helpers
 *
 * Provides environment loading, output escaping, input sanitization,
 * CSRF protection, flash messages, session management, and URL helpers.
 */

declare(strict_types=1);

const TASKFLOW_SESSION_TIMEOUT = 1800; // 30 minutes inactivity timeout
const TASKFLOW_REMEMBER_DAYS   = 30;
const TASKFLOW_REMEMBER_COOKIE = 'taskflow_remember';

/**
 * Load environment variables from .env (checks parent directory outside web root
 * first, then project root). Supports Composer autoloader if present.
 */
function load_env(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $projectRoot = dirname(__DIR__);
    $autoload    = $projectRoot . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }

    // Prefer .env placed outside the web root if present, otherwise project root
    $candidates = [
        dirname($projectRoot) . '/.env',
        $projectRoot . '/.env',
    ];

    $envPath = null;
    foreach ($candidates as $candidate) {
        if (is_file($candidate) && is_readable($candidate)) {
            $envPath = $candidate;
            break;
        }
    }

    if ($envPath === null) {
        return;
    }

    // Use vlucas/phpdotenv if installed via Composer, otherwise lightweight parser
    if (class_exists('Dotenv\\Dotenv')) {
        $dotenv = Dotenv\Dotenv::createImmutable(dirname($envPath), basename($envPath));
        $dotenv->safeLoad();
    } else {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines !== false) {
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                    continue;
                }
                if (!str_contains($trimmed, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $trimmed, 2);
                $key   = trim($key);
                $value = trim($value);

                // Strip surrounding single or double quotes
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last  = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }

                if ($key !== '' && !array_key_exists($key, $_ENV)) {
                    $_ENV[$key]    = $value;
                    $_SERVER[$key] = $value;
                    putenv("{$key}={$value}");
                }
            }
        }
    }

    $timezone = env('APP_TIMEZONE', 'UTC');
    if ($timezone !== null && $timezone !== '') {
        @date_default_timezone_set($timezone);
    }
}

/**
 * Retrieve an environment variable with an optional default.
 */
function env(string $key, ?string $default = null): ?string
{
    load_env();

    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }
    if (array_key_exists($key, $_SERVER)) {
        return (string) $_SERVER[$key];
    }
    $val = getenv($key);
    return $val !== false ? (string) $val : $default;
}

/**
 * Escape HTML output safely to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Trim, strip null bytes, and enforce maximum character length.
 */
function sanitize_string(?string $value, int $maxLength = 255): string
{
    $cleaned = str_replace("\0", '', trim((string) $value));
    if ($maxLength > 0 && mb_strlen($cleaned, 'UTF-8') > $maxLength) {
        $cleaned = mb_substr($cleaned, 0, $maxLength, 'UTF-8');
    }
    return $cleaned;
}

/**
 * Detect whether the current HTTP request uses HTTPS.
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

/**
 * Build an absolute application URL (used in emails and CLI reminders).
 */
function app_url(string $path = ''): string
{
    $configured = rtrim((string) env('APP_URL', ''), '/');
    if ($configured !== '') {
        return $path === '' ? $configured : $configured . '/' . ltrim($path, '/');
    }

    $scheme = is_https() ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

    $base = $scheme . '://' . $host . ($dir !== '' ? $dir : '');
    return $path === '' ? $base : $base . '/' . ltrim($path, '/');
}

/**
 * Return the application signing secret for Remember-Me HMAC tokens.
 */
function app_secret(): string
{
    $key = (string) env('APP_KEY', '');
    if ($key !== '' && $key !== 'change-this-to-a-long-random-secret-key-at-least-32-chars') {
        return $key;
    }
    // Deterministic fallback derived from server path + DB config when APP_KEY is unset
    return hash('sha256', __DIR__ . '|' . (string) env('DB_NAME', 'taskflow') . '|' . (string) env('DB_USER', 'root'));
}

/**
 * Initialize a secure PHP session with strict cookie flags and 30-min inactivity timeout.
 */
function init_session(): void
{
    load_env();

    if (PHP_SAPI === 'cli') {
        return;
    }

    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    // Enforce 30-minute inactivity timeout for authenticated sessions
    if (isset($_SESSION['user_id'])) {
        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > TASKFLOW_SESSION_TIMEOUT) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    [
                        'expires'  => time() - 42000,
                        'path'     => $params['path'],
                        'domain'   => $params['domain'],
                        'secure'   => (bool) $params['secure'],
                        'httponly' => (bool) $params['httponly'],
                        'samesite' => $params['samesite'] ?? 'Lax',
                    ]
                );
            }
            session_destroy();
            session_start();
            $_SESSION['session_timed_out'] = true;
            return;
        }
        $_SESSION['last_activity'] = time();
    }
}

/**
 * Redirect safely to a relative or local URL and exit.
 */
function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/**
 * Add a flash message (types: success, danger, warning, info).
 */
function set_flash(string $type, string $message): void
{
    init_session();
    if (!isset($_SESSION['flashes']) || !is_array($_SESSION['flashes'])) {
        $_SESSION['flashes'] = [];
    }
    $_SESSION['flashes'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear queued flash messages.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    init_session();
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Generate or return the current session CSRF token.
 */
function csrf_token(): string
{
    init_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the submitted CSRF token against the session token.
 */
function verify_csrf(): bool
{
    init_session();
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submitted) || !is_string($expected) || $submitted === '' || $expected === '') {
        return false;
    }

    return hash_equals($expected, $submitted);
}

/**
 * Enforce CSRF validation on POST requests and abort with flash on failure.
 */
function require_csrf(string $redirectTo = 'index.php'): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
        set_flash('danger', 'Security verification failed (invalid CSRF token). Please try again.');
        redirect($redirectTo);
    }
}

/**
 * Set a signed HttpOnly Remember-Me cookie (30 days).
 */
function set_remember_cookie(int $userId, string $rawToken): void
{
    $payload = $userId . '|' . $rawToken;
    $sig     = hash_hmac('sha256', $payload, app_secret());
    $cookie  = base64_encode($payload . '|' . $sig);

    setcookie(TASKFLOW_REMEMBER_COOKIE, $cookie, [
        'expires'  => time() + (TASKFLOW_REMEMBER_DAYS * 86400),
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Clear the Remember-Me cookie.
 */
function clear_remember_cookie(): void
{
    if (isset($_COOKIE[TASKFLOW_REMEMBER_COOKIE])) {
        setcookie(TASKFLOW_REMEMBER_COOKIE, '', [
            'expires'  => time() - 42000,
            'path'     => '/',
            'domain'   => '',
            'secure'   => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[TASKFLOW_REMEMBER_COOKIE]);
    }
}

/**
 * Get the client IP address for rate limiting.
 */
function get_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
}

/**
 * Validate optional E.164 phone / WhatsApp number (e.g. +14155552671).
 */
function validate_phone(?string $phone): bool
{
    $phone = trim((string) $phone);
    if ($phone === '') {
        return true;
    }
    return (bool) preg_match('/^\+[1-9]\d{6,14}$/', $phone);
}

/**
 * Format a MySQL DATETIME string for human display.
 */
function format_datetime(?string $dt, string $format = 'M j, Y g:i A'): string
{
    if ($dt === null || $dt === '') {
        return '—';
    }
    try {
        $date = new DateTimeImmutable($dt);
        return $date->format($format);
    } catch (Throwable) {
        return e($dt);
    }
}

/**
 * Check whether a task is overdue (pending and due_date is in the past).
 */
function is_task_overdue(array $task): bool
{
    if (($task['status'] ?? '') !== 'pending' || empty($task['due_date'])) {
        return false;
    }
    try {
        $due = new DateTimeImmutable((string) $task['due_date']);
        return $due < new DateTimeImmutable('now');
    } catch (Throwable) {
        return false;
    }
}

/**
 * Render a Bootstrap badge for task priority.
 */
function priority_badge(string $priority): string
{
    $map = [
        'high'   => ['bg-danger', 'High'],
        'medium' => ['bg-warning text-dark', 'Medium'],
        'low'    => ['bg-info text-dark', 'Low'],
    ];
    [$class, $label] = $map[$priority] ?? ['bg-secondary', ucfirst($priority)];
    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
}

/**
 * Render a Bootstrap badge for task status (with overdue state).
 */
function status_badge(string $status, bool $overdue = false): string
{
    if ($status === 'done') {
        return '<span class="badge bg-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Completed</span>';
    }
    if ($overdue) {
        return '<span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Overdue</span>';
    }
    return '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle"><i class="bi bi-clock me-1" aria-hidden="true"></i>Pending</span>';
}
