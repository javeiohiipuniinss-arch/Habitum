<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$userId = requireAuth();
$pdo = getDBConnection();
$today = getUserLocalDate();

$player = getUserProfile($pdo, $userId, $today);

$badgesStmt = $pdo->prepare(
    'SELECT b.id, b.badge_name, b.description, b.icon, b.requirement_type, b.requirement_value,
            ub.unlocked_at
     FROM badges b
     LEFT JOIN user_badges ub ON ub.badge_id = b.id AND ub.user_id = :uid
     ORDER BY (ub.unlocked_at IS NOT NULL) DESC, b.id ASC'
);
$badgesStmt->execute([':uid' => $userId]);
$badges = $badgesStmt->fetchAll();

$titlesStmt = $pdo->prepare(
    'SELECT t.id, t.title_name, t.description, t.requirement_type, t.requirement_value,
            ut.earned_at
     FROM titles t
     LEFT JOIN user_titles ut ON ut.title_id = t.id AND ut.user_id = :uid
     ORDER BY (ut.earned_at IS NOT NULL) DESC, t.requirement_value ASC'
);
$titlesStmt->execute([':uid' => $userId]);
$titles = $titlesStmt->fetchAll();

$unlockedBadgeCount = count(array_filter($badges, static fn(array $b): bool => !empty($b['unlocked_at'])));
$totalBadgeCount = count($badges);
$badgePercent = $totalBadgeCount > 0 ? (int)round(($unlockedBadgeCount / $totalBadgeCount) * 100) : 0;

$formatRequirement = static function (string $type, int $value): string {
    return match ($type) {
        'total_completions' => "Complete {$value} quest" . ($value === 1 ? '' : 's'),
        'level'             => "Reach Level {$value}",
        'streak'            => "Maintain a {$value}-day streak",
        'total_xp'          => 'Earn ' . number_format($value) . ' Total XP',
        default             => "Requirement: {$value}",
    };
};

$pageTitle = 'Achievements & Titles — Gamified Habit Tracker';
$isAppPage = true;
$activeNav = 'achievements';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
    <div>
        <span class="system-brackets">[ TROPHY VAULT ]</span>
        <h1>Achievements &amp; Titles</h1>
        <p class="page-subtitle">Unlock System badges and Hunter titles automatically as your level, streak, and completions rise.</p>
    </div>
</div>

<section class="glass-panel quest-summary-banner">
    <div class="quest-summary-stats">
        <div>
            <span class="kpi-label">BADGES UNLOCKED</span>
            <div class="kpi-value text-cyan"><?= $unlockedBadgeCount ?> / <?= $totalBadgeCount ?></div>
        </div>
        <div>
            <span class="kpi-label">COMPLETION RATE</span>
            <div class="kpi-value text-violet"><?= $badgePercent ?>%</div>
        </div>
        <div>
            <span class="kpi-label">EARNED TITLES</span>
            <div class="kpi-value text-emerald"><?= count(array_filter($titles, static fn(array $t): bool => !empty($t['earned_at']))) ?> / <?= count($titles) ?></div>
        </div>
        <div>
            <span class="kpi-label">ACTIVE TITLE</span>
            <div class="kpi-value" style="font-size: 1.1rem;"><?= e($player['active_title']) ?></div>
        </div>
    </div>
    <div class="xp-bar-track xp-bar-lg">
        <div class="xp-bar-fill" style="width: <?= $badgePercent ?>%;"></div>
    </div>
</section>

<section class="mt-section">
    <div class="section-subhead">
        <span class="system-brackets">[ HUNTER BADGES ]</span>
        <h2>Locked &amp; Unlocked Badges</h2>
    </div>
    <div class="achievements-grid">
        <?php foreach ($badges as $badge): ?>
            <?php $isUnlocked = !empty($badge['unlocked_at']); ?>
            <article class="glass-panel achievement-card <?= $isUnlocked ? 'unlocked' : 'locked' ?>">
                <div class="achievement-icon">
                    <?= renderBadgeIcon($badge['icon']) ?>
                </div>
                <div class="achievement-body">
                    <div class="achievement-top">
                        <h3><?= e($badge['badge_name']) ?></h3>
                        <span class="status-badge <?= $isUnlocked ? 'badge-done' : 'badge-muted' ?>">
                            <?= $isUnlocked ? 'UNLOCKED' : 'LOCKED' ?>
                        </span>
                    </div>
                    <p><?= e($badge['description']) ?></p>
                    <div class="achievement-req">
                        <span>Condition: <?= e($formatRequirement($badge['requirement_type'], (int)$badge['requirement_value'])) ?></span>
                        <?php if ($isUnlocked): ?>
                            <span class="text-cyan">Unlocked <?= e(date('M j, Y', strtotime($badge['unlocked_at']))) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="mt-section">
    <div class="section-subhead">
        <span class="system-brackets">[ SYSTEM TITLES ]</span>
        <h2>RPG Titles</h2>
    </div>
    <div class="achievements-grid">
        <?php foreach ($titles as $title): ?>
            <?php $isEarned = !empty($title['earned_at']); ?>
            <article class="glass-panel achievement-card <?= $isEarned ? 'unlocked' : 'locked' ?>">
                <div class="achievement-icon">
                    <?= renderBadgeIcon('crown') ?>
                </div>
                <div class="achievement-body">
                    <div class="achievement-top">
                        <h3><?= e($title['title_name']) ?></h3>
                        <span class="status-badge <?= $isEarned ? 'badge-done' : 'badge-muted' ?>">
                            <?= $isEarned ? 'EARNED' : 'LOCKED' ?>
                        </span>
                    </div>
                    <p><?= e($title['description']) ?></p>
                    <div class="achievement-req">
                        <span>Condition: <?= e($formatRequirement($title['requirement_type'], (int)$title['requirement_value'])) ?></span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
