<?php
// ─────────────────────────────────────────
//  app/comfort-rooms/edit.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';
requireRole('manager');

$managerId = $_SESSION['user_id'];
$id        = (int)($_GET['id'] ?? 0);

// Fetch + ownership check
$stmt = $pdo->prepare("SELECT * FROM comfort_rooms WHERE id = ? AND created_by = ?");
$stmt->execute([$id, $managerId]);
$cr = $stmt->fetch();

if (!$cr) {
    setFlash('error', 'Comfort room not found or you do not have permission to edit it.');
    header('Location: index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = trim($_POST['name']          ?? '');
    $description  = trim($_POST['description']   ?? '');
    $locationName = trim($_POST['location_name'] ?? '');
    $latitude     = $_POST['latitude']  !== '' ? (float)$_POST['latitude']  : null;
    $longitude    = $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;

    if (!$name) $errors[] = 'Comfort room name is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE comfort_rooms
            SET name = ?, description = ?, location_name = ?, latitude = ?, longitude = ?
            WHERE id = ? AND created_by = ?
        ");
        $stmt->execute([$name, $description, $locationName, $latitude, $longitude, $id, $managerId]);

        logActivity($pdo, 'edit_cr', 'success');
        setFlash('success', 'Comfort room updated successfully.');
        header('Location: index.php');
        exit;
    }

    // Re-populate from POST on error
    $cr = array_merge($cr, compact('name', 'description', 'locationName', 'latitude', 'longitude'));
}

renderHeader('Edit Comfort Room');
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/manager/dashboard.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/index.php">Comfort Rooms</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<h1>Edit Comfort Room</h1>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?php echo e($err); ?></div>
<?php endforeach; ?>

<div class="card">
    <form method="POST">
        <div class="form-group">
            <label for="name">Comfort Room Name *</label>
            <input type="text" id="name" name="name" value="<?php echo e($cr['name']); ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?php echo e($cr['description'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label for="location_name">Location / Address</label>
            <input type="text" id="location_name" name="location_name" value="<?php echo e($cr['location_name'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label>Pin on Map <small style="font-weight:400;color:#64748b">(click to reposition)</small></label>
            <div id="cr-map"></div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group">
                <label for="latitude">Latitude</label>
                <input type="text" id="latitude" name="latitude" value="<?php echo e($cr['latitude'] ?? ''); ?>" readonly>
            </div>
            <div class="form-group">
                <label for="longitude">Longitude</label>
                <input type="text" id="longitude" name="longitude" value="<?php echo e($cr['longitude'] ?? ''); ?>" readonly>
            </div>
        </div>

        <div style="display:flex;gap:12px">
            <button type="submit" class="btn btn-success">Update</button>
            <a href="index.php" class="btn" style="background:#e2e8f0;color:#334155">Cancel</a>
        </div>
    </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const initLat = <?php echo json_encode($cr['latitude']  ?? 14.5995); ?>;
const initLng = <?php echo json_encode($cr['longitude'] ?? 120.9842); ?>;

const map = L.map('cr-map').setView([initLat, initLng], 14);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '© OpenStreetMap contributors'
}).addTo(map);

let marker = L.marker([initLat, initLng]).addTo(map);

map.on('click', function(e) {
    const { lat, lng } = e.latlng;
    document.getElementById('latitude').value  = lat.toFixed(6);
    document.getElementById('longitude').value = lng.toFixed(6);
    marker.setLatLng([lat, lng]);
});
</script>

<?php renderFooter(); ?>
