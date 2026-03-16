<?php
// ─────────────────────────────────────────
//  config/functions.php
// ─────────────────────────────────────────

/**
 * Enforce role-based access.
 * Redirects to login if not authenticated or wrong role.
 */
function requireRole(string $role): void
{
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header('Location: ' . BASE_URL . '/app/auth/login.php');
        exit;
    }
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        die('<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>');
    }
}

/**
 * Redirect to the correct dashboard based on session role.
 */
function redirectToDashboard(): void
{
    $role = $_SESSION['role'] ?? 'user';
    $map  = [
        'admin'   => BASE_URL . '/app/admin/dashboard.php',
        'manager' => BASE_URL . '/app/manager/dashboard.php',
        'user'    => BASE_URL . '/app/user/dashboard.php',
    ];
    header('Location: ' . ($map[$role] ?? $map['user']));
    exit;
}

/**
 * Render the HTML <head> + opening body markup.
 */
function renderHeader(string $title): void
{
    $appName = APP_NAME;
    $base    = BASE_URL;
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title} – {$appName}</title>
    <link rel="stylesheet" href="{$base}/assets/css/app.css">
</head>
<body>
<div class="container">
HTML;
}

/**
 * Render closing body markup.
 */
function renderFooter(): void
{
    echo <<<HTML
</div><!-- /.container -->
</body>
</html>
HTML;
}

/**
 * Escape output.
 */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a star-rating HTML string (read-only display).
 */
function renderStars(float $avg, int $max = 5): string
{
    $html = '<span class="stars">';
    for ($i = 1; $i <= $max; $i++) {
        $html .= $i <= round($avg) ? '★' : '☆';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Flash message helper – store in session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Render and clear any stored flash message.
 */
function renderFlash(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $type = e($f['type']);
        $msg  = e($f['message']);
        echo "<div class=\"alert alert-{$type}\">{$msg}</div>";
    }
}
