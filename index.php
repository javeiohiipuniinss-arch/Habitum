<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$isLoggedIn = currentUserId() !== null;
$pageTitle = 'Habitum — Gamified Habit Tracker | Solo Leveling RPG System';
$isAppPage = false;

$ranks = [
    ['code' => 'E', 'name' => 'E-Rank', 'levels' => 'Level 1 – 4',   'desc' => 'Newly awakened hunters forging their first daily discipline.', 'cls' => 'rank-e'],
    ['code' => 'D', 'name' => 'D-Rank', 'levels' => 'Level 5 – 9',   'desc' => 'Consistent challengers building momentum and steady streaks.', 'cls' => 'rank-d'],
    ['code' => 'C', 'name' => 'C-Rank', 'levels' => 'Level 10 – 19', 'desc' => 'Proven operatives commanding multiple habits with precision.', 'cls' => 'rank-c'],
    ['code' => 'B', 'name' => 'B-Rank', 'levels' => 'Level 20 – 29', 'desc' => 'Elite hunters whose routines outpace ordinary willpower.', 'cls' => 'rank-b'],
    ['code' => 'A', 'name' => 'A-Rank', 'levels' => 'Level 30 – 49', 'desc' => 'Apex vanguard dominating the realm rankings day after day.', 'cls' => 'rank-a'],
    ['code' => 'S', 'name' => 'S-Rank', 'levels' => 'Level 50+',     'desc' => 'Legendary Shadow Monarchs of unwavering self-mastery.', 'cls' => 'rank-s'],
];

require __DIR__ . '/includes/header.php';
?>

<header class="landing-nav">
    <div class="container landing-nav-inner">
        <a href="index.php" class="brand-mark">
            <span class="brand-sigil">S</span>
            <div>
                <span class="brand-text">SYSTEM</span>
                <span class="brand-sub">HABITUM RPG</span>
            </div>
        </a>
        <nav class="landing-nav-links">
            <a href="#features">System Features</a>
            <a href="#ranks">Ranking System</a>
            <a href="#classes">Hunter Classes</a>
        </nav>
        <div class="landing-nav-actions">
            <?php if ($isLoggedIn): ?>
                <a href="dashboard.php" class="btn btn-primary">Enter Status Window</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-ghost">Continue Your Journey</a>
                <a href="register.php" class="btn btn-primary">Begin Your Quest</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<section class="hero-section">
    <div class="hero-particles" aria-hidden="true">
        <span></span><span></span><span></span><span></span><span></span><span></span>
    </div>
    <div class="container hero-grid">
        <div class="hero-content">
            <div class="system-tag">
                <span class="pulse-dot"></span>
                SYSTEM NOTIFICATION // AWAKENING PROTOCOL
            </div>
            <h1 class="hero-title">YOU HAVE BEEN SUMMONED TO A NEW WORLD</h1>
            <p class="hero-subtitle">FORGE YOUR LEGEND, BRAVE ADVENTURER</p>
            <p class="hero-description">
                Transform your daily routine into an epic journey. Complete quests, gain experience,
                increase your rank and become stronger every day.
            </p>
            <div class="hero-cta-group">
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="btn btn-primary btn-lg">Open Status Window</a>
                    <a href="quests.php" class="btn btn-outline btn-lg">View Daily Quests</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary btn-lg">Begin Your Quest — Register</a>
                    <a href="login.php" class="btn btn-outline btn-lg">Continue Your Journey — Login</a>
                <?php endif; ?>
            </div>
            <div class="hero-metrics">
                <div class="hero-metric">
                    <span class="metric-value">6</span>
                    <span class="metric-label">Hunter Ranks (E → S)</span>
                </div>
                <div class="hero-metric">
                    <span class="metric-value">5</span>
                    <span class="metric-label">RPG Classes</span>
                </div>
                <div class="hero-metric">
                    <span class="metric-value">100×LV</span>
                    <span class="metric-label">Dynamic XP Curve</span>
                </div>
            </div>
        </div>

        <div class="hero-preview">
            <div class="glass-panel status-preview-card">
                <div class="panel-header-bar">
                    <span class="system-brackets">[ STATUS WINDOW ]</span>
                    <span class="rank-pill rank-s">S-RANK PREVIEW</span>
                </div>
                <div class="preview-identity">
                    <img src="assets/images/avatars/avatar-1.svg" alt="Hunter Preview" class="preview-avatar">
                    <div>
                        <div class="preview-name">SUNG JIN-WOO</div>
                        <div class="preview-meta">Shadow Monarch • Level 52</div>
                    </div>
                </div>
                <div class="preview-xp-block">
                    <div class="xp-row">
                        <span>EXP PROGRESSION</span>
                        <span>4,320 / 5,200 XP (83%)</span>
                    </div>
                    <div class="xp-bar-track">
                        <div class="xp-bar-fill" style="width: 83%;"></div>
                    </div>
                </div>
                <div class="preview-quest-list">
                    <div class="preview-quest done">
                        <span>✓ Sleep 7–8 Hours</span>
                        <span class="xp-chip">+20 XP</span>
                    </div>
                    <div class="preview-quest done">
                        <span>✓ Strength &amp; Conditioning</span>
                        <span class="xp-chip">+30 XP</span>
                    </div>
                    <div class="preview-quest">
                        <span>◇ Hydrate 2L Water</span>
                        <span class="xp-chip">+10 XP</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="features" class="landing-section">
    <div class="container">
        <div class="section-heading">
            <span class="system-brackets">[ SYSTEM MODULES ]</span>
            <h2>Everything You Need to Level Up Real Life</h2>
            <p>Built on a persistent MySQL RPG engine — every habit clear writes directly to your hunter ledger.</p>
        </div>
        <div class="features-grid">
            <article class="glass-panel feature-card">
                <div class="feature-icon">⚔</div>
                <h3>Daily Quest Engine</h3>
                <p>Active habits automatically populate your Daily Quest board with anti-duplicate protection and instant XP rewards.</p>
            </article>
            <article class="glass-panel feature-card">
                <div class="feature-icon">⚡</div>
                <h3>Auto Level &amp; Rank Up</h3>
                <p>Earn XP to climb the 100×Level progression curve. Multi-level surges and E-to-S rank promotions happen automatically.</p>
            </article>
            <article class="glass-panel feature-card">
                <div class="feature-icon">🔥</div>
                <h3>Streak &amp; Activity Ledger</h3>
                <p>Consecutive local-calendar day tracking with longest-streak records, missed-day resets, and 14-day streak history.</p>
            </article>
            <article class="glass-panel feature-card">
                <div class="feature-icon">🏆</div>
                <h3>Realm Rankings &amp; Badges</h3>
                <p>Unlock RPG badges and titles as you hit milestones, and compete for the #1 spot on the global XP leaderboard.</p>
            </article>
        </div>
    </div>
