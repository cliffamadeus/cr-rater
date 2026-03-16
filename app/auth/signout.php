<?php
// ─────────────────────────────────────────
//  app/auth/signout.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';

if (!empty($_SESSION['user_id'])) {
    logActivity($pdo, 'logout', 'success');
}

session_destroy();
header('Location: ' . BASE_URL . '/app/auth/login.php');
exit;
