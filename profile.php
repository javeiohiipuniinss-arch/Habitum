<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$userId = requireAuth();
$pdo = getDBConnection();
$today = getUserLocalDate();

$player = getUserProfile($pdo, $userId, $today);
$classes = $pdo->query('SELECT id, class_name FROM classes ORDER BY id ASC')->fetchAll();
$avatars = getAvailableAvatars();
$streakHistory = getStreakHistory($pdo, $userId, $today, 14);

$badgeStmt = $pdo->prepare(
    'SELECT b.badge_name, b.description, b.icon, ub.unlocked_at
     FROM user_badges ub
     INNER JOIN badges b ON b.id = ub.badge_id
     WHERE ub.user_id = :uid
     ORDER BY ub.unlocked_at DESC'
);
$badgeStmt->execute([':uid' => $userId]);
$unlockedBadges = $badgeStmt->fetchAll();

$titleStmt = $pdo->prepare(
    'SELECT t.title_name, t.description, ut.earned_at
     FROM user_titles ut
     INNER JOIN titles t ON t.id = ut.title_id
     WHERE ut.user_id = :uid
     ORDER BY t.requirement_value DESC, ut.earned_at DESC'
);
$titleStmt->execute([':uid' => $userId]);
$earnedTitles = $titleStmt->fetchAll();

$txStmt = $pdo->prepare(
    'SELECT xp_amount, reason, created_at
     FROM xp_transactions
     WHERE user_id = :uid
     ORDER BY created_at DESC, id DESC
     LIMIT 8'
);
$txStmt->execute([':uid' => $userId]);
$xpHistory = $txStmt->fetchAll();

$pageTitle = 'Hunter Profile — Gamified Habit Tracker';
$isAppPage = true;
$activeNav = 'profile';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
    <div>
        <span class="system-brackets">[ HUNTER DOSSIER ]</span>
        <h1>Hunter Profile</h1>
        <p class="page-subtitle">Personal statistics, unlocked badges, earned titles, and identity customization.</p>
    </div>
    <div class="page-header-actions">
        <a href="settings.php" class="btn btn-outline">Security &amp; Settings</a>
    </div>
</div>

<!-- Profile Hero Card -->
<section class="glass-panel profile-hero">
    <div class="profile-hero-left">
        <img src="<?= e($player['avatar']) ?>" alt="<?= e($player['username']) ?>" class="profile-avatar-lg" id="profile-avatar-preview">
        <div>
            <div class="status-name-row">
                <h2 id="profile-display-name"><?= e($player['username']) ?></h2>
                <span class="rank-pill <?= e($player['rank_badge_class']) ?>"><?= e($player['rank_label']) ?></span>
            </div>
            <p class="muted-text" id="profile-display-email"><?= e($player['email']) ?></p>
            <div class="status-meta-row">
                <span class="class-chip" id="profile-display-class">
                    <img src="<?= e($player['class_image']) ?>" alt="<?= e($player['class_name']) ?>">
                    <?= e($player['class_name']) ?>
                </span>
                <span class="meta-divider">•</span>
                <span>Title: <strong class="text-cyan"><?= e($player['active_title']) ?></strong></span>
            </div>
        </div>
    </div>

    <div class="profile-stat-grid">
        <div class="stat-pill">
            <span class="stat-pill-label">LEVEL</span>
            <span class="stat-pill-value"><?= (int)$player['level'] ?></span>
        </div>
        <div class="stat-pill">
            <span class="stat-pill-label">TOTAL XP</span>
            <span class="stat-pill-value text-cyan"><?= number_format((int)$player['total_xp']) ?></span>
        </div>
        <div class="stat-pill">
            <span class="stat-pill-label">CURRENT STREAK</span>
            <span class="stat-pill-value text-amber"><?= (int)$player['current_streak'] ?>d</span>
        </div>
        <div class="stat-pill">
            <span class="stat-pill-label">LONGEST STREAK</span>
            <span class="stat-pill-value"><?= (int)$player['longest_streak'] ?>d</span>
        </div>
        <div class="stat-pill">
            <span class="stat-pill-label">COMPLETED QUESTS</span>
            <span class="stat-pill-value text-emerald"><?= (int)$player['total_completions'] ?></span>
        </div>
        <div class="stat-pill">
            <span class="stat-pill-label">REALM RANK</span>
            <span class="stat-pill-value">#<?= (int)$player['leaderboard_position'] ?></span>
        </div>
    </div>
