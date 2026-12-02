<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$userId = requireApiAuth();
$pdo = getDBConnection();
$today = getUserLocalDate(isset($_GET['client_date']) ? (string)$_GET['client_date'] : null);

$player = getUserProfile($pdo, $userId, $today);
$quests = syncDailyQuests($pdo, $userId, $today);
$totalQuests = count($quests);
$completedQuests = count(array_filter($quests, static fn(array $q): bool => $q['status'] === 'completed'));

$achStmt = $pdo->prepare(
    'SELECT b.id, b.badge_name, b.description, b.icon, ub.unlocked_at
     FROM user_badges ub
     INNER JOIN badges b ON b.id = ub.badge_id
     WHERE ub.user_id = :uid
     ORDER BY ub.unlocked_at DESC
     LIMIT 4'
);
$achStmt->execute([':uid' => $userId]);

$txStmt = $pdo->prepare(
    'SELECT xp_amount, reason, created_at
     FROM xp_transactions
     WHERE user_id = :uid
     ORDER BY created_at DESC, id DESC
     LIMIT 5'
);
$txStmt->execute([':uid' => $userId]);

jsonResponse([
    'success' => true,
    'today'   => $today,
    'profile' => $player,
    'quests'  => $quests,
    'daily_summary' => [
        'total'     => $totalQuests,
        'completed' => $completedQuests,
        'remaining' => max(0, $totalQuests - $completedQuests),
        'percent'   => $totalQuests > 0 ? (int)round(($completedQuests / $totalQuests) * 100) : 0,
    ],
    'weekly_activity'     => getWeeklyActivity($pdo, $userId, $today),
    'streak_history'      => getStreakHistory($pdo, $userId, $today, 14),
    'recent_achievements' => $achStmt->fetchAll(),
    'recent_xp'           => $txStmt->fetchAll(),
]);
