<?php
// ─────────────────────────────────────────
//  index.php  (project root)
// ─────────────────────────────────────────
require_once 'config/config.php';
require_once 'config/functions.php';

if (!empty($_SESSION['user_id'])) {
    redirectToDashboard();
}

header('Location: ' . BASE_URL . '/app/auth/login.php');
exit;
