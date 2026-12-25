<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'Dashboard – Admin';

// Stats
$totalUsers    = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'")->fetch_assoc()['c'];
$totalProducts = $conn->query("SELECT COUNT(*) as c FROM products WHERE is_active=1")->fetch_assoc()['c'];
$totalOrders   = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$totalRevenue  = $conn->query("SELECT COALESCE(SUM(final_amount),0) as s FROM orders WHERE status='delivered'")->fetch_assoc()['s'];
$pendingOrders = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='pending'")->fetch_assoc()['c'];
$lowStock      = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock<=5 AND is_active=1")->fetch_assoc()['c'];

// Recent orders
$recentOrders = $conn->query("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 8");

// Orders by status
$orderStats   = $conn->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status");

// Monthly revenue (last 6 months)
$monthlyData  = $conn->query("SELECT DATE_FORMAT(created_at,'%b') as month, COALESCE(SUM(final_amount),0) as revenue FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) AND status='delivered' GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY created_at");

include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <?php
    $statsData = [
        ['icon'=>'fa-users','label'=>'Total Users','value'=>number_format($totalUsers),'color'=>'from-blue-500/20','ico'=>'text-blue-400','link'=>'users.php'],
        ['icon'=>'fa-glasses','label'=>'Products','value'=>number_format($totalProducts),'color'=>'from-purple-500/20','ico'=>'text-purple-400','link'=>'products.php'],
        ['icon'=>'fa-shopping-bag','label'=>'Total Orders','value'=>number_format($totalOrders),'color'=>'from-orange-500/20','ico'=>'text-orange-400','link'=>'orders.php'],
        ['icon'=>'fa-rupee-sign','label'=>'Revenue (Delivered)','value'=>'₹'.number_format($totalRevenue,0),'color'=>'from-green-500/20','ico'=>'text-green-400','link'=>'orders.php'],
    ];
    foreach($statsData as $s): ?>
    <a href="<?= BASE_URL ?>/admin/<?= $s['link'] ?>" class="stat-card bg-gradient-to-br <?= $s['color'] ?> to-transparent p-5 hover:border-white/10 transition-all block">
        <div class="flex items-start justify-between mb-3">
            <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center">
                <i class="fas <?= $s['icon'] ?> <?= $s['ico'] ?>"></i>
            </div>
        </div>
        <div class="text-2xl font-black text-white mb-0.5"><?= $s['value'] ?></div>
        <div class="text-gray-500 text-xs"><?= $s['label'] ?></div>
    </a>
    <?php endforeach; ?>
</div>

