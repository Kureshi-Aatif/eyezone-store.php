<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$pageTitle = 'My Profile – EyeZone';
$uid = intval($_SESSION['user_id']);
$user = $conn->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($_POST['name'] ?? '');
    $phone   = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($name)) { $error = 'Name is required.'; }
    elseif ($newPass && strlen($newPass) < 6) { $error = 'Password must be at least 6 characters.'; }
    elseif ($newPass && $newPass !== $confirm) { $error = 'Passwords do not match.'; }
    else {
        if ($newPass) {
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET name='$name', phone='$phone', address='$address', password='$hashed' WHERE id=$uid");
        } else {
            $conn->query("UPDATE users SET name='$name', phone='$phone', address='$address' WHERE id=$uid");
        }
        $_SESSION['user_name'] = $name;
        setFlash('success', 'Profile updated successfully!');
        redirect(BASE_URL . '/user/profile.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-black text-white mb-6"><i class="fas fa-user-edit text-orange-400 mr-2"></i>My Profile</h1>

        <div class="bg-gray-900 border border-white/5 rounded-2xl p-8">
            <!-- Avatar -->
            <div class="flex items-center gap-4 mb-8 pb-8 border-b border-white/5">
                <div class="w-20 h-20 rounded-full btn-primary flex items-center justify-center text-4xl font-black text-white">
                    <?= strtoupper(substr($user['name'],0,1)) ?>
                </div>
                <div>
                    <p class="text-white font-black text-lg"><?= htmlspecialchars($user['name']) ?></p>
                    <p class="text-gray-500 text-sm"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="text-xs bg-blue-500/10 text-blue-400 px-2 py-0.5 rounded-lg">Customer Account</span>
                </div>
            </div>

            <?php if (isset($error)): ?>
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-500/20 text-red-300 border border-red-500/30 text-sm"><i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-300 text-xs font-medium mb-1.5">Full Name *</label>
                            <input type="text" name="name" required value="<?= htmlspecialchars($user['name']) ?>" class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                        </div>
                        <div>
                            <label class="block text-gray-300 text-xs font-medium mb-1.5">Email (cannot change)</label>
                            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="w-full bg-[#0a0817] text-gray-400 border border-white/10 px-4 py-3 text-sm rounded-xl opacity-60 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-gray-300 text-xs font-medium mb-1.5">Phone</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']??'') ?>" placeholder="Mobile number" class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-gray-300 text-xs font-medium mb-1.5">Default Address</label>
                            <textarea name="address" rows="2" placeholder="Your street address" class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl resize-none focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all"><?= htmlspecialchars($user['address']??'') ?></textarea>
                        </div>
                    </div>

                    <div class="border-t border-white/10 pt-4">
                        <h3 class="text-white font-semibold text-sm mb-3">Change Password (optional)</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">New Password</label>
                                <input type="password" name="new_password" placeholder="Leave blank to keep current" class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Confirm New Password</label>
                                <input type="password" name="confirm_password" placeholder="Repeat new password" class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="btn-primary text-white font-bold px-8 py-3 rounded-xl text-sm hover:opacity-90 transition-all">
                            <i class="fas fa-save mr-2"></i>Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
