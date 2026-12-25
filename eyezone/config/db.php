<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'eyezone');
define('SITE_NAME', 'EyeZone');

// Dynamically define BASE_URL based on server host and directory
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $projDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $basePath = '';
    if ($docRoot && strpos($projDir, $docRoot) === 0) {
        $basePath = substr($projDir, strlen($docRoot));
    }
    if (empty($basePath)) {
        $basePath = '/eyezone';
    }
    $basePath = rtrim(str_replace('\\', '/', $basePath), '/');
    define('BASE_URL', $protocol . '://' . $host . $basePath);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Connect WITHOUT selecting a DB first, so we can create it if missing
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    die('Database server connection failed: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

// Create database if it does not exist
$conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db(DB_NAME);

// Auto-install schema + seed data on first run
$tableCheck = $conn->query("SHOW TABLES LIKE 'users'");
if ($tableCheck->num_rows === 0) {
    $sql = file_get_contents(__DIR__ . '/../database.sql');
    // Strip the CREATE DATABASE / USE statements (already handled above)
    $sql = preg_replace('/^.*?(CREATE DATABASE|USE\s+\w+).*?;\s*/im', '', $sql);
    // Split and execute each statement
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        if ($statement !== '') {
            $conn->query($statement);
        }
    }
}

/**
 * Sanitize input
 */
function sanitize($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($conn->real_escape_string($data))));
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Flash message setter
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Flash message getter
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function isUserLoggedIn() {
    return isset($_SESSION['user_id'], $_SESSION['role'])
        && $_SESSION['role'] === 'user';
}

function isAdminLoggedIn() {
    return isset($_SESSION['user_id'], $_SESSION['role'])
        && $_SESSION['role'] === 'admin';
}
function requireUser() {
    if (!isUserLoggedIn()) {
        setFlash('error', 'Please login to continue.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

/**
 * Require admin login
 */
function requireAdmin() {
    if (!isAdminLoggedIn()) {
        setFlash('error', 'Admin access required.');
        redirect(BASE_URL . '/auth/login.php?role=admin');
    }
}

/**
 * Generate CSRF token
 */
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format price in INR
 */
function formatPrice($price) {
    return '₹' . number_format($price, 2);
}

/**
 * Generate unique order number
 */
function generateOrderNumber() {
    return 'EZ' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

/**
 * Get cart count for user
 */
function getCartCount($user_id) {
    global $conn;
    $res = $conn->query("SELECT SUM(quantity) as cnt FROM cart WHERE user_id = $user_id");
    $row = $res->fetch_assoc();
    return $row['cnt'] ?? 0;
}
