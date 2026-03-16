<?php
// ─────────────────────────────────────────
//  app/admin/dashboard.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';
requireRole('admin');

// ── User Statistics ──────────────────────
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalUsers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'");
$totalAdmins = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'manager'");
$totalManagers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$totalRegularUsers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE is_verified = 0");
$unverifiedUsers = $stmt->fetch()['total'];

// ── CR & Rating Statistics ────────────────
$stmt = $pdo->query("SELECT COUNT(*) as total FROM comfort_rooms");
$totalCRs = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM ratings");
$totalRatings = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT ROUND(AVG(stars), 2) as avg FROM ratings");
$avgRating = $stmt->fetch()['avg'] ?? 0;

// ── Charts: Daily Activity (7 days) ──────
$stmt = $pdo->query("
    SELECT DATE(created_at) as date, COUNT(*) as count
    FROM activity_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$dailyActivity = $stmt->fetchAll();

// ── Charts: Top Actions (30 days) ────────
$stmt = $pdo->query("
    SELECT action, COUNT(*) as count
    FROM activity_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY action
    ORDER BY count DESC
    LIMIT 10
");
$actionStats = $stmt->fetchAll();

// ── Charts: Rating Distribution ──────────
$stmt = $pdo->query("
    SELECT stars, COUNT(*) as count
    FROM ratings
    GROUP BY stars
    ORDER BY stars ASC
");
$ratingDist = $stmt->fetchAll();

// ── Charts: Top-rated CRs ─────────────────
$stmt = $pdo->query("
    SELECT cr.name, ROUND(AVG(r.stars), 1) as avg_rating, COUNT(r.id) as total_ratings
    FROM comfort_rooms cr
    LEFT JOIN ratings r ON cr.id = r.comfort_room_id
    GROUP BY cr.id, cr.name
    ORDER BY avg_rating DESC
    LIMIT 8
");
$topCRs = $stmt->fetchAll();

// ── Data Tables: All Users ────────────────
$allUsers = $pdo->query("
    SELECT id, name, email, role, is_verified, created_at
    FROM users
    ORDER BY created_at DESC
")->fetchAll();

// ── Data Tables: All CRs ─────────────────
$allCRs = $pdo->query("
    SELECT cr.id, cr.name, cr.location_name,
           ROUND(AVG(r.stars), 1) as avg_rating,
           COUNT(r.id) as total_ratings,
           u.email as manager_email,
           cr.created_at
    FROM comfort_rooms cr
    LEFT JOIN ratings r ON cr.id = r.comfort_room_id
    LEFT JOIN users u ON cr.created_by = u.id
    GROUP BY cr.id
    ORDER BY cr.created_at DESC
")->fetchAll();

// ── Data Tables: Recent Ratings ──────────
$recentRatings = $pdo->query("
    SELECT r.id, u.email, cr.name as cr_name, r.stars, r.comment, r.created_at
    FROM ratings r
    JOIN users u ON r.user_id = u.id
    JOIN comfort_rooms cr ON r.comfort_room_id = cr.id
    ORDER BY r.created_at DESC
    LIMIT 50
")->fetchAll();

renderHeader('Admin Dashboard');
?>

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">

<!-- Navbar -->
<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/admin/dashboard.php" class="active">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/index.php">Comfort Rooms</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<div class="info-box">
    <strong>Welcome, <?php echo e($_SESSION['email']); ?></strong> &nbsp;
    <span class="badge badge-admin">Admin</span>
</div>

<?php renderFlash(); ?>

<h1>Admin Dashboard</h1>

<!-- ── Stat Cards ───────────────────────── -->
<h2>System Statistics</h2>
<div class="stat-grid">
    <div class="stat-card" style="background:linear-gradient(135deg,#667eea,#764ba2)">
        <h3><?php echo $totalUsers; ?></h3><p>Total Users</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#f093fb,#f5576c)">
        <h3><?php echo $totalAdmins; ?></h3><p>Admins</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#fad0c4,#ffd1ff);color:#333">
        <h3><?php echo $totalManagers; ?></h3><p>Managers</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#a1c4fd,#c2e9fb);color:#333">
        <h3><?php echo $totalRegularUsers; ?></h3><p>Regular Users</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#ffecd2,#fcb69f);color:#333">
        <h3><?php echo $unverifiedUsers; ?></h3><p>Unverified</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#43e97b,#38f9d7);color:#333">
        <h3><?php echo $totalCRs; ?></h3><p>Comfort Rooms</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#fa709a,#fee140)">
        <h3><?php echo $totalRatings; ?></h3><p>Total Ratings</p>
    </div>
    <div class="stat-card" style="background:linear-gradient(135deg,#f9d423,#f83600)">
        <h3><?php echo $avgRating ? number_format($avgRating, 1) . '★' : 'N/A'; ?></h3><p>Overall Avg Rating</p>
    </div>
</div>

<!-- ── Charts ────────────────────────────── -->
<h2>Analytics</h2>
<div class="chart-grid">
    <div class="chart-container">
        <h3>Daily Activity (Last 7 Days)</h3>
        <canvas id="dailyChart"></canvas>
    </div>
    <div class="chart-container">
        <h3>Top Actions (Last 30 Days)</h3>
        <canvas id="actionChart"></canvas>
    </div>
    <div class="chart-container">
        <h3>Rating Distribution (1–5 Stars)</h3>
        <canvas id="ratingDistChart"></canvas>
    </div>
    <div class="chart-container">
        <h3>Top-Rated Comfort Rooms</h3>
        <canvas id="topCRChart"></canvas>
    </div>
</div>

<!-- ── Data Tables ───────────────────────── -->
<div class="card">
    <h2>All Users</h2>
    <div class="table-wrapper">
        <table id="usersTable" class="cr-table display responsive">
            <thead>
                <tr>
                    <th>ID</th><th>Name</th><th>Email</th>
                    <th>Role</th><th>Verified</th><th>Created</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allUsers as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo e($u['name'] ?? '—'); ?></td>
                    <td><?php echo e($u['email']); ?></td>
                    <td><span class="badge badge-<?php echo e($u['role']); ?>"><?php echo strtoupper(e($u['role'])); ?></span></td>
                    <td><?php echo $u['is_verified'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-failed">No</span>'; ?></td>
                    <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>All Comfort Rooms</h2>
    <div class="table-wrapper">
        <table id="crsTable" class="cr-table display responsive">
            <thead>
                <tr>
                    <th>ID</th><th>Name</th><th>Location</th>
                    <th>Avg Rating</th><th>Total Ratings</th>
                    <th>Manager</th><th>Created</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allCRs as $cr): ?>
                <tr>
                    <td><?php echo $cr['id']; ?></td>
                    <td><?php echo e($cr['name']); ?></td>
                    <td><?php echo e($cr['location_name'] ?? '—'); ?></td>
                    <td><?php echo $cr['avg_rating'] ? renderStars((float)$cr['avg_rating']) . ' ' . $cr['avg_rating'] : '—'; ?></td>
                    <td><?php echo $cr['total_ratings']; ?></td>
                    <td><?php echo e($cr['manager_email'] ?? '—'); ?></td>
                    <td><?php echo date('M d, Y', strtotime($cr['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Recent Ratings</h2>
    <div class="table-wrapper">
        <table id="ratingsTable" class="cr-table display responsive">
            <thead>
                <tr>
                    <th>ID</th><th>User</th><th>Comfort Room</th>
                    <th>Stars</th><th>Comment</th><th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentRatings as $r): ?>
                <tr>
                    <td><?php echo $r['id']; ?></td>
                    <td><?php echo e($r['email']); ?></td>
                    <td><?php echo e($r['cr_name']); ?></td>
                    <td><?php echo renderStars((int)$r['stars']); ?></td>
                    <td><?php echo e($r['comment'] ?? '—'); ?></td>
                    <td><?php echo date('M d, Y', strtotime($r['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
$(document).ready(function() {
    $('#usersTable, #crsTable, #ratingsTable').DataTable({
        responsive: true, pageLength: 10,
        lengthMenu: [[10, 25, 50], [10, 25, 50]]
    });
});

const dailyData  = <?php echo json_encode($dailyActivity); ?>;
const actionData = <?php echo json_encode($actionStats); ?>;
const ratingDist = <?php echo json_encode($ratingDist); ?>;
const topCRData  = <?php echo json_encode($topCRs); ?>;

// Daily Activity
new Chart(document.getElementById('dailyChart'), {
    type: 'line',
    data: {
        labels: dailyData.map(d => d.date),
        datasets: [{
            label: 'Activities',
            data: dailyData.map(d => d.count),
            borderColor: '#667eea',
            backgroundColor: 'rgba(102,126,234,0.1)',
            tension: 0.4, fill: true
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// Action Distribution
new Chart(document.getElementById('actionChart'), {
    type: 'bar',
    data: {
        labels: actionData.map(d => d.action),
        datasets: [{
            label: 'Count',
            data: actionData.map(d => d.count),
            backgroundColor: ['#667eea','#f093fb','#43e97b','#fa709a','#ffecd2','#f5576c','#a1c4fd','#fad0c4','#f9d423','#38f9d7']
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// Rating Distribution
const rdLabels = [1,2,3,4,5].map(s => s + ' Star' + (s>1?'s':''));
const rdMap    = {};
ratingDist.forEach(r => rdMap[r.stars] = parseInt(r.count));
new Chart(document.getElementById('ratingDistChart'), {
    type: 'bar',
    data: {
        labels: rdLabels,
        datasets: [{
            label: 'Ratings',
            data: [1,2,3,4,5].map(s => rdMap[s] || 0),
            backgroundColor: ['#ef4444','#f97316','#eab308','#84cc16','#22c55e']
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// Top CRs
new Chart(document.getElementById('topCRChart'), {
    type: 'bar',
    data: {
        labels: topCRData.map(d => d.name),
        datasets: [{
            label: 'Avg Rating',
            data: topCRData.map(d => d.avg_rating),
            backgroundColor: '#f59e0b'
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { x: { min: 0, max: 5 } }
    }
});
</script>

<?php renderFooter(); ?>
