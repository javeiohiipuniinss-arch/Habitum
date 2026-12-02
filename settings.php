<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$userId = requireAuth();
$pdo = getDBConnection();
$today = getUserLocalDate();

$player = getUserProfile($pdo, $userId, $today);
$avatars = getAvailableAvatars();
$classes = $pdo->query('SELECT id, class_name FROM classes ORDER BY id ASC')->fetchAll();

$pageTitle = 'System Settings — Gamified Habit Tracker';
$isAppPage = true;
$activeNav = 'settings';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
    <div>
        <span class="system-brackets">[ SYSTEM CONFIGURATION ]</span>
        <h1>Account &amp; Hunter Settings</h1>
        <p class="page-subtitle">Manage your username, email, avatar, RPG class, password, or disconnect from the System.</p>
    </div>
</div>

<div class="settings-grid">
    <!-- Account & Avatar Settings -->
    <section class="glass-panel dashboard-panel">
        <div class="panel-header">
            <div>
                <span class="system-brackets">[ IDENTITY &amp; AVATAR ]</span>
                <h3>Username, Email &amp; Avatar</h3>
            </div>
        </div>

        <form id="settings-account-form" class="stacked-form">
            <div class="form-group">
                <label for="set-username">Username</label>
                <input type="text" id="set-username" name="username" value="<?= e($player['username']) ?>" required minlength="3" maxlength="30">
            </div>

            <div class="form-group">
                <label for="set-email">Email Address</label>
                <input type="email" id="set-email" name="email" value="<?= e($player['email']) ?>" required maxlength="100">
            </div>

            <div class="form-group">
                <label for="set-class">RPG Class</label>
                <select id="set-class" name="class_id">
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= (int)$cls['id'] ?>" <?= (int)$cls['id'] === (int)$player['class_id'] ? 'selected' : '' ?>>
                            <?= e($cls['class_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Update Avatar</label>
                <div class="avatar-picker-grid">
                    <?php foreach ($avatars as $path => $label): ?>
                        <label class="avatar-option">
                            <input type="radio" name="avatar" value="<?= e($path) ?>" <?= $player['avatar'] === $path ? 'checked' : '' ?>>
                            <div class="avatar-option-card">
                                <img src="<?= e($path) ?>" alt="<?= e($label) ?>">
                                <span><?= e($label) ?></span>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Update Account &amp; Avatar</button>
        </form>
    </section>

    <div class="dashboard-side-stack">
        <!-- Change Password -->
        <section class="glass-panel dashboard-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ SECURITY ]</span>
                    <h3>Change Password</h3>
                </div>
            </div>

            <form id="settings-password-form" class="stacked-form">
                <div class="form-group">
                    <label for="current-password">Current Password</label>
                    <input type="password" id="current-password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="new-password">New Password</label>
                    <input type="password" id="new-password" name="new_password" required minlength="8" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="confirm-new-password">Confirm New Password</label>
                    <input type="password" id="confirm-new-password" name="confirm_password" required minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-outline">Update Password</button>
            </form>
        </section>

        <!-- Logout Section -->
        <section class="glass-panel dashboard-panel danger-panel">
            <div class="panel-header">
                <div>
                    <span class="system-brackets">[ SESSION CONTROL ]</span>
                    <h3>Disconnect Session</h3>
                </div>
            </div>
            <p class="muted-text" style="margin-bottom: 1rem;">
                End your current authenticated PHP session safely. All your XP, streaks, habits, and unlocked badges remain persisted in MySQL.
            </p>
            <form action="logout.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                <button type="submit" class="btn btn-outline-danger btn-block">Logout from System</button>
            </form>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
