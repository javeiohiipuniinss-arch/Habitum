<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$userId = requireAuth();
$pdo = getDBConnection();
$today = getUserLocalDate();

$player = getUserProfile($pdo, $userId, $today);
$quests = syncDailyQuests($pdo, $userId, $today);
$weeklyActivity = getWeeklyActivity($pdo, $userId, $today);
$streakHistory = getStreakHistory($pdo, $userId, $today, 14);

$totalQuests = count($quests);
$completedQuests = count(array_filter($quests, static fn(array $q): bool => $q['status'] === 'completed'));
$remainingQuests = max(0, $totalQuests - $completedQuests);
$dailyPercent = $totalQuests > 0 ? (int)round(($completedQuests / $totalQuests) * 100) : 0;

$achStmt = $pdo->prepare(
    'SELECT b.badge_name, b.description, b.icon, ub.unlocked_at
     FROM user_badges ub
     INNER JOIN badges b ON b.id = ub.badge_id
     WHERE ub.user_id = :uid
     ORDER BY ub.unlocked_at DESC
     LIMIT 4'
);
$achStmt->execute([':uid' => $userId]);
$recentAchievements = $achStmt->fetchAll();

$maxWeeklyXp = 30;
foreach ($weeklyActivity as $day) {
    if ($day['xp'] > $maxWeeklyXp) {
        $maxWeeklyXp = $day['xp'];
    }
}

$pageTitle = 'Status Window — Gamified Habit Tracker';
$isAppPage = true;
$activeNav = 'dashboard';
$pageScripts = ['assets/js/dashboard.js'];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
    <div>
        <span class="system-brackets">[ STATUS WINDOW ]</span>
        <h1>Hunter Status &amp; Daily Quests</h1>
        <p class="page-subtitle">Local System Date: <strong><?= e($today) ?></strong> • Title: <span class="text-cyan"><?= e($player['active_title']) ?></span></p>
    </div>
    <div class="page-header-actions">
        <a href="habits.php" class="btn btn-outline">+ Forge Habit</a>
        <a href="quests.php" class="btn btn-primary">Quest Board</a>
    </div>
</div>

<!-- Player Status Window -->
<section class="glass-panel status-window">
    <div class="status-window-top">
        <div class="status-identity">
            <div class="avatar-frame">
                <img src="<?= e($player['avatar']) ?>" alt="<?= e($player['username']) ?>">
                <span class="level-orb" data-sync="level"><?= (int)$player['level'] ?></span>
            </div>
            <div>
                <div class="status-name-row">
                    <h2><?= e($player['username']) ?></h2>
                    <span class="rank-pill <?= e($player['rank_badge_class']) ?>" data-sync="rank-label"><?= e($player['rank_label']) ?></span>
                </div>
                <div class="status-meta-row">
                    <span class="class-chip">
                        <img src="<?= e($player['class_image']) ?>" alt="<?= e($player['class_name']) ?>">
                        <?= e($player['class_name']) ?> Class
                    </span>
                    <span class="meta-divider">•</span>
                    <span>Realm Rank <strong>#<?= (int)$player['leaderboard_position'] ?></strong></span>
                    <span class="meta-divider">•</span>
                    <span>Total Clears <strong data-sync="total-completions"><?= (int)$player['total_completions'] ?></strong></span>
                </div>
            </div>
        </div>

        <div class="status-stat-pills">
            <div class="stat-pill">
                <span class="stat-pill-label">TOTAL XP</span>
                <span class="stat-pill-value text-cyan" data-sync="total-xp"><?= number_format((int)$player['total_xp']) ?></span>
            </div>
            <div class="stat-pill">
                <span class="stat-pill-label">CURRENT STREAK</span>
                <span class="stat-pill-value text-amber"><span data-sync="current-streak"><?= (int)$player['current_streak'] ?></span>d</span>
            </div>
            <div class="stat-pill">
                <span class="stat-pill-label">LONGEST STREAK</span>
                <span class="stat-pill-value"><span data-sync="longest-streak"><?= (int)$player['longest_streak'] ?></span>d</span>
            </div>
        </div>
    </div>

    <div class="xp-progression-box">
        <div class="xp-header-row">
            <div>
                <span class="xp-level-tag">Level <strong data-sync="level"><?= (int)$player['level'] ?></strong></span>
                <span class="xp-detail-text">
                    XP: <strong data-sync="current-level-xp"><?= number_format((int)$player['current_level_xp']) ?></strong>
                    / <strong data-sync="xp-required"><?= number_format((int)$player['xp_required_for_next']) ?></strong>
                </span>
            </div>
            <span class="xp-percent-tag">Progress: <strong data-sync="progress-percent"><?= (int)$player['progress_percent'] ?>%</strong></span>
        </div>
        <div class="xp-bar-track xp-bar-lg">
            <div class="xp-bar-fill" data-sync="xp-bar" style="width: <?= (int)$player['progress_percent'] ?>%;"></div>
        </div>
        <div class="xp-subnote">
            <span data-sync="xp-to-next"><?= number_format((int)$player['xp_to_next_level']) ?></span> XP needed to reach Level <span data-sync="next-level"><?= (int)$player['level'] + 1 ?></span>
        </div>
    </div>
