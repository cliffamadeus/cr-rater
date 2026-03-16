<?php
// ─────────────────────────────────────────
//  app/manager/dashboard.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';
requireRole('manager');

$managerId = $_SESSION['user_id'];

// ── CRs managed by this manager ──────────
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
$myCRs = $stmt->fetchAll();

$totalMyCRs     = count($myCRs);
$totalMyRatings = array_sum(array_column($myCRs, 'total_ratings'));
$myAvgRating    = $totalMyRatings
    ? round(array_sum(array_map(
        fn($cr) => (float)$cr['avg_rating'] * (int)$cr['total_ratings'], $myCRs
      )) / $totalMyRatings, 1)
    : 0;

// ── Recent ratings on managed CRs ────────
$stmt = $pdo->prepare("
    SELECT r.stars, r.comment, r.created_at,
           u.email as rater_email,
           cr.name  as cr_name
    FROM ratings r
    JOIN comfort_rooms cr ON r.comfort_room_id = cr.id
    JOIN users u ON r.user_id = u.id
    WHERE cr.created_by = ?
    ORDER BY r.created_at DESC
    LIMIT 20
");
$stmt->execute([$managerId]);
$recentRatings = $stmt->fetchAll();

// ── Chart: ratings per CR ─────────────────
$crChartLabels = array_column($myCRs, 'name');
$crChartData   = array_column($myCRs, 'avg_rating');

renderHeader('Manager Dashboard');
?>

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">

<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/manager/dashboard.php" class="active">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/index.php">Manage CRs</a>
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/create.php">+ Add CR</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<div class="info-box">
    <strong>Welcome, <?php echo e($_SESSION['email']); ?></strong> &nbsp;
    <span class="badge badge-manager">Manager</span>
</div>

<?php renderFlash(); ?>

<h1>Manager Dashboard</h1>

<!-- ── Stat Cards ───────────────────────── -->
<h2>My Comfort Room Statistics</h2>
<div class="stat-grid">
    <div class="stat-card" style="background:linear-gradient(135deg,#66bb6a,#43a047)">
        <h3><?php echo $totalMyCRs; ?></h3><p>My Comfort Rooms</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#42a5f5,#1976d2)">
        <h3><?php echo $totalMyRatings; ?></h3><p>Total Ratings Received</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#f9d423,#f83600)">
        <h3><?php echo $myAvgRating ? $myAvgRating . '★' : 'N/A'; ?></h3><p>Average Rating</p>
    </div>
</div>

<!-- ── Chart ─────────────────────────────── -->
<?php if ($totalMyCRs > 0): ?>
<div class="chart-grid">
    <div class="chart-container">
        <h3>Average Rating per Comfort Room</h3>
        <canvas id="crRatingChart"></canvas>
    </div>
    <div class="chart-container">
        <h3>Total Ratings per Comfort Room</h3>
        <canvas id="crCountChart"></canvas>
    </div>
</div>
<?php endif; ?>

<!-- ── My CRs Table ──────────────────────── -->
<div class="card">
    <h2>My Comfort Rooms &nbsp;
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/create.php" class="btn btn-primary btn-sm">+ Add New</a>
    </h2>
    <div class="table-wrapper">
        <table id="myCRsTable" class="cr-table display">
            <thead>
                <tr>
                    <th>Name</th><th>Location</th>
                    <th>Avg Rating</th><th>Ratings</th>
                    <th>Created</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($myCRs as $cr): ?>
                <tr>
                    <td><?php echo e($cr['name']); ?></td>
                    <td><?php echo e($cr['location_name'] ?? '—'); ?></td>
                    <td><?php echo $cr['avg_rating'] ? renderStars((float)$cr['avg_rating']) . ' ' . $cr['avg_rating'] : '—'; ?></td>
                    <td><?php echo $cr['total_ratings']; ?></td>
                    <td><?php echo date('M d, Y', strtotime($cr['created_at'])); ?></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/edit.php?id=<?php echo $cr['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/delete.php?id=<?php echo $cr['id']; ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete this comfort room?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── Recent Ratings on My CRs ──────────── -->
<div class="card">
    <h2>Recent Ratings on My CRs</h2>
    <?php if (empty($recentRatings)): ?>
        <p style="color:#64748b">No ratings yet.</p>
    <?php else: ?>
    <div class="table-wrapper">
        <table id="ratingsTable" class="cr-table display">
            <thead>
                <tr><th>CR Name</th><th>User</th><th>Stars</th><th>Comment</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentRatings as $r): ?>
                <tr>
                    <td><?php echo e($r['cr_name']); ?></td>
                    <td><?php echo e($r['rater_email']); ?></td>
                    <td><?php echo renderStars((int)$r['stars']); ?></td>
                    <td><?php echo e($r['comment'] ?? '—'); ?></td>
                    <td><?php echo date('M d, Y', strtotime($r['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
$(document).ready(function() {
    $('#myCRsTable, #ratingsTable').DataTable({ pageLength: 10 });
});

<?php if ($totalMyCRs > 0): ?>
const crLabels  = <?php echo json_encode($crChartLabels); ?>;
const crAvgData = <?php echo json_encode(array_map('floatval', $crChartData)); ?>;
const crCntData = <?php echo json_encode(array_map('intval', array_column($myCRs, 'total_ratings'))); ?>;

new Chart(document.getElementById('crRatingChart'), {
    type: 'bar',
    data: {
        labels: crLabels,
        datasets: [{ label: 'Avg Rating', data: crAvgData, backgroundColor: '#f59e0b' }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 5 } } }
});

new Chart(document.getElementById('crCountChart'), {
    type: 'bar',
    data: {
        labels: crLabels,
        datasets: [{ label: 'Total Ratings', data: crCntData, backgroundColor: '#3b82f6' }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>
</script>

<?php renderFooter(); ?>
