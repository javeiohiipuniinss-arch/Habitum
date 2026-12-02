<?php
/**
 * Core RPG Progression, Habit, Quest & Streak Functions
 */

declare(strict_types=1);

/**
 * HTML-escapes dynamic output to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Outputs a JSON response and terminates execution.
 */
function jsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Returns the list of built-in hunter avatars.
 */
function getAvailableAvatars(): array
{
    return [
        'assets/images/avatars/avatar-1.svg' => 'Shadow Vanguard',
        'assets/images/avatars/avatar-2.svg' => 'Arcane Sovereign',
        'assets/images/avatars/avatar-3.svg' => 'Crimson Striker',
        'assets/images/avatars/avatar-4.svg' => 'Azure Sentinel',
        'assets/images/avatars/avatar-5.svg' => 'Phantom Assassin',
        'assets/images/avatars/avatar-6.svg' => 'Astral Healer',
    ];
}

/**
 * Returns the user's current local calendar date (YYYY-MM-DD).
 * Uses a validated client_date or timezone offset cookie, bounded to ±1 day of UTC.
 */
function getUserLocalDate(?string $clientDate = null): string
{
    $utcToday = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $minDate = $utcToday->modify('-1 day')->format('Y-m-d');
    $maxDate = $utcToday->modify('+1 day')->format('Y-m-d');

    if ($clientDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $clientDate)) {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $clientDate);
        if ($dt && $dt->format('Y-m-d') === $clientDate && $clientDate >= $minDate && $clientDate <= $maxDate) {
            return $clientDate;
        }
    }

    if (isset($_COOKIE['habitum_tz_offset']) && is_numeric($_COOKIE['habitum_tz_offset'])) {
        $offsetMinutes = (int)$_COOKIE['habitum_tz_offset'];
        if ($offsetMinutes >= -720 && $offsetMinutes <= 840) {
            $localTs = time() + ($offsetMinutes * 60);
            return gmdate('Y-m-d', $localTs);
        }
    }

    return date('Y-m-d');
}

/**
 * Calculates current level, XP within current level, and XP required for next level.
 * Formula: XP required for next level = 100 * Current Level.
 * Supports multi-level-up calculation seamlessly.
 */
function calculateLevelProgress(int $totalXp): array
{
    $totalXp = max(0, $totalXp);
    $level = 1;
    $remainingXp = $totalXp;

    while ($remainingXp >= ($level * 100)) {
        $remainingXp -= ($level * 100);
        $level++;
    }

    $xpRequiredForNext = $level * 100;
    $progressPercent = (int)floor(($remainingXp / $xpRequiredForNext) * 100);
    $progressPercent = max(0, min(100, $progressPercent));

    return [
        'level'                => $level,
        'total_xp'             => $totalXp,
        'current_level_xp'     => $remainingXp,
        'xp_required_for_next' => $xpRequiredForNext,
        'xp_to_next_level'     => $xpRequiredForNext - $remainingXp,
        'progress_percent'     => $progressPercent,
    ];
}

/**
 * Maps a numeric level to an RPG Hunter Rank.
 * E: 1-4, D: 5-9, C: 10-19, B: 20-29, A: 30-49, S: 50+
 */
function calculateRank(int $level): string
{
    return match (true) {
        $level >= 50 => 'S',
        $level >= 30 => 'A',
        $level >= 20 => 'B',
        $level >= 10 => 'C',
        $level >= 5  => 'D',
        default      => 'E',
    };
}

/**
 * Returns metadata and CSS modifier for a given rank.
 */
function getRankDetails(string $rank): array
{
    $map = [
        'E' => ['code' => 'E', 'label' => 'E-Rank Hunter', 'badge_class' => 'rank-e', 'min_level' => 1],
        'D' => ['code' => 'D', 'label' => 'D-Rank Hunter', 'badge_class' => 'rank-d', 'min_level' => 5],
        'C' => ['code' => 'C', 'label' => 'C-Rank Hunter', 'badge_class' => 'rank-c', 'min_level' => 10],
        'B' => ['code' => 'B', 'label' => 'B-Rank Hunter', 'badge_class' => 'rank-b', 'min_level' => 20],
        'A' => ['code' => 'A', 'label' => 'A-Rank Hunter', 'badge_class' => 'rank-a', 'min_level' => 30],
        'S' => ['code' => 'S', 'label' => 'S-Rank Monarch', 'badge_class' => 'rank-s', 'min_level' => 50],
    ];
    return $map[$rank] ?? $map['E'];
}

