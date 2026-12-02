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
$today = getUserLocalDate(isset($payload['client_date']) ? (string)$payload['client_date'] : null);

$result = processHabitCompletion($pdo, $userId, $habitId, $today);
if (!$result['success']) {
    jsonResponse(['success' => false, 'message' => $result['message']], (int)$result['status']);
}

$quests = syncDailyQuests($pdo, $userId, $today);
$totalQuests = count($quests);
$completedQuests = count(array_filter($quests, static fn(array $q): bool => $q['status'] === 'completed'));

$result['quests'] = $quests;
$result['daily_summary'] = [
    'total'     => $totalQuests,
    'completed' => $completedQuests,
    'remaining' => max(0, $totalQuests - $completedQuests),
    'percent'   => $totalQuests > 0 ? (int)round(($completedQuests / $totalQuests) * 100) : 0,
];
$result['weekly_activity'] = getWeeklyActivity($pdo, $userId, $today);
$result['streak_history'] = getStreakHistory($pdo, $userId, $today, 14);

jsonResponse($result, 200);
