<?php
// ─────────────────────────────────────────
//  app/comfort-rooms/index.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
requireRole('manager');

$managerId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT cr.*,
           ROUND(AVG(r.stars), 1) as avg_rating,
           COUNT(r.id) as total_ratings
    FROM comfort_rooms cr
    LEFT JOIN ratings r ON cr.id = r.comfort_room_id
    WHERE cr.created_by = ?
    GROUP BY cr.id
    ORDER BY cr.created_at DESC
");
$stmt->execute([$managerId]);
$crs = $stmt->fetchAll();

renderHeader('Manage Comfort Rooms');
?>

<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/manager/dashboard.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/index.php" class="active">Comfort Rooms</a>
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/create.php">+ Add CR</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<?php renderFlash(); ?>

<h1>My Comfort Rooms</h1>
<a href="<?php echo BASE_URL; ?>/app/comfort-rooms/create.php" class="btn btn-primary" style="margin-bottom:20px">+ Add New Comfort Room</a>

<?php if (empty($crs)): ?>
    <div class="card"><p style="color:#64748b">You have not added any comfort rooms yet.</p></div>
<?php else: ?>
<div class="card">
    <div class="table-wrapper">
        <table class="cr-table">
            <thead>
                <tr>
                    <th>Name</th><th>Location</th><th>Lat / Lng</th>
                    <th>Avg Rating</th><th>Ratings</th><th>Created</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($crs as $cr): ?>
                <tr>
                    <td><?php echo e($cr['name']); ?></td>
                    <td><?php echo e($cr['location_name'] ?? '—'); ?></td>
                    <td>
                        <?php if ($cr['latitude'] && $cr['longitude']): ?>
                            <small><?php echo $cr['latitude']; ?>, <?php echo $cr['longitude']; ?></small>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?php echo $cr['avg_rating'] ? renderStars((float)$cr['avg_rating']) . ' ' . $cr['avg_rating'] : '—'; ?></td>
                    <td><?php echo $cr['total_ratings']; ?></td>
                    <td><?php echo date('M d, Y', strtotime($cr['created_at'])); ?></td>
                    <td>
                        <a href="edit.php?id=<?php echo $cr['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="delete.php?id=<?php echo $cr['id']; ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Are you sure you want to delete <?php echo e(addslashes($cr['name'])); ?>?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
