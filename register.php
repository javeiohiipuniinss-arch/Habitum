<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

redirectIfAuthenticated();

$pdo = getDBConnection();
$classes = $pdo->query('SELECT id, class_name, description, image FROM classes ORDER BY id ASC')->fetchAll();

$errors = [];
$username = '';
$email = '';
$selectedClassId = (int)($classes[0]['id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = extractRequestCsrfToken();
    if (!verifyCsrfToken($csrf)) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        $selectedClassId = (int)($_POST['class_id'] ?? 1);

        if ($username === '' || strlen($username) < 3 || strlen($username) > 30) {
            $errors[] = 'Username must be between 3 and 30 characters.';
        } elseif (!preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
            $errors[] = 'Username may only contain letters, numbers, underscores, dots, and hyphens.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        $validClassIds = array_column($classes, 'id');
        if (!in_array($selectedClassId, array_map('intval', $validClassIds), true)) {
            $selectedClassId = (int)($classes[0]['id'] ?? 1);
        }

        if (empty($errors)) {
            $dupStmt = $pdo->prepare('SELECT username, email FROM users WHERE username = :u OR email = :e LIMIT 1');
            $dupStmt->execute([':u' => $username, ':e' => $email]);
            $existing = $dupStmt->fetch();

            if ($existing) {
                if (strcasecmp($existing['username'], $username) === 0) {
                    $errors[] = 'That Hunter username is already claimed.';
                }
                if (strcasecmp($existing['email'], $email) === 0) {
                    $errors[] = 'That email address is already registered.';
                }
            }
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            try {
                $insertUser = $pdo->prepare(
                    'INSERT INTO users (username, email, password, avatar, class_id, level, total_xp, `rank`)
                     VALUES (:u, :e, :p, :avatar, :cid, 1, 0, "E")'
                );
                $insertUser->execute([
                    ':u'      => $username,
                    ':e'      => $email,
                    ':p'      => $hashedPassword,
                    ':avatar' => 'assets/images/avatars/avatar-1.svg',
                    ':cid'    => $selectedClassId,
                ]);
                $newUserId = (int)$pdo->lastInsertId();

                seedDefaultUserSetup($pdo, $newUserId);

                $pdo->commit();
                header('Location: login.php?registered=1');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Registration failed: ' . $e->getMessage());
                $errors[] = 'System error while creating your Hunter profile. Please try again.';
            }
        }
    }
}

$pageTitle = 'Hunter Registration — Gamified Habit Tracker';
$isAppPage = false;
require __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-container auth-container-wide">
        <a href="index.php" class="auth-back-link">← Return to Portal</a>

        <div class="glass-panel auth-card">
            <div class="auth-header">
                <span class="system-brackets">[ SYSTEM REGISTRATION ]</span>
                <h1>Begin Your Quest</h1>
                <p>Create your Hunter profile, select your starting class, and awaken at E-Rank (Level 1).</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="username">Hunter Username</label>
                        <input type="text" id="username" name="username" value="<?= e($username) ?>" required minlength="3" maxlength="30" placeholder="e.g. ShadowHunter" autocomplete="username">
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="100" placeholder="hunter@realm.com" autocomplete="email">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" placeholder="Re-enter password" autocomplete="new-password">
                    </div>
                </div>

                <div class="form-group">
                    <label>Select Starting RPG Class</label>
                    <div class="class-select-grid">
                        <?php foreach ($classes as $cls): ?>
                            <?php $cid = (int)$cls['id']; ?>
                            <label class="class-option">
                                <input type="radio" name="class_id" value="<?= $cid ?>" <?= $selectedClassId === $cid ? 'checked' : '' ?>>
                                <div class="class-option-card">
                                    <img src="<?= e($cls['image']) ?>" alt="<?= e($cls['class_name']) ?>">
                                    <div>
                                        <div class="class-option-name"><?= e($cls['class_name']) ?></div>
                                        <div class="class-option-desc"><?= e($cls['description']) ?></div>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Awaken as E-Rank Hunter</button>
            </form>

            <div class="auth-footer">
                Already awakened? <a href="login.php">Continue Your Journey</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
