<?php
/**
 * EyeZone – One-click database setup
 * Visit: http://localhost/php/eyezone/setup.php
 * Delete this file after setup is complete.
 */

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'eyezone';

$steps   = [];
$success = true;

// 1. Connect to MySQL (no DB yet)
$conn = @new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;background:#0f0c29;color:#ef4444;min-height:100vh">
        <h2>❌ Cannot connect to MySQL</h2>
        <p>Error: ' . htmlspecialchars($conn->connect_error) . '</p>
        <p>Make sure XAMPP MySQL is running and the credentials in this file are correct.</p>
    </div>');
}
$steps[] = ['ok', 'Connected to MySQL server'];

// 2. Create DB
$conn->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$steps[] = ['ok', "Database <strong>$db</strong> created (or already exists)"];

// 3. Select DB
$conn->select_db($db);
$conn->set_charset('utf8mb4');

// 4. Run SQL file
$sqlFile = __DIR__ . '/database.sql';
if (!file_exists($sqlFile)) {
    $steps[] = ['err', 'database.sql not found! Make sure it exists in the eyezone folder.'];
    $success = false;
} else {
    $sql = file_get_contents($sqlFile);
    // Remove CREATE DATABASE and USE statements
    $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\s+.*?;\s*$/im', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    $errCount = 0;
    foreach ($statements as $stmt) {
        if (!empty($stmt)) {
            if (!$conn->query($stmt)) {
                // Ignore duplicate entry errors (1062) for seed data
                if ($conn->errno !== 1062) {
                    $errCount++;
                    $steps[] = ['warn', 'SQL warning: ' . htmlspecialchars($conn->error) . '<br><code style="font-size:11px">' . htmlspecialchars(substr($stmt, 0, 100)) . '…</code>'];
                }
            }
        }
    }
    if ($errCount === 0) {
        $steps[] = ['ok', 'All SQL statements executed successfully'];
    }
}

// 5. Verify tables
$tables = ['users','products','categories','orders','order_items','order_tracking','cart','wishlist','coupons'];
$missing = [];
foreach ($tables as $t) {
    $r = $conn->query("SHOW TABLES LIKE '$t'");
    if ($r->num_rows === 0) $missing[] = $t;
}
if (empty($missing)) {
    $steps[] = ['ok', 'All ' . count($tables) . ' tables verified: ' . implode(', ', $tables)];
} else {
    $steps[] = ['err', 'Missing tables: ' . implode(', ', $missing)];
    $success = false;
}

// 6. Check admin user
$admin = $conn->query("SELECT id, email FROM users WHERE role='admin' LIMIT 1")->fetch_assoc();
if ($admin) {
    $steps[] = ['ok', 'Admin account found: <strong>' . htmlspecialchars($admin['email']) . '</strong>'];
} else {
    // Insert default admin
    $hash = password_hash('Admin@123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (name, email, password, role) VALUES ('Admin', 'admin@eyezone.com', '$hash', 'admin')");
    $steps[] = ['ok', 'Admin account created: <strong>admin@eyezone.com</strong> / <strong>Admin@123</strong>'];
}

// 7. Check products
$pCount = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$steps[] = ['ok', "$pCount sample products found in database"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EyeZone Setup</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body class="min-h-screen flex items-center justify-center px-4 py-10" style="background:linear-gradient(135deg,#0f0c29,#302b63,#24243e)">
<div class="w-full max-w-lg">

    <!-- Logo -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background:linear-gradient(90deg,#f97316,#ec4899)">
                <i class="fas fa-glasses text-white text-xl"></i>
            </div>
            <span class="text-3xl font-black text-white">Eye<span style="color:#f97316">Zone</span></span>
        </div>
        <p class="text-gray-400 mt-2 text-sm">Database Setup Wizard</p>
    </div>

    <!-- Steps -->
    <div class="rounded-2xl p-6 mb-5" style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12)">
        <h2 class="text-white font-bold text-base mb-4">Setup Progress</h2>
        <div class="space-y-3">
            <?php foreach($steps as [$type, $msg]): ?>
            <div class="flex items-start gap-3 text-sm">
                <?php if ($type === 'ok'): ?>
                    <i class="fas fa-check-circle text-green-400 mt-0.5 shrink-0"></i>
                    <span class="text-gray-300"><?= $msg ?></span>
                <?php elseif ($type === 'warn'): ?>
                    <i class="fas fa-exclamation-triangle text-yellow-400 mt-0.5 shrink-0"></i>
                    <span class="text-yellow-300"><?= $msg ?></span>
                <?php else: ?>
                    <i class="fas fa-times-circle text-red-400 mt-0.5 shrink-0"></i>
                    <span class="text-red-300"><?= $msg ?></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($success): ?>
    <!-- Success Card -->
    <div class="rounded-2xl p-6 mb-5" style="background:rgba(34,197,94,0.1);border:1px solid rgba(34,197,94,0.3)">
        <h3 class="text-green-400 font-bold text-base mb-3"><i class="fas fa-party-horn mr-2"></i>🎉 Setup Complete!</h3>
        <div class="space-y-2 text-sm text-gray-300 mb-4">
            <p><i class="fas fa-user-shield text-orange-400 mr-2"></i><strong>Admin:</strong> admin@eyezone.com &nbsp;/&nbsp; <strong>Password:</strong> Admin@123</p>
            <p><i class="fas fa-info-circle text-blue-400 mr-2"></i>Register as a new user on the homepage for a user account.</p>
            <p class="text-yellow-400 text-xs"><i class="fas fa-exclamation-triangle mr-1"></i>Delete <code>setup.php</code> after logging in for security.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="index.php" class="flex-1 text-center py-2.5 text-sm font-bold text-white rounded-xl" style="background:linear-gradient(90deg,#f97316,#ec4899)">
                <i class="fas fa-home mr-1"></i> Go to Homepage
            </a>
            <a href="auth/login.php?role=admin" class="flex-1 text-center py-2.5 text-sm font-bold text-orange-400 rounded-xl border border-orange-500/30 hover:bg-orange-500/10 transition-all">
                <i class="fas fa-shield-alt mr-1"></i> Admin Login
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="rounded-2xl p-5" style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3)">
        <p class="text-red-300 text-sm"><i class="fas fa-times-circle mr-2"></i>Setup encountered errors. Check the steps above and try again.</p>
    </div>
    <?php endif; ?>

    <!-- Credentials reminder -->
    <div class="mt-4 rounded-2xl p-4 text-xs" style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08)">
        <p class="text-gray-500 mb-2 font-semibold uppercase tracking-wider">DB Config (config/db.php)</p>
        <div class="space-y-1 text-gray-400 font-mono">
            <p>Host: <span class="text-orange-400">localhost</span></p>
            <p>User: <span class="text-orange-400">root</span></p>
            <p>Pass: <span class="text-orange-400">(empty)</span></p>
            <p>DB:   <span class="text-orange-400">eyezone</span></p>
        </div>
    </div>
</div>
</body>
</html>
