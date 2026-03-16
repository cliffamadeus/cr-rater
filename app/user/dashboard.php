<?php
// ─────────────────────────────────────────
//  app/user/dashboard.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
requireRole('user');

$userId = $_SESSION['user_id'];

// ── Stats ────────────────────────────────
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM ratings WHERE user_id = ?");
$stmt->execute([$userId]);
$myRatingCount = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM comfort_rooms");
$totalCRs = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT ROUND(AVG(stars), 1) as avg FROM ratings WHERE user_id = ?");
$stmt->execute([$userId]);
$myAvgRating = $stmt->fetch()['avg'] ?? 0;

// ── All CRs with avg rating ───────────────
$stmt = $pdo->prepare("
    SELECT cr.*,
           ROUND(AVG(r.stars), 1) as avg_rating,
           COUNT(r.id) as total_ratings,
           my.stars as my_rating
    FROM comfort_rooms cr
    LEFT JOIN ratings r  ON cr.id = r.comfort_room_id
    LEFT JOIN ratings my ON cr.id = my.comfort_room_id AND my.user_id = ?
    GROUP BY cr.id
    ORDER BY avg_rating DESC
");
$stmt->execute([$userId]);
$allCRs = $stmt->fetchAll();

// ── My Rating History ────────────────────
$stmt = $pdo->prepare("
    SELECT r.*, cr.name as cr_name, cr.location_name
    FROM ratings r
    JOIN comfort_rooms cr ON r.comfort_room_id = cr.id
    WHERE r.user_id = ?
    ORDER BY r.updated_at DESC
");
$stmt->execute([$userId]);
$myRatings = $stmt->fetchAll();

renderHeader('User Dashboard');
?>

<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/user/dashboard.php" class="active">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<div class="info-box">
    <strong>Welcome, <?php echo e($_SESSION['name'] ?? $_SESSION['email']); ?></strong> &nbsp;
    <span class="badge badge-user">User</span>
</div>

<?php renderFlash(); ?>

<h1>User Dashboard</h1>

<!-- ── Stat Cards ───────────────────────── -->
<div class="stat-grid">
    <div class="stat-card" style="background:linear-gradient(135deg,#43e97b,#38f9d7);color:#333">
        <h3><?php echo $totalCRs; ?></h3><p>Available Comfort Rooms</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#66bb6a,#43a047)">
        <h3><?php echo $myRatingCount; ?></h3><p>My Ratings</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#f9d423,#f83600)">
        <h3><?php echo $myAvgRating ? $myAvgRating . '★' : 'N/A'; ?></h3><p>My Avg Rating Given</p>
    </div>
</div>

<!-- ── Browse Comfort Rooms ──────────────── -->
<h2>Browse Comfort Rooms</h2>
<div class="cr-grid">
<?php foreach ($allCRs as $cr): ?>
    <div class="cr-card">
        <h3><?php echo e($cr['name']); ?></h3>
        <p>📍 <?php echo e($cr['location_name'] ?? 'No location set'); ?></p>
        <?php if ($cr['avg_rating']): ?>
            <div class="avg-rating"><?php echo $cr['avg_rating']; ?> ★</div>
            <p style="font-size:0.8rem;color:#64748b"><?php echo $cr['total_ratings']; ?> rating(s)</p>
        <?php else: ?>
            <p style="color:#94a3b8">No ratings yet</p>
        <?php endif; ?>
        <?php if ($cr['my_rating']): ?>
            <p style="font-size:0.8rem;color:#059669;margin-top:6px">You rated: <?php echo renderStars((int)$cr['my_rating']); ?></p>
            <a href="<?php echo BASE_URL; ?>/app/rating/rate.php?cr_id=<?php echo $cr['id']; ?>" class="btn btn-warning btn-sm" style="margin-top:8px">Update Rating</a>
        <?php else: ?>
            <a href="<?php echo BASE_URL; ?>/app/rating/rate.php?cr_id=<?php echo $cr['id']; ?>" class="btn btn-primary btn-sm" style="margin-top:8px">Rate Now</a>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>/app/rating/view.php?cr_id=<?php echo $cr['id']; ?>" class="btn btn-sm" style="background:#e2e8f0;color:#334155;margin-top:4px">View Details</a>
    </div>
<?php endforeach; ?>
</div>

<!-- ── My Rating History ─────────────────── -->
<?php if (!empty($myRatings)): ?>
<div class="card">
    <h2>My Rating History</h2>
    <div class="table-wrapper">
        <table class="cr-table">
            <thead>
                <tr><th>Comfort Room</th><th>Location</th><th>Stars</th><th>Comment</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($myRatings as $r): ?>
                <tr>
                    <td><?php echo e($r['cr_name']); ?></td>
                    <td><?php echo e($r['location_name'] ?? '—'); ?></td>
                    <td><?php echo renderStars((int)$r['stars']); ?></td>
                    <td><?php echo e($r['comment'] ?? '—'); ?></td>
                    <td><?php echo date('M d, Y', strtotime($r['updated_at'])); ?></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>/app/rating/rate.php?cr_id=<?php echo $r['comfort_room_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
