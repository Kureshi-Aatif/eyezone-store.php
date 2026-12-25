<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$pageTitle = 'My Dashboard – EyeZone';

$uid = intval($_SESSION['user_id']);

// Stats
$totalOrders  = $conn->query("SELECT COUNT(*) as c FROM orders WHERE user_id=$uid")->fetch_assoc()['c'];
$totalSpent   = $conn->query("SELECT COALESCE(SUM(final_amount),0) as s FROM orders WHERE user_id=$uid AND payment_status='paid'")->fetch_assoc()['s'];
$activeOrders = $conn->query("SELECT COUNT(*) as c FROM orders WHERE user_id=$uid AND status NOT IN ('delivered','cancelled','refunded')")->fetch_assoc()['c'];
$wishlistCnt  = $conn->query("SELECT COUNT(*) as c FROM wishlist WHERE user_id=$uid")->fetch_assoc()['c'];

// Recent Orders
$recentOrders = $conn->query("SELECT * FROM orders WHERE user_id=$uid ORDER BY created_at DESC LIMIT 5");

// Recommended (featured)
$recommended = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.is_featured=1 AND p.is_active=1 ORDER BY RAND() LIMIT 4");

include __DIR__ . '/../includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Welcome Banner -->
        <div class="relative bg-gradient-to-r from-orange-600 via-pink-600 to-purple-700 rounded-3xl p-8 mb-8 overflow-hidden">
            <div class="absolute inset-0 opacity-10" style="background:url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 100 100\"><circle cx=\"50\" cy=\"50\" r=\"40\" fill=\"none\" stroke=\"white\" stroke-width=\"2\"/><circle cx=\"50\" cy=\"50\" r=\"25\" fill=\"none\" stroke=\"white\" stroke-width=\"1.5\"/></svg>') repeat center/80px"></div>
            <div class="relative z-10 flex items-center justify-between">
                <div>
                    <h2 class="text-white text-2xl font-black mb-1">
                        Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>! 👋
                    </h2>
                    <p class="text-white/70 text-sm">Manage your orders, cart, and wishlist from here.</p>
                </div>
                <div class="w-16 h-16 bg-white/10 rounded-2xl flex items-center justify-center hidden sm:flex">
                    <i class="fas fa-glasses text-white text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <?php
            $stats = [
                ['icon'=>'fa-shopping-bag','label'=>'Total Orders','value'=>$totalOrders,'color'=>'from-orange-500/20 to-orange-500/5','ico_color'=>'text-orange-400','link'=>'orders.php'],
                ['icon'=>'fa-box-open','label'=>'Active Orders','value'=>$activeOrders,'color'=>'from-blue-500/20 to-blue-500/5','ico_color'=>'text-blue-400','link'=>'orders.php'],
                ['icon'=>'fa-heart','label'=>'Wishlist Items','value'=>$wishlistCnt,'color'=>'from-pink-500/20 to-pink-500/5','ico_color'=>'text-pink-400','link'=>'wishlist.php'],
                ['icon'=>'fa-rupee-sign','label'=>'Total Spent','value'=>'₹'.number_format($totalSpent,0),'color'=>'from-green-500/20 to-green-500/5','ico_color'=>'text-green-400','link'=>'orders.php'],
            ];
            foreach($stats as $s): ?>
            <a href="<?= BASE_URL ?>/user/<?= $s['link'] ?>" class="bg-gradient-to-br <?= $s['color'] ?> border border-white/5 rounded-2xl p-5 hover:border-white/20 hover:scale-[1.02] transition-all duration-300 block">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center">
                        <i class="fas <?= $s['icon'] ?> <?= $s['ico_color'] ?>"></i>
                    </div>
                </div>
                <div class="text-2xl font-black text-white mb-0.5"><?= $s['value'] ?></div>
                <div class="text-gray-500 text-xs"><?= $s['label'] ?></div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-8">
            <a href="<?= BASE_URL ?>/products.php" class="flex flex-col items-center gap-2 bg-gray-900 border border-white/5 rounded-2xl p-4 hover:border-orange-500/30 hover:bg-orange-500/5 transition-all">
                <i class="fas fa-glasses text-orange-400 text-2xl"></i>
                <span class="text-xs text-gray-300 font-medium">Shop Now</span>
            </a>
            <a href="<?= BASE_URL ?>/user/cart.php" class="flex flex-col items-center gap-2 bg-gray-900 border border-white/5 rounded-2xl p-4 hover:border-blue-500/30 hover:bg-blue-500/5 transition-all">
                <i class="fas fa-shopping-cart text-blue-400 text-2xl"></i>
                <span class="text-xs text-gray-300 font-medium">My Cart</span>
            </a>
            <a href="<?= BASE_URL ?>/user/orders.php" class="flex flex-col items-center gap-2 bg-gray-900 border border-white/5 rounded-2xl p-4 hover:border-green-500/30 hover:bg-green-500/5 transition-all">
                <i class="fas fa-box text-green-400 text-2xl"></i>
                <span class="text-xs text-gray-300 font-medium">My Orders</span>
            </a>
            <a href="<?= BASE_URL ?>/user/profile.php" class="flex flex-col items-center gap-2 bg-gray-900 border border-white/5 rounded-2xl p-4 hover:border-purple-500/30 hover:bg-purple-500/5 transition-all">
                <i class="fas fa-user-edit text-purple-400 text-2xl"></i>
                <span class="text-xs text-gray-300 font-medium">Profile</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Recent Orders -->
            <div class="lg:col-span-2 bg-gray-900 border border-white/5 rounded-2xl overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-white/5">
                    <h3 class="text-white font-bold text-sm">Recent Orders</h3>
                    <a href="<?= BASE_URL ?>/user/orders.php" class="text-orange-400 text-xs hover:text-orange-300">View All →</a>
                </div>
                <?php if ($recentOrders->num_rows === 0): ?>
                <div class="text-center py-10">
                    <i class="fas fa-box-open text-3xl text-gray-700 mb-3"></i>
                    <p class="text-gray-500 text-sm">No orders yet</p>
                    <a href="<?= BASE_URL ?>/products.php" class="mt-3 inline-block text-orange-400 text-xs hover:underline">Start Shopping →</a>
                </div>
                <?php else: ?>
                <div class="divide-y divide-white/5">
                    <?php while($o = $recentOrders->fetch_assoc()):
                        $statusColors=['pending'=>'badge-yellow','confirmed'=>'badge-blue','processing'=>'badge-blue','shipped'=>'badge-orange','out_for_delivery'=>'badge-orange','delivered'=>'badge-green','cancelled'=>'badge-red','refunded'=>'badge-gray'];
                        $sc = $statusColors[$o['status']] ?? 'badge-gray';
                    ?>
                    <div class="flex items-center justify-between px-5 py-3.5">
                        <div>
                            <p class="text-white text-sm font-semibold"><?= htmlspecialchars($o['order_number']) ?></p>
                            <p class="text-gray-500 text-xs"><?= date('d M Y', strtotime($o['created_at'])) ?></p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-white font-bold text-sm"><?= formatPrice($o['final_amount']) ?></span>
                            <span class="text-xs px-2 py-1 rounded-lg font-medium <?= $sc ?>"><?= ucfirst(str_replace('_',' ',$o['status'])) ?></span>
                            <a href="<?= BASE_URL ?>/user/order_detail.php?id=<?= $o['id'] ?>" class="text-gray-500 hover:text-orange-400 transition-colors text-xs">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Account Info -->
            <div class="bg-gray-900 border border-white/5 rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-white/5">
                    <h3 class="text-white font-bold text-sm">Account Info</h3>
                </div>
                <div class="p-5">
                    <div class="w-16 h-16 rounded-full btn-primary flex items-center justify-center text-2xl font-black text-white mx-auto mb-4">
                        <?= strtoupper(substr($_SESSION['user_name'],0,1)) ?>
                    </div>
                    <div class="text-center mb-4">
                        <p class="text-white font-bold"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                        <p class="text-gray-500 text-xs mt-0.5"><?= htmlspecialchars($_SESSION['user_email']) ?></p>
                    </div>
                    <div class="space-y-2">
                        <a href="<?= BASE_URL ?>/user/profile.php" class="flex items-center gap-3 p-3 bg-white/3 rounded-xl hover:bg-white/5 transition-all text-sm text-gray-300">
                            <i class="fas fa-user-edit text-orange-400 w-4"></i> Edit Profile
                        </a>
                        <a href="<?= BASE_URL ?>/user/orders.php" class="flex items-center gap-3 p-3 bg-white/3 rounded-xl hover:bg-white/5 transition-all text-sm text-gray-300">
                            <i class="fas fa-shopping-bag text-blue-400 w-4"></i> My Orders
                        </a>
                        <a href="<?= BASE_URL ?>/user/wishlist.php" class="flex items-center gap-3 p-3 bg-white/3 rounded-xl hover:bg-white/5 transition-all text-sm text-gray-300">
                            <i class="fas fa-heart text-pink-400 w-4"></i> Wishlist
                        </a>
                        <a href="<?= BASE_URL ?>/auth/logout.php" class="flex items-center gap-3 p-3 bg-red-500/5 rounded-xl hover:bg-red-500/10 transition-all text-sm text-red-400" onclick="return confirm('Logout?')">
                            <i class="fas fa-sign-out-alt w-4"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recommended -->
        <?php if ($recommended->num_rows > 0): ?>
        <div class="mt-8">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-white font-black text-lg">Recommended For You</h3>
                <a href="<?= BASE_URL ?>/products.php" class="text-orange-400 text-sm hover:text-orange-300">View All →</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <?php while($p = $recommended->fetch_assoc()): ?>
                <div class="bg-gray-900 border border-white/5 rounded-2xl overflow-hidden hover:border-orange-500/30 transition-all">
                    <div class="bg-gradient-to-br from-gray-800 to-gray-900 aspect-square flex items-center justify-center">
                        <i class="fas fa-glasses text-4xl text-gray-600"></i>
                    </div>
                    <div class="p-3">
                        <p class="text-orange-400 text-xs mb-0.5"><?= htmlspecialchars($p['cat_name']??'') ?></p>
                        <h4 class="text-white text-xs font-semibold mb-2 line-clamp-2">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($p['slug']) ?>" class="hover:text-orange-300"><?= htmlspecialchars($p['name']) ?></a>
                        </h4>
                        <p class="text-white font-bold text-sm mb-2"><?= formatPrice($p['sale_price']??$p['price']) ?></p>
                        <form method="POST" action="<?= BASE_URL ?>/user/cart.php">
                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="action" value="add">
                            <button type="submit" class="w-full btn-primary text-white text-xs font-bold py-2 rounded-xl hover:opacity-90">
                                <i class="fas fa-cart-plus mr-1"></i> Add to Cart
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
