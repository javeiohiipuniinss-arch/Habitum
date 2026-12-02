<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$userId = requireAuth();
$pdo = getDBConnection();
$today = getUserLocalDate();

$player = getUserProfile($pdo, $userId, $today);
$quests = syncDailyQuests($pdo, $userId, $today);

$pendingQuests = array_values(array_filter($quests, static fn(array $q): bool => $q['status'] === 'pending'));
$completedQuests = array_values(array_filter($quests, static fn(array $q): bool => $q['status'] === 'completed'));

$totalCount = count($quests);
$doneCount = count($completedQuests);
$completionPct = $totalCount > 0 ? (int)round(($doneCount / $totalCount) * 100) : 0;

$questPresets = [
    ['name' => 'Wake up early', 'desc' => 'Rise before 06:30 AM and begin your morning ritual.', 'xp' => 20],
    ['name' => 'Exercise for 30 minutes', 'desc' => 'Push your physical limits with 30 minutes of focused training.', 'xp' => 30],
    ['name' => 'Drink 2 litres of water', 'desc' => 'Maintain peak hydration across the day.', 'xp' => 10],
    ['name' => 'Read for 30 minutes', 'desc' => 'Sharpen intellect and wisdom with 30 minutes of reading.', 'xp' => 25],
    ['name' => 'Sleep for 7–8 hours', 'desc' => 'Recover full stamina through quality overnight sleep.', 'xp' => 20],
];

$pageTitle = 'Daily Quests — Gamified Habit Tracker';
$isAppPage = true;
$activeNav = 'quests';
$pageScripts = ['assets/js/dashboard.js'];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
    <div>
        <span class="system-brackets">[ DAILY QUEST BOARD ]</span>
        <h1>Daily Quests — <?= e($today) ?></h1>
        <p class="page-subtitle">Quests are generated automatically from your active habits. Clear them to gain XP and extend your streak.</p>
    </div>
    <div class="page-header-actions">
        <a href="habits.php" class="btn btn-outline">Manage Habits</a>
    </div>
</div>

<!-- Quest Completion Progress Banner -->
<section class="glass-panel quest-summary-banner">
    <div class="quest-summary-stats">
        <div>
            <span class="kpi-label">QUEST COMPLETION</span>
            <div class="kpi-value text-cyan" data-sync="daily-percent"><?= $completionPct ?>%</div>
        </div>
        <div>
            <span class="kpi-label">PENDING</span>
            <div class="kpi-value text-amber" data-sync="remaining-quests"><?= count($pendingQuests) ?></div>
        </div>
        <div>
            <span class="kpi-label">COMPLETED</span>
            <div class="kpi-value text-emerald" data-sync="completed-quests"><?= $doneCount ?></div>
        </div>
        <div>
            <span class="kpi-label">TOTAL ASSIGNED</span>
            <div class="kpi-value"><?= $totalCount ?></div>
        </div>
    </div>
    <div class="xp-bar-track xp-bar-lg">
        <div class="xp-bar-fill" data-sync="daily-bar" style="width: <?= $completionPct ?>%;"></div>
    </div>
</section>

<div class="quests-columns">
    <!-- Pending Quests -->
    <section class="glass-panel dashboard-panel">
        <div class="panel-header">
            <div>
                <span class="system-brackets">[ IN PROGRESS ]</span>
                <h3>Pending Quests (<span id="pending-count"><?= count($pendingQuests) ?></span>)</h3>
            </div>
        </div>
        <div id="pending-quests-list" class="quest-cards-list">
            <?php if (empty($pendingQuests)): ?>
                <div class="empty-state">
                    <p><?= $totalCount > 0 ? 'All daily quests have been cleared! Outstanding discipline.' : 'No active habits assigned.' ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($pendingQuests as $quest): ?>
                    <article class="quest-card" data-habit-id="<?= (int)$quest['habit_id'] ?>">
                        <div class="quest-card-body">
                            <div class="quest-title-row">
                                <h4><?= e($quest['habit_name']) ?></h4>
                                <span class="freq-tag"><?= e(strtoupper($quest['frequency'])) ?></span>
                            </div>
                            <p class="quest-desc"><?= e($quest['description']) ?></p>
                            <div class="quest-meta-row">
                                <span class="xp-chip">+<?= (int)$quest['xp_reward'] ?> XP</span>
                                <span class="status-badge badge-pending">PENDING</span>
                            </div>
                        </div>
                        <div class="quest-card-action">
                            <button type="button" class="btn btn-primary js-complete-quest" data-habit-id="<?= (int)$quest['habit_id'] ?>">
                                Complete Quest
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Completed Quests -->
    <section class="glass-panel dashboard-panel">
        <div class="panel-header">
            <div>
                <span class="system-brackets">[ CLEARED ]</span>
                <h3>Completed Quests (<span id="completed-count"><?= count($completedQuests) ?></span>)</h3>
            </div>
        </div>
        <div id="completed-quests-list" class="quest-cards-list">
            <?php if (empty($completedQuests)): ?>
                <div class="empty-state">
                    <p>No quests cleared yet today. Begin with your first objective!</p>
                </div>
            <?php else: ?>
                <?php foreach ($completedQuests as $quest): ?>
                    <article class="quest-card quest-done" data-habit-id="<?= (int)$quest['habit_id'] ?>">
                        <div class="quest-card-body">
                            <div class="quest-title-row">
                                <h4><?= e($quest['habit_name']) ?></h4>
                                <span class="freq-tag"><?= e(strtoupper($quest['frequency'])) ?></span>
                            </div>
                            <p class="quest-desc"><?= e($quest['description']) ?></p>
                            <div class="quest-meta-row">
                                <span class="xp-chip">+<?= (int)$quest['xp_reward'] ?> XP</span>
                                <span class="status-badge badge-done">CLEARED</span>
                            </div>
                        </div>
                        <div class="quest-card-action">
                            <button type="button" class="btn btn-completed" disabled>✓ Completed</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Recommended Quest Templates -->
<section class="glass-panel dashboard-panel mt-section">
    <div class="panel-header">
        <div>
            <span class="system-brackets">[ QUEST TEMPLATES ]</span>
            <h3>Recommended Hunter Quests</h3>
        </div>
        <span class="muted-text">Add any preset directly to your Habit list</span>
    </div>
    <div class="preset-grid">
        <?php foreach ($questPresets as $preset): ?>
            <div class="preset-card">
                <div>
                    <h4><?= e($preset['name']) ?></h4>
                    <p><?= e($preset['desc']) ?></p>
                </div>
                <div class="preset-footer">
                    <span class="xp-chip">+<?= (int)$preset['xp'] ?> XP</span>
                    <button
                        type="button"
                        class="btn btn-outline btn-sm js-add-preset"
                        data-name="<?= e($preset['name']) ?>"
                        data-desc="<?= e($preset['desc']) ?>"
                        data-xp="<?= (int)$preset['xp'] ?>"
                    >
                        + Add Quest
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
