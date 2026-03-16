<?php
// ─────────────────────────────────────────
//  app/comfort-rooms/create.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';
requireRole('manager');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = trim($_POST['name']          ?? '');
    $description  = trim($_POST['description']   ?? '');
    $locationName = trim($_POST['location_name'] ?? '');
    $latitude     = $_POST['latitude']  !== '' ? (float)$_POST['latitude']  : null;
    $longitude    = $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;

    if (!$name) $errors[] = 'Comfort room name is required.';
    if ($latitude  !== null && ($latitude  < -90  || $latitude  > 90))  $errors[] = 'Invalid latitude.';
    if ($longitude !== null && ($longitude < -180 || $longitude > 180)) $errors[] = 'Invalid longitude.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO comfort_rooms (name, description, location_name, latitude, longitude, created_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $description, $locationName, $latitude, $longitude, $_SESSION['user_id']]);

        logActivity($pdo, 'add_cr', 'success');
        setFlash('success', 'Comfort room "' . $name . '" created successfully.');
        header('Location: ' . BASE_URL . '/app/comfort-rooms/index.php');
        exit;
    }
}

renderHeader('Add Comfort Room');
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/manager/dashboard.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/comfort-rooms/index.php">Comfort Rooms</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<h1>Add New Comfort Room</h1>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?php echo e($err); ?></div>
<?php endforeach; ?>

<div class="card">
    <form method="POST">
        <div class="form-group">
            <label for="name">Comfort Room Name *</label>
            <input type="text" id="name" name="name" value="<?php echo e($_POST['name'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?php echo e($_POST['description'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label for="location_name">Location / Address</label>
            <input type="text" id="location_name" name="location_name" value="<?php echo e($_POST['location_name'] ?? ''); ?>"
                   placeholder="e.g. SM Mall, Pasay City">
        </div>

        <div class="form-group">
            <label>Pin on Map <small style="font-weight:400;color:#64748b">(click the map to set coordinates)</small></label>
            <div id="cr-map"></div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group">
                <label for="latitude">Latitude</label>
                <input type="text" id="latitude" name="latitude" value="<?php echo e($_POST['latitude'] ?? ''); ?>" placeholder="e.g. 14.5354" readonly>
            </div>
            <div class="form-group">
                <label for="longitude">Longitude</label>
                <input type="text" id="longitude" name="longitude" value="<?php echo e($_POST['longitude'] ?? ''); ?>" placeholder="e.g. 120.9832" readonly>
            </div>
        </div>

        <div style="display:flex;gap:12px">
            <button type="submit" class="btn btn-success">Save Comfort Room</button>
            <a href="index.php" class="btn" style="background:#e2e8f0;color:#334155">Cancel</a>
        </div>
    </form>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const defaultLat = <?php echo json_encode($_POST['latitude']  ?? 14.5995); ?>;
const defaultLng = <?php echo json_encode($_POST['longitude'] ?? 120.9842); ?>;

const map    = L.map('cr-map').setView([defaultLat, defaultLng], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

let marker = null;

// Pre-place marker if values exist
if (<?php echo !empty($_POST['latitude']) ? 'true' : 'false'; ?>) {
    marker = L.marker([defaultLat, defaultLng]).addTo(map);
}

map.on('click', function(e) {
    const { lat, lng } = e.latlng;
    document.getElementById('latitude').value  = lat.toFixed(6);
    document.getElementById('longitude').value = lng.toFixed(6);
    if (marker) marker.remove();
    marker = L.marker([lat, lng]).addTo(map);
});
</script>

<?php renderFooter(); ?>
