<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

redirectIfAuthenticated();

$pdo = getDBConnection();
$error = '';
$identifier = '';
$notice = '';

if (isset($_GET['registered'])) {
    $notice = 'Hunter awakening complete! Your E-Rank account and default quests are ready. Sign in to enter the System.';
} elseif (isset($_GET['logged_out'])) {
    $notice = 'You have safely disconnected from the System.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = extractRequestCsrfToken();
    if (!verifyCsrfToken($csrf)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $identifier = trim((string)($_POST['identifier'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            $error = 'Please enter both your email/username and password.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, username, password FROM users WHERE email = :id1 OR username = :id2 LIMIT 1'
            );
            $stmt->execute([
                ':id1' => $identifier,
                ':id2' => $identifier,
            ]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                loginUser((int)$user['id']);
                header('Location: dashboard.php');
                exit;
            }

            $error = 'Invalid Hunter credentials. Please verify your username/email and password.';
        }
    }
}

$pageTitle = 'Hunter Login — Gamified Habit Tracker';
$isAppPage = false;
require __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-container">
        <a href="index.php" class="auth-back-link">← Return to Portal</a>

        <div class="glass-panel auth-card">
            <div class="auth-header">
                <span class="system-brackets">[ SYSTEM AUTHENTICATION ]</span>
                <h1>Continue Your Journey</h1>
                <p>Enter your Hunter credentials to access your Status Window and Daily Quests.</p>
            </div>

            <?php if ($notice !== ''): ?>
                <div class="alert alert-success" role="status"><?= e($notice) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

                <div class="form-group">
                    <label for="identifier">Email or Username</label>
                    <input type="text" id="identifier" name="identifier" value="<?= e($identifier) ?>" required placeholder="Enter email or username" autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Enter the System</button>
            </form>

            <div class="auth-footer">
                New adventurer? <a href="register.php">Begin Your Quest</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
