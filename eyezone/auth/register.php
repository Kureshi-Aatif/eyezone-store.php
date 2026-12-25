<?php
require_once __DIR__ . '/../config/db.php';

if (isUserLoggedIn())  redirect(BASE_URL . '/user/dashboard.php');
if (isAdminLoggedIn()) redirect(BASE_URL . '/admin/dashboard.php');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $captcha  = intval($_POST['captcha'] ?? -1);

    if ($captcha !== intval($_SESSION['captcha_answer'] ?? -999)) {
        $error = 'Invalid CAPTCHA. Please try again.';
    } elseif (empty($name) || empty($email) || empty($password)) {
        $error = 'Name, email, and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'Email already registered. Please login.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'user')");
            $ins->bind_param('ssss', $name, $email, $phone, $hashed);

            if ($ins->execute()) {
                $user_id = $conn->insert_id;
                $_SESSION['user_id']    = $user_id;
                $_SESSION['user_name']  = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['role']       = 'user';
                setFlash('success', 'Welcome to EyeZone, ' . $name . '! Your account has been created.');
                redirect(BASE_URL . '/user/dashboard.php');
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $ins->close();
        }
        $stmt->close();
    }
}

$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register – EyeZone</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
        body { background: linear-gradient(135deg, #0f0c29, #302b63, #24243e); min-height: 100vh; }
        .glass { background: rgba(255,255,255,0.07); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,0.12); }
        input:focus { outline: none; border-color: #f97316; box-shadow: 0 0 0 2px rgba(249,115,22,0.3); }
        .btn-primary { background: linear-gradient(90deg,#f97316,#ec4899); transition: opacity .2s; }
        .btn-primary:hover { opacity: 0.9; }
        .strength-bar { height: 4px; border-radius: 2px; transition: all .3s; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen px-4 py-10">

    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-96 h-96 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-pulse"></div>
        <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-orange-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-pulse"></div>
    </div>

    <div class="w-full max-w-lg relative z-10">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="<?= BASE_URL ?>" class="inline-flex items-center gap-2">
                <div class="w-12 h-12 rounded-xl btn-primary flex items-center justify-center">
                    <i class="fas fa-glasses text-white text-xl"></i>
                </div>
                <span class="text-3xl font-black text-white">Eye<span class="text-orange-400">Zone</span></span>
            </a>
            <p class="text-gray-400 mt-2 text-sm">Create your free account</p>
        </div>

        <div class="glass rounded-2xl p-8 shadow-2xl">
            <?php if ($error): ?>
            <div class="mb-4 px-4 py-3 rounded-lg text-sm font-medium bg-red-500/20 text-red-300 border border-red-500/30">
                <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <h2 class="text-white text-xl font-bold mb-6">
                <i class="fas fa-user-plus text-orange-400 mr-2"></i>Create Account
            </h2>

            <form method="POST" action="register.php">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <!-- Full Name -->
                    <div class="md:col-span-2">
                        <label class="block text-gray-300 text-sm font-medium mb-1">Full Name *</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="text" name="name" required
                                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                placeholder="John Doe"
                                class="w-full bg-white/5 border border-white/10 text-white rounded-xl pl-10 pr-4 py-3 text-sm">
                        </div>
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1">Email Address *</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="email" name="email" required
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                placeholder="you@example.com"
                                class="w-full bg-white/5 border border-white/10 text-white rounded-xl pl-10 pr-4 py-3 text-sm">
                        </div>
                    </div>

                    <!-- Phone -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1">Phone Number</label>
                        <div class="relative">
                            <i class="fas fa-phone absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="tel" name="phone"
                                value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                placeholder="+91 9999999999"
                                class="w-full bg-white/5 border border-white/10 text-white rounded-xl pl-10 pr-4 py-3 text-sm">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1">Password *</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="password" name="password" id="pass1" required
                                placeholder="Min. 6 characters"
                                oninput="checkStrength(this.value)"
                                class="w-full bg-white/5 border border-white/10 text-white rounded-xl pl-10 pr-12 py-3 text-sm">
                            <button type="button" onclick="togglePass('pass1','eye1')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white">
                                <i class="fas fa-eye" id="eye1"></i>
                            </button>
                        </div>
                        <!-- Strength bar -->
                        <div class="mt-1 flex gap-1">
                            <div class="strength-bar flex-1 bg-white/10" id="s1"></div>
                            <div class="strength-bar flex-1 bg-white/10" id="s2"></div>
                            <div class="strength-bar flex-1 bg-white/10" id="s3"></div>
                            <div class="strength-bar flex-1 bg-white/10" id="s4"></div>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1">Confirm Password *</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                            <input type="password" name="confirm_password" id="pass2" required
                                placeholder="Repeat password"
                                class="w-full bg-white/5 border border-white/10 text-white rounded-xl pl-10 pr-12 py-3 text-sm">
                            <button type="button" onclick="togglePass('pass2','eye2')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white">
                                <i class="fas fa-eye" id="eye2"></i>
                            </button>
                        </div>
                    </div>

                    <!-- CAPTCHA -->
                    <div class="md:col-span-2">
                        <label class="block text-gray-300 text-sm font-medium mb-1">CAPTCHA Verification *</label>
                        <div class="flex items-center gap-3">
                            <img src="captcha.php" id="captchaImg" alt="CAPTCHA"
                                class="h-10 rounded-lg border border-white/10 cursor-pointer" title="Click to refresh">
                            <button type="button" onclick="refreshCaptcha()" class="text-gray-400 hover:text-orange-400 transition-colors">
                                <i class="fas fa-redo"></i>
                            </button>
                            <input type="number" name="captcha" required placeholder="Answer"
                                class="flex-1 bg-white/5 border border-white/10 text-white rounded-xl px-4 py-2.5 text-sm">
                        </div>
                    </div>

                    <!-- Terms -->
                    <div class="md:col-span-2">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" required class="mt-0.5 w-4 h-4 accent-orange-500">
                            <span class="text-gray-400 text-sm">I agree to the
                                <a href="#" class="text-orange-400 hover:underline">Terms of Service</a> and
                                <a href="#" class="text-orange-400 hover:underline">Privacy Policy</a>
                            </span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="w-full btn-primary text-white font-bold py-3 rounded-xl text-sm mt-6 shadow-lg">
                    <i class="fas fa-user-plus mr-2"></i>Create My Account
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-400 text-sm">Already have an account?
                    <a href="login.php" class="text-orange-400 font-semibold hover:underline ml-1">Sign In</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        function togglePass(id, eyeId) {
            const f = document.getElementById(id);
            const i = document.getElementById(eyeId);
            f.type = f.type === 'password' ? 'text' : 'password';
            i.classList.toggle('fa-eye');
            i.classList.toggle('fa-eye-slash');
        }

        function refreshCaptcha() {
            document.getElementById('captchaImg').src = 'captcha.php?' + Date.now();
        }

        document.getElementById('captchaImg').addEventListener('click', refreshCaptcha);

        function checkStrength(val) {
            const bars = ['s1','s2','s3','s4'];
            const colors = ['bg-red-500','bg-orange-400','bg-yellow-400','bg-green-500'];
            bars.forEach(b => document.getElementById(b).className = 'strength-bar flex-1 bg-white/10');
            let score = 0;
            if (val.length >= 6)  score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            for (let i = 0; i < score; i++) {
                document.getElementById(bars[i]).className = 'strength-bar flex-1 ' + colors[score-1];
            }
        }
    </script>
</body>
</html>