/**
 * Returns the effective active streak taking missed calendar days into account.
 */
function getEffectiveStreak(?array $streakRow, string $today): int
{
    if (!$streakRow || empty($streakRow['last_completion_date'])) {
        return 0;
    }

    $lastDate = (string)$streakRow['last_completion_date'];
    $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');

    if ($lastDate === $today || $lastDate === $yesterday) {
        return (int)$streakRow['current_streak'];
    }

    return 0;
}

/**
 * Fetches full player profile, RPG class, XP progress, streak, and leaderboard rank.
 */
function getUserProfile(PDO $pdo, int $userId, ?string $today = null): ?array
{
    $today ??= getUserLocalDate();

    $stmt = $pdo->prepare(
        'SELECT u.id, u.username, u.email, u.avatar, u.class_id, u.level, u.total_xp, u.`rank`, u.created_at,
                c.class_name, c.description AS class_description, c.image AS class_image,
                s.current_streak, s.longest_streak, s.last_completion_date
         FROM users u
         INNER JOIN classes c ON c.id = u.class_id
         LEFT JOIN user_streaks s ON s.user_id = u.id
         WHERE u.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        return null;
    }

    $progress = calculateLevelProgress((int)$user['total_xp']);
    $effectiveStreak = getEffectiveStreak($user, $today);

    // Sync stale streak in DB if an entire calendar day was missed
    if ((int)$user['current_streak'] > 0 && $effectiveStreak === 0) {
        $resetStmt = $pdo->prepare('UPDATE user_streaks SET current_streak = 0 WHERE user_id = :uid');
        $resetStmt->execute([':uid' => $userId]);
    }

    $compStmt = $pdo->prepare('SELECT COUNT(*) FROM habit_logs WHERE user_id = :uid');
    $compStmt->execute([':uid' => $userId]);
    $totalCompletions = (int)$compStmt->fetchColumn();

    $badgeStmt = $pdo->prepare('SELECT COUNT(*) FROM user_badges WHERE user_id = :uid');
    $badgeStmt->execute([':uid' => $userId]);
    $unlockedBadgesCount = (int)$badgeStmt->fetchColumn();

    $titleStmt = $pdo->prepare(
        'SELECT t.title_name
         FROM user_titles ut
         INNER JOIN titles t ON t.id = ut.title_id
         WHERE ut.user_id = :uid
         ORDER BY t.requirement_value DESC, ut.earned_at DESC
         LIMIT 1'
    );
    $titleStmt->execute([':uid' => $userId]);
    $activeTitle = $titleStmt->fetchColumn() ?: 'Awakened Recruit';

    $posStmt = $pdo->prepare(
        'SELECT COUNT(*) + 1
         FROM users
         WHERE total_xp > :xp OR (total_xp = :xp2 AND id < :uid)'
    );
    $posStmt->execute([
        ':xp'  => (int)$user['total_xp'],
        ':xp2' => (int)$user['total_xp'],
        ':uid' => $userId,
    ]);
    $leaderboardPosition = (int)$posStmt->fetchColumn();

    $rankDetails = getRankDetails((string)$user['rank']);

    return [
        'id'                    => (int)$user['id'],
        'username'              => $user['username'],
        'email'                 => $user['email'],
        'avatar'                => $user['avatar'],
        'class_id'              => (int)$user['class_id'],
        'class_name'            => $user['class_name'],
        'class_description'     => $user['class_description'],
        'class_image'           => $user['class_image'],
        'level'                 => $progress['level'],
        'total_xp'              => $progress['total_xp'],
        'current_level_xp'      => $progress['current_level_xp'],
        'xp_required_for_next'  => $progress['xp_required_for_next'],
        'xp_to_next_level'      => $progress['xp_to_next_level'],
        'progress_percent'      => $progress['progress_percent'],
        'rank'                  => (string)$user['rank'],
        'rank_label'            => $rankDetails['label'],
        'rank_badge_class'      => $rankDetails['badge_class'],
        'current_streak'        => $effectiveStreak,
        'longest_streak'        => (int)($user['longest_streak'] ?? 0),
        'last_completion_date'  => $user['last_completion_date'],
        'total_completions'     => $totalCompletions,
        'unlocked_badges_count' => $unlockedBadgesCount,
        'active_title'          => $activeTitle,
        'leaderboard_position'  => $leaderboardPosition,
        'created_at'            => $user['created_at'],
    ];
}

