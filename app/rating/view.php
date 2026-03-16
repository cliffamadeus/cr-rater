<?php
// ─────────────────────────────────────────
//  app/rating/view.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
requireRole('user');

$userId = $_SESSION['user_id'];
$crId   = (int)($_GET['cr_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM comfort_rooms WHERE id = ?");
$stmt->execute([$crId]);
$cr = $stmt->fetch();

if (!$cr) {
    setFlash('error', 'Comfort room not found.');
    header('Location: ' . BASE_URL . '/app/user/dashboard.php');
    exit;
}

// Aggregate
$stmt = $pdo->prepare("
    SELECT ROUND(AVG(stars), 2) as avg, COUNT(*) as total FROM ratings WHERE comfort_room_id = ?
");
$stmt->execute([$crId]);
$agg = $stmt->fetch();

// Distribution
$stmt = $pdo->prepare("
    SELECT stars, COUNT(*) as count FROM ratings WHERE comfort_room_id = ? GROUP BY stars ORDER BY stars DESC
");
$stmt->execute([$crId]);
$dist = $stmt->fetchAll();
$distMap = array_column($dist, 'count', 'stars');

// All ratings
$stmt = $pdo->prepare("
    SELECT r.stars, r.comment, r.created_at, u.email
    FROM ratings r
    JOIN users u ON r.user_id = u.id
    WHERE r.comfort_room_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$crId]);
$allRatings = $stmt->fetchAll();

// My rating
$stmt = $pdo->prepare("SELECT * FROM ratings WHERE user_id = ? AND comfort_room_id = ?");
$stmt->execute([$userId, $crId]);
$myRating = $stmt->fetch();

renderHeader(e($cr['name']));
?>

<?php if ($cr['latitude'] && $cr['longitude']): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<?php endif; ?>

<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/user/dashboard.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<h1><?php echo e($cr['name']); ?></h1>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start">
    <div>
        <div class="card">
            <p style="color:#64748b">📍 <?php echo e($cr['location_name'] ?? 'No location set'); ?></p>
            <?php if ($cr['description']): ?>
                <p style="margin-top:10px"><?php echo e($cr['description']); ?></p>
            <?php endif; ?>

            <?php if ($cr['latitude'] && $cr['longitude']): ?>
                <div id="cr-map" style="margin-top:16px"></div>
            <?php endif; ?>
        </div>

        <!-- Rating Summary -->
        <div class="card">
            <h2>Overall Rating</h2>
            <?php if ($agg['total'] > 0): ?>
                <div style="font-size:3rem;font-weight:700;color:#f59e0b"><?php echo number_format($agg['avg'], 1); ?></div>
                <?php echo renderStars((float)$agg['avg']); ?>
                <p style="color:#64748b;margin-top:4px"><?php echo $agg['total']; ?> rating(s)</p>

                <div style="margin-top:16px">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                    <?php $cnt = (int)($distMap[$s] ?? 0); $pct = $agg['total'] ? round($cnt/$agg['total']*100) : 0; ?>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;font-size:0.85rem">
                        <span style="width:40px;color:#64748b"><?php echo $s; ?> ★</span>
                        <div style="flex:1;background:#e2e8f0;border-radius:4px;height:8px">
                            <div style="width:<?php echo $pct; ?>%;background:#f59e0b;height:100%;border-radius:4px"></div>
                        </div>
                        <span style="width:36px;color:#64748b"><?php echo $pct; ?>%</span>
                    </div>
                <?php endfor; ?>
                </div>
            <?php else: ?>
                <p style="color:#94a3b8">No ratings yet. Be the first!</p>
            <?php endif; ?>

            <div style="margin-top:16px">
                <a href="<?php echo BASE_URL; ?>/app/rating/rate.php?cr_id=<?php echo $crId; ?>" class="btn btn-primary">
                    <?php echo $myRating ? '✏️ Update My Rating' : '⭐ Rate This CR'; ?>
                </a>
            </div>
        </div>
    </div>

    <!-- My Rating Sidebar -->
    <div>
        <?php if ($myRating): ?>
        <div class="card" style="border-top:4px solid #3b82f6">
            <h2>My Rating</h2>
            <?php echo renderStars((int)$myRating['stars']); ?>
            <p style="font-size:1.5rem;font-weight:700;color:#3b82f6"><?php echo $myRating['stars']; ?>/5</p>
            <?php if ($myRating['comment']): ?>
                <p style="font-style:italic;color:#475569;margin-top:8px">"<?php echo e($myRating['comment']); ?>"</p>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/app/rating/rate.php?cr_id=<?php echo $crId; ?>" class="btn btn-warning btn-sm" style="margin-top:12px">Edit</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- All Ratings -->
<?php if (!empty($allRatings)): ?>
<div class="card">
    <h2>All Reviews</h2>
    <?php foreach ($allRatings as $r): ?>
        <div style="border-bottom:1px solid #e2e8f0;padding:12px 0">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px">
                <span><?php echo renderStars((int)$r['stars']); ?></span>
                <span style="font-size:0.8rem;color:#94a3b8"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></span>
            </div>
            <p style="font-size:0.85rem;color:#64748b"><?php echo e($r['email']); ?></p>
            <?php if ($r['comment']): ?>
                <p style="margin-top:4px"><?php echo e($r['comment']); ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($cr['latitude'] && $cr['longitude']): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('cr-map').setView([<?php echo $cr['latitude']; ?>, <?php echo $cr['longitude']; ?>], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '© OpenStreetMap contributors'
}).addTo(map);
L.marker([<?php echo $cr['latitude']; ?>, <?php echo $cr['longitude']; ?>])
 .addTo(map)
 .bindPopup('<?php echo e(addslashes($cr['name'])); ?>')
 .openPopup();
</script>
<?php endif; ?>

<?php renderFooter(); ?>
