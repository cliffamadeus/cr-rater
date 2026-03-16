<?php
// ─────────────────────────────────────────
//  includes/activity-logger.php
// ─────────────────────────────────────────

/**
 * Log a user action to the activity_logs table.
 *
 * @param PDO    $pdo
 * @param string $action   e.g. 'login', 'rate_cr', 'add_cr'
 * @param string $status   'success' | 'failed'
 * @param int|null $userId Override; defaults to session user_id
 * @param string|null $email Override; defaults to session email
 */
function logActivity(
    PDO $pdo,
    string $action,
    string $status = 'success',
    ?int $userId = null,
    ?string $email = null
): void {
    $userId = $userId ?? ($_SESSION['user_id'] ?? null);
    $email  = $email  ?? ($_SESSION['email']   ?? null);
    $ip     = $_SERVER['REMOTE_ADDR']     ?? null;
    $ua     = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, email, action, status, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $email, $action, $status, $ip, $ua]);
}