/**
 * Seeds default RPG habits, streak row, and starter title for a new user.
 * Expects to be called inside an open DB transaction.
 */
function seedDefaultUserSetup(PDO $pdo, int $userId): void
{
    $defaultHabits = [
        ['Sleep', 'Rest 7 to 8 hours to restore full Hunter stamina and recovery.', 20, 'daily'],
        ['Fitness', 'Complete at least 30 minutes of strength, cardio, or mobility training.', 30, 'daily'],
        ['Food', 'Fuel your body with balanced, nutritious meals without skipped macros.', 15, 'daily'],
        ['Water', 'Drink at least 2 litres of clean water throughout the day.', 10, 'daily'],
    ];

    $habitStmt = $pdo->prepare(
        'INSERT INTO habits (user_id, habit_name, description, xp_reward, frequency, is_active)
         VALUES (:uid, :name, :desc, :xp, :freq, 1)'
    );

    foreach ($defaultHabits as [$name, $desc, $xp, $freq]) {
        $habitStmt->execute([
            ':uid'  => $userId,
            ':name' => $name,
            ':desc' => $desc,
            ':xp'   => $xp,
            ':freq' => $freq,
        ]);
    }

    $streakStmt = $pdo->prepare(
        'INSERT INTO user_streaks (user_id, current_streak, longest_streak, last_completion_date)
         VALUES (:uid, 0, 0, NULL)'
    );
    $streakStmt->execute([':uid' => $userId]);

    $titleStmt = $pdo->prepare(
        'INSERT IGNORE INTO user_titles (user_id, title_id)
         SELECT :uid, id FROM titles WHERE requirement_type = "level" AND requirement_value <= 1'
    );
    $titleStmt->execute([':uid' => $userId]);
}

/**
 * Computes Monday of the ISO week for a given YYYY-MM-DD date.
 */
function getWeekStartDate(string $date): string
{
    $dt = new DateTimeImmutable($date);
    $dayOfWeek = (int)$dt->format('N'); // 1 (Mon) .. 7 (Sun)
    return $dt->modify('-' . ($dayOfWeek - 1) . ' days')->format('Y-m-d');
}

/**
 * Synchronizes active habits into daily_quests for $today and returns today's quest list.
 */
function syncDailyQuests(PDO $pdo, int $userId, string $today): array
{
    $weekStart = getWeekStartDate($today);

    $habitStmt = $pdo->prepare(
        'SELECT h.id, h.habit_name, h.description, h.xp_reward, h.frequency,
                EXISTS(
                    SELECT 1 FROM habit_logs hl
                    WHERE hl.habit_id = h.id AND hl.completion_date = :today
                ) AS completed_today,
                EXISTS(
                    SELECT 1 FROM habit_logs hl2
                    WHERE hl2.habit_id = h.id AND hl2.completion_date BETWEEN :week_start AND :today2
                ) AS completed_this_week
         FROM habits h
         WHERE h.user_id = :uid AND h.is_active = 1
         ORDER BY h.id ASC'
    );
    $habitStmt->execute([
        ':today'      => $today,
        ':week_start' => $weekStart,
        ':today2'     => $today,
        ':uid'        => $userId,
    ]);
    $activeHabits = $habitStmt->fetchAll();

    $upsertQuest = $pdo->prepare(
        'INSERT INTO daily_quests (user_id, habit_id, quest_date, status)
         VALUES (:uid, :hid, :qdate, :status)
         ON DUPLICATE KEY UPDATE status = VALUES(status)'
    );

    $quests = [];
    foreach ($activeHabits as $habit) {
        $completedToday = (bool)$habit['completed_today'];
        $completedThisWeek = (bool)$habit['completed_this_week'];

        // Weekly habits remain shown on today's quest board if not yet cleared this week or if cleared today
        if ($habit['frequency'] === 'weekly' && $completedThisWeek && !$completedToday) {
            continue;
        }

        $status = $completedToday ? 'completed' : 'pending';

        $upsertQuest->execute([
            ':uid'    => $userId,
            ':hid'    => (int)$habit['id'],
            ':qdate'  => $today,
            ':status' => $status,
        ]);

        $quests[] = [
            'habit_id'            => (int)$habit['id'],
            'habit_name'          => $habit['habit_name'],
            'description'         => $habit['description'] ?: 'Complete this daily objective to earn Hunter XP.',
            'xp_reward'           => (int)$habit['xp_reward'],
            'frequency'           => $habit['frequency'],
            'status'              => $status,
            'completed_today'     => $completedToday,
            'completed_this_week' => $completedThisWeek,
        ];
    }

    return $quests;
}

