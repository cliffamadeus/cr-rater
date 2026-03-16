<?php
// ─────────────────────────────────────────
//  config/config.php
// ─────────────────────────────────────────
define('BASE_URL', 'http://localhost/cr-rating-app');
define('APP_NAME', 'CR Rating App');

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'cr_rating_app');
define('DB_USER', 'root');
define('DB_PASS', '');

// PDO connection
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
