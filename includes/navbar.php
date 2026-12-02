<?php
/**
 * Authenticated RPG Sidebar & Mobile Navigation
 * Expects $player (array from getUserProfile) and $activeNav (string)
 */

$activeNav = $activeNav ?? '';
$player = $player ?? [];
$navItems = [
    ['id' => 'dashboard',    'href' => 'dashboard.php',    'label' => 'Status Window',   'icon' => 'grid'],
    ['id' => 'quests',       'href' => 'quests.php',       'label' => 'Daily Quests',    'icon' => 'sword'],
    ['id' => 'habits',       'href' => 'habits.php',       'label' => 'Habit Management','icon' => 'layers'],
    ['id' => 'leaderboard',  'href' => 'leaderboard.php',  'label' => 'Realm Rankings',  'icon' => 'trophy'],
    ['id' => 'achievements', 'href' => 'achievements.php', 'label' => 'Achievements',    'icon' => 'award'],
    ['id' => 'profile',      'href' => 'profile.php',      'label' => 'Hunter Profile',  'icon' => 'user'],
    ['id' => 'settings',     'href' => 'settings.php',     'label' => 'System Settings', 'icon' => 'settings'],
];

$renderNavIcon = static function (string $icon): string {
    return match ($icon) {
        'grid'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
        'sword'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.5 17.5L3 6V3h3l11.5 11.5"/><path d="M13 19l6-6"/><path d="M16 16l4 4"/></svg>',
        'layers'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
        'trophy'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>',
        'award'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>',
        'user'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        default    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.86 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>',
    };
};
?>
<header class="mobile-topbar">
    <button type="button" class="icon-btn" id="sidebar-toggle" aria-label="Toggle navigation menu" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <a href="dashboard.php" class="brand-mark">
        <span class="brand-sigil">S</span>
        <span class="brand-text">SYSTEM // HABITUM</span>
    </a>
    <?php if (!empty($player)): ?>
        <span class="rank-pill <?= e($player['rank_badge_class']) ?>" data-sync="rank-badge">
            <?= e($player['rank']) ?>-RANK
        </span>
    <?php endif; ?>
</header>

<div class="sidebar-backdrop" id="sidebar-backdrop"></div>

<aside class="sidebar" id="app-sidebar" aria-label="Primary Navigation">
    <div class="sidebar-header">
        <a href="dashboard.php" class="brand-mark">
            <span class="brand-sigil">S</span>
            <div>
                <span class="brand-text">SYSTEM</span>
                <span class="brand-sub">GAMIFIED HABIT TRACKER</span>
            </div>
        </a>
        <button type="button" class="icon-btn sidebar-close" id="sidebar-close" aria-label="Close navigation">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>

    <?php if (!empty($player)): ?>
    <div class="sidebar-hunter-card">
        <div class="hunter-mini-row">
            <img src="<?= e($player['avatar']) ?>" alt="<?= e($player['username']) ?>" class="hunter-mini-avatar">
            <div class="hunter-mini-info">
                <div class="hunter-mini-name"><?= e($player['username']) ?></div>
                <div class="hunter-mini-meta">
                    <span class="rank-pill <?= e($player['rank_badge_class']) ?>" data-sync="rank-badge"><?= e($player['rank']) ?>-Rank</span>
                    <span class="hunter-mini-class"><?= e($player['class_name']) ?></span>
                </div>
            </div>
        </div>
        <div class="hunter-mini-xp">
            <div class="xp-mini-labels">
                <span>LV. <strong data-sync="level"><?= (int)$player['level'] ?></strong></span>
                <span data-sync="xp-ratio"><?= number_format((int)$player['current_level_xp']) ?> / <?= number_format((int)$player['xp_required_for_next']) ?> XP</span>
            </div>
            <div class="xp-bar-track xp-bar-sm">
                <div class="xp-bar-fill" data-sync="xp-bar" style="width: <?= (int)$player['progress_percent'] ?>%;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <a href="<?= e($item['href']) ?>" class="nav-link <?= $activeNav === $item['id'] ? 'active' : '' ?>">
                <span class="nav-icon"><?= $renderNavIcon($item['icon']) ?></span>
                <span class="nav-label"><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <form action="logout.php" method="POST" class="logout-form">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <button type="submit" class="btn btn-outline-danger btn-block">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Disconnect</span>
            </button>
        </form>
    </div>
</aside>

<main class="app-main">