/**
 * Returns all user habits (active & inactive) with completion status for $today.
 */
function getUserHabitsWithStatus(PDO $pdo, int $userId, string $today): array
{
    $weekStart = getWeekStartDate($today);

    $stmt = $pdo->prepare(
        'SELECT h.id, h.habit_name, h.description, h.xp_reward, h.frequency, h.is_active, h.created_at,
                EXISTS(
                    SELECT 1 FROM habit_logs hl
                    WHERE hl.habit_id = h.id AND hl.completion_date = :today
                ) AS completed_today,
                EXISTS(
                    SELECT 1 FROM habit_logs hl2
                    WHERE hl2.habit_id = h.id AND hl2.completion_date BETWEEN :week_start AND :today2
                ) AS completed_this_week,
                (SELECT COUNT(*) FROM habit_logs hl3 WHERE hl3.habit_id = h.id) AS total_clears
         FROM habits h
         WHERE h.user_id = :uid
         ORDER BY h.is_active DESC, h.id DESC'
    );
    $stmt->execute([
        ':today'      => $today,
        ':week_start' => $weekStart,
        ':today2'     => $today,
        ':uid'        => $userId,
    ]);

    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int)$row['id'];
        $row['xp_reward'] = (int)$row['xp_reward'];
        $row['is_active'] = (bool)$row['is_active'];
        $row['completed_today'] = (bool)$row['completed_today'];
        $row['completed_this_week'] = (bool)$row['completed_this_week'];
        $row['total_clears'] = (int)$row['total_clears'];
    }
    unset($row);

    return $rows;
}

/**
 * Evaluates and awards any newly qualified badges and titles for the user.
 */
function checkAndUnlockBadgesAndTitles(PDO $pdo, int $userId, array $metrics): array
{
    $newBadges = [];
    $newTitles = [];

    $matchesRequirement = static function (string $type, int $value) use ($metrics): bool {
        return match ($type) {
            'total_completions' => ($metrics['total_completions'] ?? 0) >= $value,
            'level'             => ($metrics['level'] ?? 1) >= $value,
            'streak'            => max($metrics['streak'] ?? 0, $metrics['current_streak'] ?? 0) >= $value,
            'total_xp'          => ($metrics['total_xp'] ?? 0) >= $value,
            default             => false,
        };
    };

    $badgeStmt = $pdo->prepare(
        'SELECT b.id, b.badge_name, b.description, b.icon, b.requirement_type, b.requirement_value
         FROM badges b
         LEFT JOIN user_badges ub ON ub.badge_id = b.id AND ub.user_id = :uid
         WHERE ub.id IS NULL'
    );
    $badgeStmt->execute([':uid' => $userId]);
    $insertBadge = $pdo->prepare('INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (:uid, :bid)');

    foreach ($badgeStmt->fetchAll() as $badge) {
        if ($matchesRequirement($badge['requirement_type'], (int)$badge['requirement_value'])) {
            $insertBadge->execute([':uid' => $userId, ':bid' => (int)$badge['id']]);
            if ($insertBadge->rowCount() > 0) {
                $newBadges[] = [
                    'id'          => (int)$badge['id'],
                    'badge_name'  => $badge['badge_name'],
                    'description' => $badge['description'],
                    'icon'        => $badge['icon'],
                ];
            }
        }
    }

    $titleStmt = $pdo->prepare(
        'SELECT t.id, t.title_name, t.description, t.requirement_type, t.requirement_value
         FROM titles t
         LEFT JOIN user_titles ut ON ut.title_id = t.id AND ut.user_id = :uid
         WHERE ut.id IS NULL'
    );
    $titleStmt->execute([':uid' => $userId]);
    $insertTitle = $pdo->prepare('INSERT IGNORE INTO user_titles (user_id, title_id) VALUES (:uid, :tid)');

    foreach ($titleStmt->fetchAll() as $title) {
        if ($matchesRequirement($title['requirement_type'], (int)$title['requirement_value'])) {
            $insertTitle->execute([':uid' => $userId, ':tid' => (int)$title['id']]);
            if ($insertTitle->rowCount() > 0) {
                $newTitles[] = [
                    'id'          => (int)$title['id'],
                    'title_name'  => $title['title_name'],
                    'description' => $title['description'],
                ];
            }
        }
    }

    return [
        'badges' => $newBadges,
        'titles' => $newTitles,
    ];
}

