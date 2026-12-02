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

$habitName = trim((string)($payload['habit_name'] ?? ''));
$description = trim((string)($payload['description'] ?? ''));
$xpReward = (int)($payload['xp_reward'] ?? 15);
$frequency = strtolower(trim((string)($payload['frequency'] ?? 'daily')));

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

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'INSERT INTO habits (user_id, habit_name, description, xp_reward, frequency, is_active)
     VALUES (:uid, :name, :desc, :xp, :freq, 1)'
);
$stmt->execute([
    ':uid'  => $userId,
    ':name' => $habitName,
    ':desc' => $description,
    ':xp'   => $xpReward,
    ':freq' => $frequency,
]);

$newId = (int)$pdo->lastInsertId();
$today = getUserLocalDate(isset($payload['client_date']) ? (string)$payload['client_date'] : null);
syncDailyQuests($pdo, $userId, $today);

$fetchStmt = $pdo->prepare('SELECT id, habit_name, description, xp_reward, frequency, is_active, created_at FROM habits WHERE id = :id');
$fetchStmt->execute([':id' => $newId]);
$habit = $fetchStmt->fetch();

jsonResponse([
    'success' => true,
    'message' => 'New habit forged and added to your quest list.',
    'habit'   => [
        'id'                  => (int)$habit['id'],
        'habit_name'          => $habit['habit_name'],
        'description'         => $habit['description'] ?? '',
        'xp_reward'           => (int)$habit['xp_reward'],
        'frequency'           => $habit['frequency'],
        'is_active'           => (bool)$habit['is_active'],
        'completed_today'     => false,
        'completed_this_week' => false,
        'total_clears'        => 0,
    ],
], 201);
