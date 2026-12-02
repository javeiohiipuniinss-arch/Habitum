<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$userId = requireAuth();
$pdo = getDBConnection();
$today = getUserLocalDate();

$player = getUserProfile($pdo, $userId, $today);

$stmt = $pdo->query(
    'SELECT u.id, u.username, u.avatar, u.level, u.total_xp, u.`rank`,
            c.class_name, c.image AS class_image,
            COALESCE(s.longest_streak, 0) AS longest_streak
     FROM users u
     INNER JOIN classes c ON c.id = u.class_id
     LEFT JOIN user_streaks s ON s.user_id = u.id
     ORDER BY u.total_xp DESC, u.level DESC, u.id ASC
     LIMIT 100'
);
$hunters = $stmt->fetchAll();

$topThree = array_slice($hunters, 0, 3);

$pageTitle = 'Realm Rankings — Gamified Habit Tracker';
$isAppPage = true;
$activeNav = 'leaderboard';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<div class="page-header">
    <div>
        <span class="system-brackets">[ REALM RANKINGS ]</span>
        <h1>Global Hunter Leaderboard</h1>
        <p class="page-subtitle">Hunters are ranked dynamically by total accumulated XP across the realm.</p>
    </div>
    <div class="glass-panel position-callout">
        <span class="kpi-label">YOUR POSITION</span>
        <strong class="text-cyan">#<?= (int)$player['leaderboard_position'] ?></strong>
    </div>
</div>

<?php if (!empty($topThree)): ?>
<section class="podium-grid">
    <?php foreach ($topThree as $index => $hunter): ?>
        <?php
            $pos = $index + 1;
            $rankDetails = getRankDetails((string)$hunter['rank']);
            $isMe = (int)$hunter['id'] === $userId;
        ?>
        <article class="glass-panel podium-card podium-<?= $pos ?> <?= $isMe ? 'is-current-user' : '' ?>">
            <div class="podium-crown">RANK #<?= $pos ?></div>
            <img src="<?= e($hunter['avatar']) ?>" alt="<?= e($hunter['username']) ?>" class="podium-avatar">
            <h3><?= e($hunter['username']) ?><?= $isMe ? ' (You)' : '' ?></h3>
            <div class="podium-meta">
                <span class="rank-pill <?= e($rankDetails['badge_class']) ?>"><?= e($hunter['rank']) ?>-Rank</span>
                <span><?= e($hunter['class_name']) ?></span>
            </div>
            <div class="podium-stats">
                <div>
                    <span>LEVEL</span>
                    <strong><?= (int)$hunter['level'] ?></strong>
                </div>
                <div>
                    <span>TOTAL XP</span>
                    <strong class="text-cyan"><?= number_format((int)$hunter['total_xp']) ?></strong>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="glass-panel leaderboard-table-panel">
    <div class="panel-header">
        <div>
            <span class="system-brackets">[ HUNTER STANDINGS ]</span>
            <h3>All Ranked Hunters</h3>
        </div>
    </div>

    <div class="table-responsive">
        <table class="rpg-table">
            <thead>
                <tr>
                    <th>Position</th>
                    <th>Hunter</th>
                    <th>RPG Class</th>
                    <th>Level</th>
                    <th>Rank</th>
                    <th>Best Streak</th>
                    <th class="text-right">Total XP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($hunters as $idx => $hunter): ?>
                    <?php
                        $pos = $idx + 1;
                        $isMe = (int)$hunter['id'] === $userId;
                        $rankInfo = getRankDetails((string)$hunter['rank']);
                    ?>
                    <tr class="<?= $isMe ? 'row-highlight' : '' ?>">
                        <td>
                            <span class="pos-badge <?= $pos <= 3 ? 'pos-top-' . $pos : '' ?>">#<?= $pos ?></span>
                        </td>
                        <td>
                            <div class="table-hunter-cell">
                                <img src="<?= e($hunter['avatar']) ?>" alt="<?= e($hunter['username']) ?>">
                                <span><?= e($hunter['username']) ?></span>
                                <?php if ($isMe): ?>
                                    <span class="you-tag">YOU</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= e($hunter['class_name']) ?></td>
                        <td>Lv. <?= (int)$hunter['level'] ?></td>
                        <td><span class="rank-pill <?= e($rankInfo['badge_class']) ?>"><?= e($hunter['rank']) ?>-Rank</span></td>
                        <td><?= (int)$hunter['longest_streak'] ?>d</td>
                        <td class="text-right"><strong class="text-cyan"><?= number_format((int)$hunter['total_xp']) ?> XP</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
