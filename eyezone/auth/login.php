<?php
require_once __DIR__ . '/../config/db.php';

// Already logged in → redirect
if (isUserLoggedIn())  redirect(BASE_URL . '/user/dashboard.php');
if (isAdminLoggedIn()) redirect(BASE_URL . '/admin/dashboard.php');

$error   = '';
$success = '';
$role    = isset($_GET['role']) && $_GET['role'] === 'admin' ? 'admin' : 'user';

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_role = sanitize($_POST['role'] ?? 'user');
    $email     = sanitize($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $captcha   = intval($_POST['captcha'] ?? -1);

    // CAPTCHA check
    if ($captcha !== intval($_SESSION['captcha_answer'] ?? -999)) {
        $error = 'Invalid CAPTCHA. Please try again.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = ? AND is_active = 1 LIMIT 1");
        $stmt->bind_param('ss', $email, $post_role);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email']= $user['email'];
            $_SESSION['role']      = $user['role'];

            // Remember me cookie (30 days)
            if (!empty($_POST['remember'])) {
                $token = bin2hex(random_bytes(32));
                setcookie('ez_remember', $token, time() + (86400 * 30), '/', '', false, true);
                $conn->query("UPDATE users SET remember_token = '" . $conn->real_escape_string($token) . "' WHERE id = " . $user['id']);
            }

            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            if ($user['role'] === 'admin') {
                redirect(BASE_URL . '/admin/dashboard.php');
            } else {
                redirect(BASE_URL . '/user/dashboard.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
    $role = $post_role; // keep tab active
}

// Auto-login via remember me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['ez_remember'])) {
    $token = $conn->real_escape_string($_COOKIE['ez_remember']);
    $res   = $conn->query("SELECT * FROM users WHERE remember_token = '$token' AND is_active = 1 LIMIT 1");
    if ($res && $u = $res->fetch_assoc()) {
        $_SESSION['user_id']    = $u['id'];
        $_SESSION['user_name']  = $u['name'];
        $_SESSION['user_email'] = $u['email'];
        $_SESSION['role']       = $u['role'];
        redirect($u['role'] === 'admin' ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/user/dashboard.php');
    }
}

$flash = getFlash();
$csrf  = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – EyeZone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
        body { background: linear-gradient(135deg, #0f0c29, #302b63, #24243e); min-height: 100vh; }
        .glass { background: rgba(255,255,255,0.07); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,0.12); }
        .tab-active { background: linear-gradient(90deg,#f97316,#ec4899); color:#fff; }
        .tab-inactive { color:#9ca3af; }
        input:focus { outline: none; border-color: #f97316; box-shadow: 0 0 0 2px rgba(249,115,22,0.3); }
        .btn-primary { background: linear-gradient(90deg,#f97316,#ec4899); transition: opacity .2s; }
        .btn-primary:hover { opacity: 0.9; }
        .captcha-img { cursor: pointer; border-radius: 8px; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen px-4">

    <!-- Background glow -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -left-40 w-96 h-96 bg-orange-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-pulse"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-pink-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-pulse"></div>
    </div>

    <div class="w-full max-w-md relative z-10">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="<?= BASE_URL ?>" class="inline-flex items-center gap-2">
                <div class="w-12 h-12 rounded-xl btn-primary flex items-center justify-center">
                    <i class="fas fa-glasses text-white text-xl"></i>
                </div>
                <span class="text-3xl font-black text-white">Eye<span class="text-orange-400">Zone</span></span>
            </a>
            <p class="text-gray-400 mt-2 text-sm">See the world more clearly</p>
        </div>

        <div class="glass rounded-2xl p-8 shadow-2xl">
            <!-- Flash -->
            <?php if ($flash): ?>
            <div class="mb-4 px-4 py-3 rounded-lg text-sm font-medium
                <?= $flash['type'] === 'success' ? 'bg-green-500/20 text-green-300 border border-green-500/30' : 'bg-red-500/20 text-red-300 border border-red-500/30' ?>">
                <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> mr-2"></i>
                <?= htmlspecialchars($flash['message']) ?>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="mb-4 px-4 py-3 rounded-lg text-sm font-medium bg-red-500/20 text-red-300 border border-red-500/30">
                <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <!-- Role Toggle Tabs -->
            <div class="flex rounded-xl overflow-hidden border border-white/10 mb-6">
                <button type="button" onclick="switchRole('user')"
                    id="tab-user"
                    class="flex-1 py-3 text-sm font-semibold transition-all duration-300 <?= $role !== 'admin' ? 'tab-active' : 'tab-inactive bg-transparent' ?>">
                    <i class="fas fa-user mr-2"></i>User Login
                </button>
                <button type="button" onclick="switchRole('admin')"
                    id="tab-admin"
                    class="flex-1 py-3 text-sm font-semibold transition-all duration-300 <?= $role === 'admin' ? 'tab-active' : 'tab-inactive bg-transparent' ?>">
                    <i class="fas fa-shield-alt mr-2"></i>Admin Login
                </button>
            </div>

            <!-- Login Form -->
            <form method="POST" action="login.php" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($role) ?>">

                <div class="space-y-4">
                    <!-- Email -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1">Email Address</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="email" name="email" required
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                placeholder="you@example.com"
                                class="w-full bg-white/5 border border-white/10 text-white rounded-xl pl-10 pr-4 py-3 text-sm transition-all">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1">Password</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="password" name="password" id="passwordField" required
                                placeholder="••••••••"
                                class="w-full bg-white/5 border border-white/10 text-white rounded-xl pl-10 pr-12 py-3 text-sm transition-all">
                            <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white">
                                <i class="fas fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- CAPTCHA -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1">
                            CAPTCHA Verification
                        </label>
                        <div class="flex items-center gap-3">
                            <img src="captcha.php" id="captchaImg" alt="CAPTCHA"
                                class="captcha-img h-10 rounded-lg border border-white/10"
                                title="Click to refresh">
                            <button type="button" onclick="refreshCaptcha()" class="text-gray-400 hover:text-orange-400 transition-colors" title="Refresh">
                                <i class="fas fa-redo"></i>
                            </button>
                            <input type="number" name="captcha" required
                                placeholder="Answer"
                                class="flex-1 bg-white/5 border border-white/10 text-white rounded-xl px-4 py-2.5 text-sm transition-all">
                        </div>
                    </div>

                    <!-- Remember + Forgot -->
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" class="w-4 h-4 accent-orange-500">
                            <span class="text-gray-400 text-sm">Remember me</span>
                        </label>
                        <a href="#" class="text-orange-400 text-sm hover:underline">Forgot password?</a>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="w-full btn-primary text-white font-bold py-3 rounded-xl text-sm shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                    </button>
                </div>
            </form>

            <!-- Register link (user only) -->
            <div id="registerLink" class="mt-6 text-center <?= $role === 'admin' ? 'hidden' : '' ?>">
                <p class="text-gray-400 text-sm">
                    New to EyeZone?
                    <a href="register.php" class="text-orange-400 font-semibold hover:underline ml-1">Create Account</a>
                </p>
            </div>

            <!-- Back to site -->
            <div class="mt-4 text-center">
                <a href="<?= BASE_URL ?>" class="text-gray-500 text-xs hover:text-gray-300 transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i>Back to EyeZone
                </a>
            </div>
        </div>
    </div>

    <script>
        function switchRole(role) {
            document.getElementById('roleInput').value = role;
            const tabUser  = document.getElementById('tab-user');
            const tabAdmin = document.getElementById('tab-admin');
            const regLink  = document.getElementById('registerLink');

            if (role === 'admin') {
                tabAdmin.className = 'flex-1 py-3 text-sm font-semibold transition-all duration-300 tab-active';
                tabUser.className  = 'flex-1 py-3 text-sm font-semibold transition-all duration-300 tab-inactive bg-transparent';
                regLink.classList.add('hidden');
            } else {
                tabUser.className  = 'flex-1 py-3 text-sm font-semibold transition-all duration-300 tab-active';
                tabAdmin.className = 'flex-1 py-3 text-sm font-semibold transition-all duration-300 tab-inactive bg-transparent';
                regLink.classList.remove('hidden');
            }
        }

        function refreshCaptcha() {
            document.getElementById('captchaImg').src = 'captcha.php?' + Date.now();
        }

        function togglePassword() {
            const f = document.getElementById('passwordField');
            const i = document.getElementById('eyeIcon');
            if (f.type === 'password') {
                f.type = 'text';
                i.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                f.type = 'password';
                i.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Click captcha image to refresh
        document.getElementById('captchaImg').addEventListener('click', refreshCaptcha);
    </script>
</body>
</html>