</section>

<div class="profile-grid">
    <!-- Edit Profile Information -->
    <section class="glass-panel dashboard-panel">
        <div class="panel-header">
            <div>
                <span class="system-brackets">[ UPDATE DOSSIER ]</span>
                <h3>Update Profile Information</h3>
            </div>
        </div>

        <form id="profile-update-form" class="stacked-form">
            <div class="form-group">
                <label for="prof-username">Username</label>
                <input type="text" id="prof-username" name="username" value="<?= e($player['username']) ?>" required minlength="3" maxlength="30">
            </div>

            <div class="form-group">
                <label for="prof-email">Email</label>
                <input type="email" id="prof-email" name="email" value="<?= e($player['email']) ?>" required maxlength="100">
            </div>

            <div class="form-group">
                <label for="prof-class">RPG Class</label>
                <select id="prof-class" name="class_id">
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= (int)$cls['id'] ?>" <?= (int)$cls['id'] === (int)$player['class_id'] ? 'selected' : '' ?>>
                            <?= e($cls['class_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Select Hunter Avatar</label>
                <div class="avatar-picker-grid">
                    <?php foreach ($avatars as $path => $label): ?>
                        <label class="avatar-option">
                            <input type="radio" name="avatar" value="<?= e($path) ?>" <?= $player['avatar'] === $path ? 'checked' : '' ?>>
                            <div class="avatar-option-card" title="<?= e($label) ?>">
                                <img src="<?= e($path) ?>" alt="<?= e($label) ?>">
                                <span><?= e($label) ?></span>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Save Profile Changes</button>
        </form>
    </section>

    <!-- Titles, Badges, Streak History & XP Log -->
    <div class="dashboard-side-stack">
        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ EARNED TITLES ]</span>
                    <h3>Hunter Titles (<?= count($earnedTitles) ?>)</h3>
                </div>
            </div>
            <div class="titles-chip-list">
                <?php foreach ($earnedTitles as $t): ?>
                    <div class="title-badge-card">
                        <strong><?= e($t['title_name']) ?></strong>
                        <span><?= e($t['description']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ UNLOCKED BADGES ]</span>
                    <h3>Achievements (<?= count($unlockedBadges) ?>)</h3>
                </div>
                <a href="achievements.php" class="inline-link">View All →</a>
            </div>
            <?php if (empty($unlockedBadges)): ?>
                <p class="muted-text">No badges unlocked yet. Complete daily quests to earn your first badge.</p>
            <?php else: ?>
                <div class="recent-badges-list">
                    <?php foreach ($unlockedBadges as $badge): ?>
                        <div class="mini-badge-item">
                            <span class="mini-badge-icon"><?= renderBadgeIcon($badge['icon']) ?></span>
                            <div>
                                <div class="mini-badge-name"><?= e($badge['badge_name']) ?></div>
                                <div class="mini-badge-desc"><?= e($badge['description']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ STREAK TELEMETRY ]</span>
                    <h3>14-Day Streak History</h3>
                </div>
            </div>
            <div class="streak-history-grid">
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
                    <span class="system-brackets">[ XP LEDGER ]</span>
                    <h3>Recent XP Transactions</h3>
                </div>
            </div>
            <?php if (empty($xpHistory)): ?>
                <p class="muted-text">No XP earned yet.</p>
            <?php else: ?>
                <div class="xp-ledger-list">
                    <?php foreach ($xpHistory as $tx): ?>
                        <div class="xp-ledger-row">
                            <span><?= e($tx['reason']) ?></span>
                            <strong class="text-cyan">+<?= (int)$tx['xp_amount'] ?> XP</strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
