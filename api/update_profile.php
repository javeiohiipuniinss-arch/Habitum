<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$userId = requireApiAuth();
$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '[]', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

if (!verifyCsrfToken(extractRequestCsrfToken($payload))) {
    jsonResponse(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
}

$pdo = getDBConnection();
$mode = (string)($payload['mode'] ?? 'profile');

if ($mode === 'password') {
    $currentPassword = (string)($payload['current_password'] ?? '');
    $newPassword = (string)($payload['new_password'] ?? '');
    $confirmPassword = (string)($payload['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        jsonResponse(['success' => false, 'message' => 'All password fields are required.'], 400);
    }
    if (strlen($newPassword) < 8) {
        jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters long.'], 400);
    }
    if ($newPassword !== $confirmPassword) {
        jsonResponse(['success' => false, 'message' => 'New passwords do not match.'], 400);
    }

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = :uid LIMIT 1');
    $stmt->execute([':uid' => $userId]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($currentPassword, (string)$hash)) {
        jsonResponse(['success' => false, 'message' => 'Current password is incorrect.'], 400);
    }

    $upd = $pdo->prepare('UPDATE users SET password = :pw WHERE id = :uid');
    $upd->execute([
        ':pw'  => password_hash($newPassword, PASSWORD_DEFAULT),
        ':uid' => $userId,
    ]);

    jsonResponse(['success' => true, 'message' => 'Password updated successfully.']);
}

$stmt = $pdo->prepare('SELECT username, email, avatar, class_id FROM users WHERE id = :uid LIMIT 1');
$stmt->execute([':uid' => $userId]);
$current = $stmt->fetch();

if (!$current) {
    jsonResponse(['success' => false, 'message' => 'User account not found.'], 404);
}

$username = trim((string)($payload['username'] ?? $current['username']));
$email = trim((string)($payload['email'] ?? $current['email']));
$avatar = trim((string)($payload['avatar'] ?? $current['avatar']));
$classId = isset($payload['class_id']) ? (int)$payload['class_id'] : (int)$current['class_id'];

if ($username === '' || strlen($username) < 3 || strlen($username) > 30) {
    jsonResponse(['success' => false, 'message' => 'Username must be between 3 and 30 characters.'], 400);
}
if (!preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
    jsonResponse(['success' => false, 'message' => 'Username may only contain letters, numbers, underscores, dots, and hyphens.'], 400);
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.'], 400);
}

$allowedAvatars = array_keys(getAvailableAvatars());
if (!in_array($avatar, $allowedAvatars, true)) {
    jsonResponse(['success' => false, 'message' => 'Invalid avatar selection.'], 400);
}

$classCheck = $pdo->prepare('SELECT id FROM classes WHERE id = :cid LIMIT 1');
$classCheck->execute([':cid' => $classId]);
if (!$classCheck->fetch()) {
    jsonResponse(['success' => false, 'message' => 'Selected RPG class does not exist.'], 400);
}

$dupStmt = $pdo->prepare('SELECT id, username, email FROM users WHERE (username = :u OR email = :e) AND id != :uid LIMIT 1');
$dupStmt->execute([':u' => $username, ':e' => $email, ':uid' => $userId]);
$dup = $dupStmt->fetch();
if ($dup) {
    if (strcasecmp($dup['username'], $username) === 0) {
        jsonResponse(['success' => false, 'message' => 'That Hunter username is already taken.'], 409);
    }
    jsonResponse(['success' => false, 'message' => 'That email address is already registered to another Hunter.'], 409);
}

$upd = $pdo->prepare(
    'UPDATE users SET username = :u, email = :e, avatar = :av, class_id = :cid WHERE id = :uid'
);
$upd->execute([
    ':u'   => $username,
    ':e'   => $email,
    ':av'  => $avatar,
    ':cid' => $classId,
    ':uid' => $userId,
]);

$today = getUserLocalDate(isset($payload['client_date']) ? (string)$payload['client_date'] : null);

jsonResponse([
    'success' => true,
    'message' => 'Hunter profile updated successfully.',
    'profile' => getUserProfile($pdo, $userId, $today),
]);
