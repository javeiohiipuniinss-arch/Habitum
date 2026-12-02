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

$habitId = (int)($payload['habit_id'] ?? 0);
if ($habitId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid habit ID.'], 400);
}

$pdo = getDBConnection();
$delStmt = $pdo->prepare('DELETE FROM habits WHERE id = :hid AND user_id = :uid');
$delStmt->execute([':hid' => $habitId, ':uid' => $userId]);

if ($delStmt->rowCount() === 0) {
    jsonResponse(['success' => false, 'message' => 'Habit not found or access denied.'], 404);
}

jsonResponse([
    'success'  => true,
    'message'  => 'Habit removed from your quest forge.',
    'habit_id' => $habitId,
]);
