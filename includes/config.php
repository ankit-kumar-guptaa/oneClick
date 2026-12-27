<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'oneclick_insurance');

// Site Configuration
define('SITE_URL', 'http://localhost/OneClick Insurance/');
define('SITE_NAME', 'OneClick Insurance');
define('SITE_EMAIL', 'support@oneclickinsurer.com');

// Security Configuration
define('ENCRYPTION_KEY', 'your_unique_encryption_key_here');

require_once __DIR__ . '/recaptcha_config.php';

// Error reporting is configured once, in app/bootstrap.php, from APP_ENV and APP_DEBUG.
// It is deliberately NOT set here: this file is included after bootstrap, so anything set
// here would override it and could switch stack traces back on in production.

// Start output buffering
ob_start();

// Database Connection
// try {
//     $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
//     $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
//     $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
// } catch(PDOException $e) {
//     die("Connection failed: " . $e->getMessage());
// }

// Security Functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
