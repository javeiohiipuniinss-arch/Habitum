<?php
/**
 * Authentication, Session & CSRF Utilities
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Starts a hardened PHP session if one is not already active.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('HABITUM_SESSID');
    session_start();
}

startSecureSession();

/**
 * Generates or returns the per-session CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token against the session token.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Reads CSRF token from POST body, JSON payload, or X-CSRF-Token header.
 */
function extractRequestCsrfToken(?array $jsonPayload = null): ?string
{
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        return (string)$_SERVER['HTTP_X_CSRF_TOKEN'];
    }
    if (!empty($_POST['csrf_token'])) {
        return (string)$_POST['csrf_token'];
    }
    if (is_array($jsonPayload) && !empty($jsonPayload['csrf_token'])) {
        return (string)$jsonPayload['csrf_token'];
    }
    return null;
}

/**
 * Returns the authenticated user's ID, or null if not logged in.
 */
function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Ensures the user is logged in for HTML pages.
 */
function requireAuth(): int
{
    $userId = currentUserId();
    if ($userId === null || $userId <= 0) {
        header('Location: login.php');
        exit;
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    if (!$stmt->fetch()) {
        logoutUser();
        header('Location: login.php');
        exit;
    }

    return $userId;
}

/**
 * Ensures the user is logged in for JSON API endpoints.
 */
function requireApiAuth(): int
{
    $userId = currentUserId();
    if ($userId === null || $userId <= 0) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required. Please log in again.'
        ]);
        exit;
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    if (!$stmt->fetch()) {
        logoutUser();
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Session expired or invalid user.'
        ]);
        exit;
    }

    return $userId;
}

/**
 * Redirects already-authenticated users away from guest pages.
 */
function redirectIfAuthenticated(): void
{
    if (currentUserId() !== null) {
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Logs in a user and regenerates session ID to prevent session fixation.
 */
function loginUser(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Destroys the current session cleanly.
 */
function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
