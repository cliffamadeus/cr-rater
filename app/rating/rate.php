<?php
// ─────────────────────────────────────────
//  app/rating/rate.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';
requireRole('user');

$userId = $_SESSION['user_id'];
$crId   = (int)($_GET['cr_id'] ?? 0);

// Fetch CR
$stmt = $pdo->prepare("SELECT * FROM comfort_rooms WHERE id = ?");
$stmt->execute([$crId]);
$cr = $stmt->fetch();

if (!$cr) {
    setFlash('error', 'Comfort room not found.');
    header('Location: ' . BASE_URL . '/app/user/dashboard.php');
    exit;
}

// Existing rating?
$stmt = $pdo->prepare("SELECT * FROM ratings WHERE user_id = ? AND comfort_room_id = ?");
$stmt->execute([$userId, $crId]);
$existing = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stars   = (int)($_POST['stars']   ?? 0);
    $comment = trim($_POST['comment']  ?? '');

    if ($stars < 1 || $stars > 5) $errors[] = 'Please select a rating between 1 and 5 stars.';

    if (empty($errors)) {
        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE ratings SET stars = ?, comment = ? WHERE user_id = ? AND comfort_room_id = ?
            ");
            $stmt->execute([$stars, $comment, $userId, $crId]);
            logActivity($pdo, 'update_rating', 'success');
            setFlash('success', 'Your rating was updated!');
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO ratings (comfort_room_id, user_id, stars, comment) VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$crId, $userId, $stars, $comment]);
            logActivity($pdo, 'submit_rating', 'success');
            setFlash('success', 'Thank you! Your rating was submitted.');
        }
        header('Location: ' . BASE_URL . '/app/user/dashboard.php');
        exit;
    }
}

$currentStars   = $_POST['stars']   ?? ($existing['stars']   ?? 0);
$currentComment = $_POST['comment'] ?? ($existing['comment'] ?? '');

renderHeader('Rate Comfort Room');
?>

<nav class="navbar">
    <a class="navbar-brand" href="#">🚻 <?php echo APP_NAME; ?></a>
    <div class="navbar-nav">
        <a href="<?php echo BASE_URL; ?>/app/user/dashboard.php">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>/app/auth/signout.php">Logout</a>
    </div>
</nav>

<h1><?php echo $existing ? 'Update Rating' : 'Rate Comfort Room'; ?></h1>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?php echo e($err); ?></div>
<?php endforeach; ?>

<div class="card" style="max-width:520px">
    <h2><?php echo e($cr['name']); ?></h2>
    <?php if ($cr['location_name']): ?>
        <p style="color:#64748b;margin-bottom:16px">📍 <?php echo e($cr['location_name']); ?></p>
    <?php endif; ?>
    <?php if ($cr['description']): ?>
        <p style="margin-bottom:16px"><?php echo e($cr['description']); ?></p>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Your Rating *</label>
            <div class="star-input" id="starInput">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" id="star<?php echo $i; ?>" name="stars" value="<?php echo $i; ?>"
                           <?php echo (int)$currentStars === $i ? 'checked' : ''; ?>>
                    <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> star<?php echo $i > 1 ? 's' : ''; ?>">★</label>
                <?php endfor; ?>
            </div>
            <p id="starLabel" style="font-size:0.85rem;color:#64748b;margin-top:6px">
                <?php echo $currentStars ? $currentStars . ' star' . ($currentStars != 1 ? 's' : '') : 'Click to rate'; ?>
            </p>
        </div>

        <div class="form-group">
            <label for="comment">Comment <span style="font-weight:400;color:#94a3b8">(optional)</span></label>
            <textarea id="comment" name="comment" rows="3" placeholder="Share your experience..."><?php echo e($currentComment); ?></textarea>
        </div>

        <div style="display:flex;gap:12px">
            <button type="submit" class="btn btn-success">
                <?php echo $existing ? '💾 Update Rating' : '⭐ Submit Rating'; ?>
            </button>
            <a href="<?php echo BASE_URL; ?>/app/user/dashboard.php" class="btn" style="background:#e2e8f0;color:#334155">Cancel</a>
        </div>
    </form>
</div>

<script>
const labels = ['','Terrible','Poor','Average','Good','Excellent'];
document.querySelectorAll('#starInput input').forEach(radio => {
    radio.addEventListener('change', function() {
        document.getElementById('starLabel').textContent =
            this.value + ' star' + (this.value > 1 ? 's' : '') + ' – ' + labels[this.value];
    });
});
</script>

<?php renderFooter(); ?>
