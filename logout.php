<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = extractRequestCsrfToken();
    if (verifyCsrfToken($csrf)) {
        logoutUser();
        header('Location: login.php?logged_out=1');
        exit;
    }
}

header('Location: ' . (currentUserId() !== null ? 'dashboard.php' : 'login.php'));
exit;