/**
 * Atomically completes a habit inside a MySQL transaction, preventing duplicate XP
 * under concurrent requests and updating XP, level, rank, streak, badges, and titles.
 */
function processHabitCompletion(PDO $pdo, int $userId, int $habitId, string $today): array
{
    $weekStart = getWeekStartDate($today);
    $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');

    $pdo->beginTransaction();

    try {
        $userStmt = $pdo->prepare(
            'SELECT id, level, total_xp, `rank` FROM users WHERE id = :uid FOR UPDATE'
        );
        $userStmt->execute([':uid' => $userId]);
        $user = $userStmt->fetch();

        if (!$user) {
            $pdo->rollBack();
            return ['success' => false, 'status' => 404, 'message' => 'Hunter profile not found.'];
        }

        $habitStmt = $pdo->prepare(
            'SELECT id, user_id, habit_name, xp_reward, frequency, is_active
             FROM habits
             WHERE id = :hid AND user_id = :uid
             FOR UPDATE'
        );
        $habitStmt->execute([':hid' => $habitId, ':uid' => $userId]);
        $habit = $habitStmt->fetch();

        if (!$habit) {
            $pdo->rollBack();
            return ['success' => false, 'status' => 404, 'message' => 'Quest not found or access denied.'];
        }

        if (!(bool)$habit['is_active']) {
            $pdo->rollBack();
            return ['success' => false, 'status' => 400, 'message' => 'Inactive habits cannot be completed. Activate it first.'];
        }

        $dupStmt = $pdo->prepare(
            'SELECT id FROM habit_logs WHERE habit_id = :hid AND completion_date = :today LIMIT 1'
        );
        $dupStmt->execute([':hid' => $habitId, ':today' => $today]);
        if ($dupStmt->fetch()) {
            $pdo->rollBack();
            return ['success' => false, 'status' => 409, 'message' => 'Quest already completed today. XP can only be earned once per day.'];
        }

        if ($habit['frequency'] === 'weekly') {
            $weekDupStmt = $pdo->prepare(
                'SELECT id FROM habit_logs
                 WHERE habit_id = :hid AND completion_date BETWEEN :wstart AND :today
                 LIMIT 1'
            );
            $weekDupStmt->execute([
                ':hid'    => $habitId,
                ':wstart' => $weekStart,
                ':today'  => $today,
            ]);
            if ($weekDupStmt->fetch()) {
                $pdo->rollBack();
                return ['success' => false, 'status' => 409, 'message' => 'Weekly quest already completed for this week.'];
            }
        }

        $xpEarned = max(1, (int)$habit['xp_reward']);

        $logStmt = $pdo->prepare(
            'INSERT INTO habit_logs (user_id, habit_id, completion_date, xp_earned)
             VALUES (:uid, :hid, :cdate, :xp)'
        );
        $logStmt->execute([
            ':uid'   => $userId,
            ':hid'   => $habitId,
            ':cdate' => $today,
            ':xp'    => $xpEarned,
        ]);

        $questStmt = $pdo->prepare(
            'INSERT INTO daily_quests (user_id, habit_id, quest_date, status)
             VALUES (:uid, :hid, :qdate, "completed")
             ON DUPLICATE KEY UPDATE status = "completed"'
        );
        $questStmt->execute([
            ':uid'   => $userId,
            ':hid'   => $habitId,
            ':qdate' => $today,
        ]);

        $txStmt = $pdo->prepare(
            'INSERT INTO xp_transactions (user_id, habit_id, xp_amount, reason)
             VALUES (:uid, :hid, :xp, :reason)'
        );
        $txStmt->execute([
            ':uid'    => $userId,
            ':hid'    => $habitId,
            ':xp'     => $xpEarned,
            ':reason' => 'Quest Clear: ' . $habit['habit_name'],
        ]);

        $oldLevel = (int)$user['level'];
        $oldRank = (string)$user['rank'];
        $newTotalXp = (int)$user['total_xp'] + $xpEarned;
        $progress = calculateLevelProgress($newTotalXp);
        $newLevel = $progress['level'];
        $newRank = calculateRank($newLevel);

        $updateUser = $pdo->prepare(
            'UPDATE users SET total_xp = :xp, level = :lvl, `rank` = :rk WHERE id = :uid'
        );
        $updateUser->execute([
            ':xp'  => $newTotalXp,
            ':lvl' => $newLevel,
            ':rk'  => $newRank,
            ':uid' => $userId,
        ]);

        $streakStmt = $pdo->prepare(
            'SELECT current_streak, longest_streak, last_completion_date
             FROM user_streaks WHERE user_id = :uid FOR UPDATE'
        );
        $streakStmt->execute([':uid' => $userId]);
        $streak = $streakStmt->fetch();

        if (!$streak) {
            $pdo->prepare(
                'INSERT INTO user_streaks (user_id, current_streak, longest_streak, last_completion_date)
                 VALUES (:uid, 1, 1, :today)'
            )->execute([':uid' => $userId, ':today' => $today]);
            $currentStreak = 1;
            $longestStreak = 1;
        } else {
            $lastDate = $streak['last_completion_date'];
            $currentStreak = (int)$streak['current_streak'];
            $longestStreak = (int)$streak['longest_streak'];

            if ($lastDate === $today) {
                // Already counted for today; keep current streak unchanged
                $currentStreak = max(1, $currentStreak);
            } elseif ($lastDate === $yesterday) {
                $currentStreak += 1;
            } else {
                $currentStreak = 1;
            }

            $longestStreak = max($longestStreak, $currentStreak);

            $pdo->prepare(
                'UPDATE user_streaks
                 SET current_streak = :cs, longest_streak = :ls, last_completion_date = :today
                 WHERE user_id = :uid'
            )->execute([
                ':cs'    => $currentStreak,
                ':ls'    => $longestStreak,
                ':today' => $today,
                ':uid'   => $userId,
            ]);
        }

        $compCountStmt = $pdo->prepare('SELECT COUNT(*) FROM habit_logs WHERE user_id = :uid');
        $compCountStmt->execute([':uid' => $userId]);
        $totalCompletions = (int)$compCountStmt->fetchColumn();

        $unlocks = checkAndUnlockBadgesAndTitles($pdo, $userId, [
            'level'             => $newLevel,
            'total_xp'          => $newTotalXp,
            'streak'            => $longestStreak,
            'current_streak'    => $currentStreak,
            'total_completions' => $totalCompletions,
        ]);

        $pdo->commit();

        return [
            'success'         => true,
            'status'          => 200,
            'message'         => "Quest Cleared! +{$xpEarned} XP gained.",
            'habit_id'        => $habitId,
            'habit_name'      => $habit['habit_name'],
            'xp_earned'       => $xpEarned,
            'leveled_up'      => $newLevel > $oldLevel,
            'old_level'       => $oldLevel,
            'new_level'       => $newLevel,
            'ranked_up'       => $newRank !== $oldRank,
            'old_rank'        => $oldRank,
            'new_rank'        => $newRank,
            'current_streak'  => $currentStreak,
            'longest_streak'  => $longestStreak,
            'unlocked_badges' => $unlocks['badges'],
            'unlocked_titles' => $unlocks['titles'],
            'profile'         => getUserProfile($pdo, $userId, $today),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Habit completion error: ' . $e->getMessage());
        return ['success' => false, 'status' => 500, 'message' => 'System failed to record quest completion.'];
    }
}

/**
 * Returns 7-day activity overview (completions and XP per day) ending on $today.
 */
function getWeeklyActivity(PDO $pdo, int $userId, string $today): array
{
    $startDate = (new DateTimeImmutable($today))->modify('-6 days')->format('Y-m-d');

    $stmt = $pdo->prepare(
        'SELECT completion_date, COUNT(*) AS completions, SUM(xp_earned) AS xp
         FROM habit_logs
         WHERE user_id = :uid AND completion_date BETWEEN :start_date AND :end_date
         GROUP BY completion_date'
    );
    $stmt->execute([
        ':uid'        => $userId,
        ':start_date' => $startDate,
        ':end_date'   => $today,
    ]);

    $byDate = [];
    foreach ($stmt->fetchAll() as $row) {
        $byDate[$row['completion_date']] = [
            'completions' => (int)$row['completions'],
            'xp'          => (int)$row['xp'],
        ];
    }

    $days = [];
    $cursor = new DateTimeImmutable($startDate);
    for ($i = 0; $i < 7; $i++) {
        $d = $cursor->format('Y-m-d');
        $days[] = [
            'date'        => $d,
            'day_label'   => $cursor->format('D'),
            'short_date'  => $cursor->format('M j'),
            'completions' => $byDate[$d]['completions'] ?? 0,
            'xp'          => $byDate[$d]['xp'] ?? 0,
            'is_today'    => $d === $today,
        ];
        $cursor = $cursor->modify('+1 day');
    }

    return $days;
}

/**
 * Returns N-day streak history calendar ending on $today.
 */
function getStreakHistory(PDO $pdo, int $userId, string $today, int $days = 14): array
{
    $startDate = (new DateTimeImmutable($today))->modify('-' . ($days - 1) . ' days')->format('Y-m-d');

    $stmt = $pdo->prepare(
        'SELECT completion_date, COUNT(*) AS completions
         FROM habit_logs
         WHERE user_id = :uid AND completion_date BETWEEN :start_date AND :end_date
         GROUP BY completion_date'
    );
    $stmt->execute([
        ':uid'        => $userId,
        ':start_date' => $startDate,
        ':end_date'   => $today,
    ]);

    $counts = [];
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row['completion_date']] = (int)$row['completions'];
    }

    $history = [];
    $cursor = new DateTimeImmutable($startDate);
    for ($i = 0; $i < $days; $i++) {
        $d = $cursor->format('Y-m-d');
        $c = $counts[$d] ?? 0;
        $history[] = [
            'date'        => $d,
            'label'       => $cursor->format('M j'),
            'day'         => $cursor->format('D'),
            'completions' => $c,
            'active'      => $c > 0,
            'is_today'    => $d === $today,
        ];
        $cursor = $cursor->modify('+1 day');
    }

    return $history;
}

/**
 * Renders an inline crisp SVG icon for a badge icon key.
 */
function renderBadgeIcon(string $iconKey): string
{
    return match ($iconKey) {
        'sword'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 17.5L3 6V3h3l11.5 11.5"/><path d="M13 19l6-6"/><path d="M16 16l4 4"/><path d="M19 21l2-2"/></svg>',
        'bolt'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
        'flame'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2c.5 4-3 6-3 10a5 5 0 0 0 10 0c0-3-2-5-2-8-1 2-3 2-5-2z"/><path d="M9.5 14.5A2.5 2.5 0 0 0 12 17a2.5 2.5 0 0 0 2.5-2.5"/></svg>',
        'phoenix' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l3 5 6-2-3 6 3 4-6 1-3 4-3-4-6-1 3-4-3-6 6 2 3-5z"/></svg>',
        'crown'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18h18l-2-11-4.5 4.5L12 5 9.5 11.5 5 7 3 18z"/><path d="M3 20h18"/></svg>',
        'star'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
        'shield'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
        default   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 18 3 22 9 12 22 2 9 6 3"/><path d="M2 9h20"/></svg>',
    };
}
