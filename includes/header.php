<?php
/**
 * Shared HTML5 Document Header
 * Expected optional variables:
 *   $pageTitle (string)
 *   $isAppPage (bool) - true for authenticated sidebar layout
 *   $bodyClass (string)
 */

$pageTitle = $pageTitle ?? 'Gamified Habit Tracker — RPG System';
$isAppPage = $isAppPage ?? false;
$bodyClass = $bodyClass ?? ($isAppPage ? 'app-body' : 'public-body');
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@500;600;700;800&family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if ($isAppPage): ?>
        <link rel="stylesheet" href="assets/css/dashboard.css">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="ambient-bg" aria-hidden="true">
    <div class="ambient-grid"></div>
    <div class="ambient-glow ambient-glow-1"></div>
    <div class="ambient-glow ambient-glow-2"></div>
</div>
<?php if ($isAppPage): ?>
<div class="app-shell">
<?php endif; ?>