</section>

<section id="ranks" class="landing-section section-alt">
    <div class="container">
        <div class="section-heading">
            <span class="system-brackets">[ HUNTER ASSOCIATION ]</span>
            <h2>The Awakening Rank Hierarchy</h2>
            <p>Every hunter begins at E-Rank. Consistency is the only gate to ascending into S-Rank.</p>
        </div>
        <div class="ranks-grid">
            <?php foreach ($ranks as $r): ?>
                <div class="glass-panel rank-card">
                    <div class="rank-card-top">
                        <span class="rank-pill <?= e($r['cls']) ?>"><?= e($r['name']) ?></span>
                        <span class="rank-req"><?= e($r['levels']) ?></span>
                    </div>
                    <p><?= e($r['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="classes" class="landing-section">
    <div class="container">
        <div class="section-heading">
            <span class="system-brackets">[ CLASS SELECTION ]</span>
            <h2>Choose Your Path Upon Awakening</h2>
            <p>Select your RPG specialization during registration and customize your Hunter identity.</p>
        </div>
        <div class="classes-showcase">
            <div class="glass-panel class-mini-card">
                <img src="assets/images/classes/warrior.svg" alt="Warrior">
                <h3>Warrior</h3>
                <p>Strength &amp; discipline</p>
            </div>
            <div class="glass-panel class-mini-card">
                <img src="assets/images/classes/tank.svg" alt="Tank">
                <h3>Tank</h3>
                <p>Consistency &amp; endurance</p>
            </div>
            <div class="glass-panel class-mini-card">
                <img src="assets/images/classes/mage.svg" alt="Mage">
                <h3>Mage</h3>
                <p>Knowledge &amp; learning</p>
            </div>
            <div class="glass-panel class-mini-card">
                <img src="assets/images/classes/assassin.svg" alt="Assassin">
                <h3>Assassin</h3>
                <p>Speed &amp; efficiency</p>
            </div>
            <div class="glass-panel class-mini-card">
                <img src="assets/images/classes/healer.svg" alt="Healer">
                <h3>Healer</h3>
                <p>Health &amp; wellness</p>
            </div>
        </div>
    </div>
</section>

<footer class="landing-footer">
    <div class="container landing-footer-inner">
        <span>SYSTEM // GAMIFIED HABIT TRACKER</span>
        <span>Forged with PHP 8+, MySQL &amp; Vanilla JS</span>
    </div>
</footer>

<?php require __DIR__ . '/includes/footer.php'; ?>
