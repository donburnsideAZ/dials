<?php
// ============================================================
// Dial System — index.php
// Entry point: redirect to app if logged in, login if not.
// ============================================================

require_once __DIR__ . '/config.php';

session_name(SESSION_NAME);
session_start();

// Debug — remove after confirming login works
// var_dump($_SESSION); exit;

if (!empty($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) {
    header('Location: /dials/app.php');
} else {
    // Explicitly destroy any junk session and start clean
    $_SESSION = [];
    session_destroy();
    header('Location: /dials/login.php');
}
exit;