</section>

<!-- Daily Metrics Overview -->
<section class="kpi-grid">
    <div class="glass-panel kpi-card">
        <div class="kpi-label">DAILY PROGRESS</div>
        <div class="kpi-value text-cyan" data-sync="daily-percent"><?= $dailyPercent ?>%</div>
        <div class="xp-bar-track xp-bar-sm">
            <div class="xp-bar-fill" data-sync="daily-bar" style="width: <?= $dailyPercent ?>%;"></div>
        </div>
    </div>
    <div class="glass-panel kpi-card">
        <div class="kpi-label">COMPLETED QUESTS</div>
        <div class="kpi-value text-emerald" data-sync="completed-quests"><?= $completedQuests ?></div>
        <div class="kpi-sub">Cleared today</div>
    </div>
    <div class="glass-panel kpi-card">
        <div class="kpi-label">REMAINING QUESTS</div>
        <div class="kpi-value" data-sync="remaining-quests"><?= $remainingQuests ?></div>
        <div class="kpi-sub">Pending today</div>
    </div>
    <div class="glass-panel kpi-card">
        <div class="kpi-label">BADGES UNLOCKED</div>
        <div class="kpi-value text-violet" data-sync="badges-count"><?= (int)$player['unlocked_badges_count'] ?></div>
        <div class="kpi-sub"><a href="achievements.php" class="inline-link">View trophy vault →</a></div>
    </div>
</section>

