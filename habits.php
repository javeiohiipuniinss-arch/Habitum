<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$userId = requireAuth();
$pdo = getDBConnection();
$today = getUserLocalDate();

$player = getUserProfile($pdo, $userId, $today);
$habits = getUserHabitsWithStatus($pdo, $userId, $today);

$pageTitle = 'Habit Management — Gamified Habit Tracker';
$isAppPage = true;
$activeNav = 'habits';
$pageScripts = ['assets/js/habits.js'];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
    <div>
        <span class="system-brackets">[ HABIT FORGE ]</span>
        <h1>Habit Management</h1>
        <p class="page-subtitle">Create custom daily or weekly habits, calibrate XP rewards, and execute completions.</p>
    </div>
    <div class="page-header-actions">
        <a href="quests.php" class="btn btn-outline">View Daily Quests</a>
    </div>
</div>

<div class="habits-layout">
    <!-- Add Custom Habit Panel -->
    <section class="glass-panel habit-form-panel">
        <div class="panel-header">
            <div>
                <span class="system-brackets">[ NEW QUEST ]</span>
                <h3>Forge Custom Habit</h3>
            </div>
        </div>

        <form id="add-habit-form" class="stacked-form">
            <div class="form-group">
                <label for="habit-name">Habit Name</label>
                <input type="text" id="habit-name" name="habit_name" required minlength="2" maxlength="100" placeholder="e.g. Read for 30 minutes">
            </div>

            <div class="form-group">
                <label for="habit-desc">Description</label>
                <textarea id="habit-desc" name="description" rows="3" maxlength="500" placeholder="Define clear completion criteria..."></textarea>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="habit-xp">XP Reward (5–500)</label>
                    <input type="number" id="habit-xp" name="xp_reward" min="5" max="500" value="20" required>
                </div>
                <div class="form-group">
                    <label for="habit-freq">Frequency</label>
                    <select id="habit-freq" name="frequency">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">+ Create Habit</button>
        </form>
    </section>

    <!-- Habits List -->
    <section class="glass-panel habits-list-panel">
        <div class="panel-header">
            <div>
                <span class="system-brackets">[ ACTIVE &amp; ARCHIVED ]</span>
                <h3>Your Habits (<span id="habits-count"><?= count($habits) ?></span>)</h3>
            </div>
        </div>

        <div id="habits-list" class="habits-grid">
            <?php if (empty($habits)): ?>
                <div class="empty-state">
                    <p>You have no habits yet. Forge your first habit on the left.</p>
                </div>
            <?php else: ?>
                <?php foreach ($habits as $habit): ?>
                    <?php
                        $isWeeklyDone = $habit['frequency'] === 'weekly' && $habit['completed_this_week'];
                        $isDone = $habit['completed_today'] || $isWeeklyDone;
                    ?>
                    <article class="habit-card <?= !$habit['is_active'] ? 'habit-inactive' : '' ?> <?= $isDone ? 'quest-done' : '' ?>"
                             data-habit-id="<?= $habit['id'] ?>"
                             data-habit-name="<?= e($habit['habit_name']) ?>"
                             data-description="<?= e($habit['description'] ?? '') ?>"
                             data-xp="<?= $habit['xp_reward'] ?>"
                             data-frequency="<?= e($habit['frequency']) ?>"
                             data-active="<?= $habit['is_active'] ? '1' : '0' ?>">
                        <div class="habit-card-top">
                            <div>
                                <div class="quest-title-row">
                                    <h4><?= e($habit['habit_name']) ?></h4>
                                    <span class="freq-tag"><?= e(strtoupper($habit['frequency'])) ?></span>
                                    <?php if (!$habit['is_active']): ?>
                                        <span class="status-badge badge-muted">PAUSED</span>
                                    <?php endif; ?>
                                </div>
                                <p class="quest-desc"><?= e($habit['description'] ?: 'No description provided.') ?></p>
                            </div>
                            <span class="xp-chip">+<?= $habit['xp_reward'] ?> XP</span>
                        </div>

                        <div class="habit-card-meta">
                            <span>Total Clears: <strong><?= $habit['total_clears'] ?></strong></span>
                            <span>
                                <?php if ($habit['completed_today']): ?>
                                    <span class="text-emerald">Completed today</span>
                                <?php elseif ($isWeeklyDone): ?>
                                    <span class="text-emerald">Completed this week</span>
                                <?php elseif ($habit['is_active']): ?>
                                    <span class="text-amber">Ready for execution</span>
                                <?php else: ?>
                                    <span class="muted-text">Inactive</span>
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="habit-card-actions">
                            <button
                                type="button"
                                class="btn btn-sm <?= $isDone ? 'btn-completed' : 'btn-primary' ?> js-complete-habit"
                                data-habit-id="<?= $habit['id'] ?>"
                                <?= ($isDone || !$habit['is_active']) ? 'disabled' : '' ?>
                            >
                                <?= $isDone ? '✓ Completed' : 'Complete' ?>
                            </button>
                            <button type="button" class="btn btn-sm btn-ghost js-edit-habit">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline js-toggle-habit">
                                <?= $habit['is_active'] ? 'Deactivate' : 'Activate' ?>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger js-delete-habit">Delete</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Edit Habit Modal -->
<div id="edit-habit-modal" class="system-modal" hidden role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="system-modal-backdrop" data-close-edit-modal></div>
    <div class="system-modal-card glass-panel">
        <div class="system-modal-badge">MODIFY QUEST</div>
        <h2 id="edit-modal-title" class="system-modal-title">Edit Habit</h2>
        <form id="edit-habit-form" class="stacked-form">
            <input type="hidden" id="edit-habit-id" name="habit_id">
            <div class="form-group">
                <label for="edit-habit-name">Habit Name</label>
                <input type="text" id="edit-habit-name" name="habit_name" required minlength="2" maxlength="100">
            </div>
            <div class="form-group">
                <label for="edit-habit-desc">Description</label>
                <textarea id="edit-habit-desc" name="description" rows="3" maxlength="500"></textarea>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="edit-habit-xp">XP Reward</label>
                    <input type="number" id="edit-habit-xp" name="xp_reward" min="5" max="500" required>
                </div>
                <div class="form-group">
                    <label for="edit-habit-freq">Frequency</label>
                    <select id="edit-habit-freq" name="frequency">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                    </select>
                </div>
            </div>
            <div class="system-modal-actions">
                <button type="button" class="btn btn-ghost" data-close-edit-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
