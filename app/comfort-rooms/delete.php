<?php
// ─────────────────────────────────────────
//  app/comfort-rooms/delete.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';
requireRole('manager');

$managerId = $_SESSION['user_id'];
$id        = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM comfort_rooms WHERE id = ? AND created_by = ?");
$stmt->execute([$id, $managerId]);
$cr = $stmt->fetch();

if (!$cr) {
    setFlash('error', 'Comfort room not found or you do not have permission to delete it.');
} else {
    $stmt = $pdo->prepare("DELETE FROM comfort_rooms WHERE id = ? AND created_by = ?");
    $stmt->execute([$id, $managerId]);
    logActivity($pdo, 'delete_cr', 'success');
    setFlash('success', 'Comfort room "' . $cr['name'] . '" deleted.');
}

header('Location: ' . BASE_URL . '/app/comfort-rooms/index.php');
exit;