<div class="dashboard-main-grid">
    <!-- Daily Quest Overview -->
    <section class="glass-panel dashboard-panel">
        <div class="panel-header">
            <div>
                <span class="system-brackets">[ DAILY QUESTS ]</span>
                <h3>Today's Assigned Habits</h3>
            </div>
            <a href="quests.php" class="btn btn-ghost btn-sm">Full Board →</a>
        </div>

        <div id="dashboard-quests-list" class="quest-cards-list">
            <?php if (empty($quests)): ?>
                <div class="empty-state">
                    <p>No active habits assigned for today.</p>
                    <a href="habits.php" class="btn btn-primary btn-sm">Create Your First Habit</a>
                </div>
            <?php else: ?>
                <?php foreach ($quests as $quest): ?>
                    <?php $isDone = $quest['status'] === 'completed'; ?>
                    <article class="quest-card <?= $isDone ? 'quest-done' : '' ?>" data-habit-id="<?= (int)$quest['habit_id'] ?>">
                        <div class="quest-card-body">
                            <div class="quest-title-row">
                                <h4><?= e($quest['habit_name']) ?></h4>
                                <span class="freq-tag"><?= e(strtoupper($quest['frequency'])) ?></span>
                            </div>
                            <p class="quest-desc"><?= e($quest['description']) ?></p>
                            <div class="quest-meta-row">
                                <span class="xp-chip">+<?= (int)$quest['xp_reward'] ?> XP</span>
                                <span class="status-badge <?= $isDone ? 'badge-done' : 'badge-pending' ?>">
                                    <?= $isDone ? 'CLEARED' : 'PENDING' ?>
                                </span>
                            </div>
                        </div>
                        <div class="quest-card-action">
                            <button
                                type="button"
                                class="btn <?= $isDone ? 'btn-completed' : 'btn-primary' ?> js-complete-quest"
                                data-habit-id="<?= (int)$quest['habit_id'] ?>"
                                <?= $isDone ? 'disabled' : '' ?>
                            >
                                <?= $isDone ? '✓ Completed' : 'Complete Quest' ?>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Right Column: Weekly Activity + Streak History + Recent Achievements + Quick Nav -->
    <div class="dashboard-side-stack">
        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ 7-DAY TELEMETRY ]</span>
                    <h3>Weekly Activity Overview</h3>
                </div>
            </div>
            <div id="weekly-activity-chart" class="weekly-chart">
                <?php foreach ($weeklyActivity as $day): ?>
                    <?php $barHeight = $day['xp'] > 0 ? max(12, (int)round(($day['xp'] / $maxWeeklyXp) * 100)) : 4; ?>
                    <div class="weekly-bar-col <?= $day['is_today'] ? 'is-today' : '' ?>" title="<?= e($day['short_date'] . ': ' . $day['completions'] . ' quests, ' . $day['xp'] . ' XP') ?>">
                        <span class="bar-xp"><?= $day['xp'] > 0 ? '+' . (int)$day['xp'] : '0' ?></span>
                        <div class="bar-track">
                            <div class="bar-fill <?= $day['completions'] > 0 ? 'has-data' : '' ?>" style="height: <?= $barHeight ?>%;"></div>
                        </div>
                        <span class="bar-day"><?= e($day['day_label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ STREAK HISTORY ]</span>
                    <h3>Last 14 Days</h3>
                </div>
                <span class="streak-summary-tag">Best: <strong data-sync="longest-streak"><?= (int)$player['longest_streak'] ?></strong>d</span>
            </div>
            <div id="streak-history-strip" class="streak-history-grid">
                <?php foreach ($streakHistory as $entry): ?>
                    <div class="streak-cell <?= $entry['active'] ? 'active' : '' ?> <?= $entry['is_today'] ? 'today' : '' ?>"
                         title="<?= e($entry['label'] . ': ' . $entry['completions'] . ' quest(s)') ?>">
                        <span class="streak-day-letter"><?= e(substr($entry['day'], 0, 1)) ?></span>
                        <span class="streak-dot"></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ RECENT UNLOCKS ]</span>
                    <h3>Recent Achievements</h3>
                </div>
                <a href="achievements.php" class="inline-link">All Badges →</a>
            </div>
            <div id="recent-achievements-list" class="recent-badges-list">
                <?php if (empty($recentAchievements)): ?>
                    <p class="muted-text">Complete your first quest to unlock your initial Hunter badge.</p>
                <?php else: ?>
                    <?php foreach ($recentAchievements as $badge): ?>
                        <div class="mini-badge-item">
                            <span class="mini-badge-icon"><?= renderBadgeIcon($badge['icon']) ?></span>
                            <div>
                                <div class="mini-badge-name"><?= e($badge['badge_name']) ?></div>
                                <div class="mini-badge-desc"><?= e($badge['description']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ QUICK PORTALS ]</span>
                    <h3>Navigation</h3>
                </div>
            </div>
            <div class="quick-nav-grid">
                <a href="habits.php" class="quick-nav-tile">Manage Habits</a>
                <a href="quests.php" class="quick-nav-tile">Daily Quests</a>
                <a href="leaderboard.php" class="quick-nav-tile">Realm Rankings</a>
                <a href="profile.php" class="quick-nav-tile">Hunter Profile</a>
            </div>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
