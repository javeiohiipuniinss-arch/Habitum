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
$checkStmt = $pdo->prepare('SELECT id, habit_name, description, xp_reward, frequency, is_active FROM habits WHERE id = :hid AND user_id = :uid LIMIT 1');
$checkStmt->execute([':hid' => $habitId, ':uid' => $userId]);
$existing = $checkStmt->fetch();

if (!$existing) {
    jsonResponse(['success' => false, 'message' => 'Habit not found or access denied.'], 404);
}

$today = getUserLocalDate(isset($payload['client_date']) ? (string)$payload['client_date'] : null);
$action = (string)($payload['action'] ?? 'update');

if ($action === 'toggle_active') {
    $newActive = isset($payload['is_active']) ? (int)(bool)$payload['is_active'] : ((bool)$existing['is_active'] ? 0 : 1);
    $upd = $pdo->prepare('UPDATE habits SET is_active = :active WHERE id = :hid AND user_id = :uid');
    $upd->execute([':active' => $newActive, ':hid' => $habitId, ':uid' => $userId]);

    if ($newActive === 0) {
        $pdo->prepare('DELETE FROM daily_quests WHERE user_id = :uid AND habit_id = :hid AND quest_date = :today AND status = "pending"')
            ->execute([':uid' => $userId, ':hid' => $habitId, ':today' => $today]);
    } else {
        syncDailyQuests($pdo, $userId, $today);
    }

    jsonResponse([
        'success'   => true,
        'message'   => $newActive ? 'Habit activated for quests.' : 'Habit paused and deactivated.',
        'habit_id'  => $habitId,
        'is_active' => (bool)$newActive,
    ]);
}

$habitName = trim((string)($payload['habit_name'] ?? ''));
$description = trim((string)($payload['description'] ?? ''));
$xpReward = (int)($payload['xp_reward'] ?? $existing['xp_reward']);
$frequency = strtolower(trim((string)($payload['frequency'] ?? $existing['frequency'])));
$isActive = isset($payload['is_active']) ? (int)(bool)$payload['is_active'] : (int)$existing['is_active'];

if ($habitName === '' || mb_strlen($habitName) < 2 || mb_strlen($habitName) > 100) {
    jsonResponse(['success' => false, 'message' => 'Habit name must be between 2 and 100 characters.'], 400);
}
if (mb_strlen($description) > 500) {
    jsonResponse(['success' => false, 'message' => 'Description must be 500 characters or fewer.'], 400);
}
if ($xpReward < 5 || $xpReward > 500) {
    jsonResponse(['success' => false, 'message' => 'XP reward must be between 5 and 500.'], 400);
}
if (!in_array($frequency, ['daily', 'weekly'], true)) {
    jsonResponse(['success' => false, 'message' => 'Frequency must be daily or weekly.'], 400);
}

$updStmt = $pdo->prepare(
    'UPDATE habits
     SET habit_name = :name, description = :desc, xp_reward = :xp, frequency = :freq, is_active = :active
     WHERE id = :hid AND user_id = :uid'
);
$updStmt->execute([
    ':name'   => $habitName,
    ':desc'   => $description,
    ':xp'     => $xpReward,
    ':freq'   => $frequency,
    ':active' => $isActive,
    ':hid'    => $habitId,
    ':uid'    => $userId,
]);

if ($isActive === 0) {
    $pdo->prepare('DELETE FROM daily_quests WHERE user_id = :uid AND habit_id = :hid AND quest_date = :today AND status = "pending"')
        ->execute([':uid' => $userId, ':hid' => $habitId, ':today' => $today]);
} else {
    syncDailyQuests($pdo, $userId, $today);
}

jsonResponse([
    'success' => true,
    'message' => 'Habit updated successfully.',
    'habit'   => [
        'id'          => $habitId,
        'habit_name'  => $habitName,
        'description' => $description,
        'xp_reward'   => $xpReward,
        'frequency'   => $frequency,
        'is_active'   => (bool)$isActive,
    ],
]);