<!-- Alert Row -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <?php if ($pendingOrders > 0): ?>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=pending" class="flex items-center gap-4 bg-orange-500/10 border border-orange-500/20 rounded-2xl p-4 hover:bg-orange-500/15 transition-all">
        <div class="w-10 h-10 bg-orange-500/20 rounded-xl flex items-center justify-center shrink-0">
            <i class="fas fa-bell text-orange-400"></i>
        </div>
        <div>
            <p class="text-white font-bold text-sm"><?= $pendingOrders ?> Pending Orders</p>
            <p class="text-orange-300 text-xs">Need your attention → Click to review</p>
        </div>
    </a>
    <?php endif; ?>
    <?php if ($lowStock > 0): ?>
    <a href="<?= BASE_URL ?>/admin/products.php?filter=low_stock" class="flex items-center gap-4 bg-red-500/10 border border-red-500/20 rounded-2xl p-4 hover:bg-red-500/15 transition-all">
        <div class="w-10 h-10 bg-red-500/20 rounded-xl flex items-center justify-center shrink-0">
            <i class="fas fa-exclamation-triangle text-red-400"></i>
        </div>
        <div>
            <p class="text-white font-bold text-sm"><?= $lowStock ?> Low Stock Products</p>
            <p class="text-red-300 text-xs">Stock ≤ 5 units → Click to restock</p>
        </div>
    </a>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Recent Orders -->
    <div class="lg:col-span-2 card overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-white/5">
            <h3 class="text-white font-bold text-sm">Recent Orders</h3>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="text-orange-400 text-xs hover:text-orange-300">View All →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/5">
                        <th class="text-left text-gray-500 text-xs font-semibold px-5 py-3 uppercase">Order</th>
                        <th class="text-left text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Customer</th>
                        <th class="text-right text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Amount</th>
                        <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Status</th>
                        <th class="text-right text-gray-500 text-xs font-semibold px-5 py-3 uppercase">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php while($o = $recentOrders->fetch_assoc()):
                        $sc=['pending'=>'badge-yellow','confirmed'=>'badge-blue','processing'=>'badge-blue','shipped'=>'badge-orange','out_for_delivery'=>'badge-orange','delivered'=>'badge-green','cancelled'=>'badge-red','refunded'=>'badge-gray'];
                        $s=$sc[$o['status']]??'badge-gray';
                    ?>
                    <tr class="table-row">
                        <td class="px-5 py-3">
                            <p class="text-white font-mono text-xs font-semibold"><?= $o['order_number'] ?></p>
                            <p class="text-gray-600 text-xs"><?= date('d M Y', strtotime($o['created_at'])) ?></p>
                        </td>
                        <td class="px-3 py-3 text-gray-300 text-xs"><?= htmlspecialchars($o['user_name']) ?></td>
                        <td class="px-3 py-3 text-right text-white font-bold text-sm"><?= formatPrice($o['final_amount']) ?></td>
                        <td class="px-3 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-lg text-xs font-semibold <?= $s ?>"><?= ucfirst(str_replace('_',' ',$o['status'])) ?></span>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <a href="<?= BASE_URL ?>/admin/order_detail.php?id=<?= $o['id'] ?>" class="text-orange-400 hover:text-orange-300 text-xs font-medium">View</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Order Status Distribution -->
    <div class="card p-5">
        <h3 class="text-white font-bold text-sm mb-4">Orders by Status</h3>
        <div class="space-y-3">
            <?php
            $total_o = max(1, $totalOrders);
            $os_colors=['pending'=>'bg-yellow-400','confirmed'=>'bg-blue-400','processing'=>'bg-purple-400','shipped'=>'bg-orange-400','out_for_delivery'=>'bg-amber-400','delivered'=>'bg-green-400','cancelled'=>'bg-red-400','refunded'=>'bg-gray-400'];
            $orderStats->data_seek(0);
            while($row=$orderStats->fetch_assoc()):
                $pct = round(($row['cnt']/$total_o)*100);
                $bc = $os_colors[$row['status']]??'bg-gray-400';
            ?>
            <div>
                <div class="flex justify-between text-xs mb-1">
                    <span class="text-gray-400 capitalize"><?= str_replace('_',' ',$row['status']) ?></span>
                    <span class="text-white font-semibold"><?= $row['cnt'] ?></span>
                </div>
                <div class="h-1.5 bg-white/5 rounded-full overflow-hidden">
                    <div class="h-full <?= $bc ?> rounded-full transition-all duration-1000" style="width:<?= $pct ?>%"></div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <div class="mt-5 pt-4 border-t border-white/5">
            <h4 class="text-white font-bold text-xs mb-3 uppercase tracking-wider">Quick Links</h4>
            <div class="space-y-2">
                <a href="<?= BASE_URL ?>/admin/products.php?action=add_form" class="flex items-center gap-2 text-xs text-gray-400 hover:text-orange-400 transition-colors p-2 hover:bg-white/3 rounded-lg">
                    <i class="fas fa-plus text-orange-400 w-4"></i> Add New Product
                </a>
                <a href="<?= BASE_URL ?>/admin/orders.php?status=shipped" class="flex items-center gap-2 text-xs text-gray-400 hover:text-orange-400 transition-colors p-2 hover:bg-white/3 rounded-lg">
                    <i class="fas fa-truck text-blue-400 w-4"></i> Shipped Orders
                </a>
                <a href="<?= BASE_URL ?>/admin/users.php" class="flex items-center gap-2 text-xs text-gray-400 hover:text-orange-400 transition-colors p-2 hover:bg-white/3 rounded-lg">
                    <i class="fas fa-users text-purple-400 w-4"></i> Manage Users
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
