<?php
require_once __DIR__ . '/../config/db.php';

// Clear remember me token from DB
if (isset($_SESSION['user_id'])) {
    $conn->query("UPDATE users SET remember_token = NULL WHERE id = " . intval($_SESSION['user_id']));
}

// Destroy session
$_SESSION = [];
session_destroy();

// Clear remember me cookie
if (isset($_COOKIE['ez_remember'])) {
    setcookie('ez_remember', '', time() - 3600, '/', '', false, true);
}

header("Location: " . BASE_URL . "/auth/login.php");
exit();
