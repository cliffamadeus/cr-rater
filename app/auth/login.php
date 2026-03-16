<?php
// ─────────────────────────────────────────
//  app/auth/login.php
// ─────────────────────────────────────────
require_once '../../config/config.php';
require_once '../../config/functions.php';
require_once '../../includes/activity-logger.php';

// Redirect already-logged-in users
if (!empty($_SESSION['user_id'])) {
    redirectToDashboard();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'] ?? $user['email'];

            logActivity($pdo, 'login', 'success', $user['id'], $user['email']);
            redirectToDashboard();
        } else {
            logActivity($pdo, 'login', 'failed', null, $email);
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-box { background: #fff; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,0.1); padding: 36px; width: 100%; max-width: 400px; }
        .login-box h1 { font-size: 1.5rem; text-align: center; margin-bottom: 6px; }
        .login-box p  { text-align: center; color: #64748b; margin-bottom: 24px; font-size: 0.9rem; }
        .btn-block { width: 100%; text-align: center; }
    </style>
</head>
<body>
<div class="login-box">
    <h1>🚻 <?php echo APP_NAME; ?></h1>
    <p>Sign in to your account</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>
</div>
</body>
</html>
