<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$pageTitle = 'My Orders – EyeZone';
$uid = intval($_SESSION['user_id']);

$status  = sanitize($_GET['status'] ?? '');
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page-1)*$perPage;

$where = "user_id=$uid";
if ($status) $where .= " AND status='$status'";

$total  = $conn->query("SELECT COUNT(*) as c FROM orders WHERE $where")->fetch_assoc()['c'];
$pages  = ceil($total/$perPage);
$orders = $conn->query("SELECT * FROM orders WHERE $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");

include __DIR__ . '/../includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-black text-white"><i class="fas fa-box text-orange-400 mr-2"></i>My Orders</h1>
            <a href="<?= BASE_URL ?>/products.php" class="btn-primary text-white text-xs font-bold px-4 py-2 rounded-xl">
                <i class="fas fa-plus mr-1"></i> Shop More
            </a>
        </div>

        <!-- Status Filter Tabs -->
        <div class="flex flex-wrap gap-2 mb-6">
            <?php
            $tabs = [''=>'All','pending'=>'Pending','confirmed'=>'Confirmed','processing'=>'Processing','shipped'=>'Shipped','out_for_delivery'=>'Out for Delivery','delivered'=>'Delivered','cancelled'=>'Cancelled'];
            foreach($tabs as $val=>$lbl):
                $cnt = $conn->query("SELECT COUNT(*) as c FROM orders WHERE user_id=$uid" . ($val?" AND status='$val'":""))->fetch_assoc()['c'];
            ?>
            <a href="?status=<?= $val ?>"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all <?= $status===$val ? 'btn-primary text-white' : 'bg-gray-900 border border-white/5 text-gray-400 hover:text-white hover:border-white/20' ?>">
                <?= $lbl ?> (<?= $cnt ?>)
            </a>
            <?php endforeach; ?>
        </div>

        <?php if ($orders->num_rows === 0): ?>
        <div class="text-center py-16">
            <i class="fas fa-box-open text-5xl text-gray-700 mb-4"></i>
            <h2 class="text-white font-bold text-lg mb-2">No orders found</h2>
            <p class="text-gray-500 text-sm mb-5">
                <?= $status ? "No $status orders found." : "You haven't placed any orders yet." ?>
            </p>
            <a href="<?= BASE_URL ?>/products.php" class="btn-primary text-white px-6 py-2.5 rounded-xl text-sm font-bold inline-block">Start Shopping</a>
        </div>
        <?php else: ?>
        <div class="space-y-3">
            <?php while($o = $orders->fetch_assoc()):
                $statusColors=['pending'=>['bg-yellow-500/10 text-yellow-400','fa-clock'],'confirmed'=>['bg-blue-500/10 text-blue-400','fa-check'],'processing'=>['bg-blue-500/10 text-blue-400','fa-cog'],'shipped'=>['bg-orange-500/10 text-orange-400','fa-truck'],'out_for_delivery'=>['bg-orange-500/10 text-orange-400','fa-motorcycle'],'delivered'=>['bg-green-500/10 text-green-400','fa-check-circle'],'cancelled'=>['bg-red-500/10 text-red-400','fa-times-circle'],'refunded'=>['bg-gray-500/10 text-gray-400','fa-undo']];
                [$sc,$si] = $statusColors[$o['status']] ?? ['bg-gray-500/10 text-gray-400','fa-circle'];
                // Get item count
                $itemCnt = $conn->query("SELECT COUNT(*) as c FROM order_items WHERE order_id={$o['id']}")->fetch_assoc()['c'];
            ?>
            <div class="bg-gray-900 border border-white/5 rounded-2xl p-5 hover:border-white/10 transition-all">
                <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <p class="text-white font-bold text-sm"><?= htmlspecialchars($o['order_number']) ?></p>
                            <span class="px-2 py-0.5 rounded-lg text-xs font-semibold <?= $sc ?>">
                                <i class="fas <?= $si ?> mr-1"></i><?= ucfirst(str_replace('_',' ',$o['status'])) ?>
                            </span>
                        </div>
                        <p class="text-gray-500 text-xs"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?> • <?= $itemCnt ?> item(s)</p>
                    </div>
                    <div class="text-right">
                        <p class="text-white font-black text-lg"><?= formatPrice($o['final_amount']) ?></p>
                        <p class="text-gray-500 text-xs uppercase"><?= $o['payment_method'] ?> • <?= $o['payment_status'] ?></p>
                    </div>
                </div>

                <!-- Shipping Info -->
                <div class="bg-white/3 rounded-xl px-3 py-2 text-xs text-gray-400 mb-3">
                    <i class="fas fa-map-marker-alt text-orange-400 mr-1"></i>
                    <?= htmlspecialchars($o['shipping_address'].', '.$o['shipping_city'].', '.$o['shipping_state'].' – '.$o['shipping_pincode']) ?>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/user/order_detail.php?id=<?= $o['id'] ?>" class="btn-primary text-white text-xs font-bold px-4 py-2 rounded-xl hover:opacity-90 transition-all">
                        <i class="fas fa-eye mr-1"></i> View Details
                    </a>
                    <a href="<?= BASE_URL ?>/user/track_order.php?id=<?= $o['id'] ?>" class="bg-blue-500/10 text-blue-400 border border-blue-500/20 text-xs font-bold px-4 py-2 rounded-xl hover:bg-blue-500/20 transition-all">
                        <i class="fas fa-map-marker-alt mr-1"></i> Track Order
                    </a>
                    <?php if (in_array($o['status'],['pending','confirmed'])): ?>
                    <a href="<?= BASE_URL ?>/user/cancel_order.php?id=<?= $o['id'] ?>" class="bg-red-500/10 text-red-400 border border-red-500/20 text-xs font-bold px-4 py-2 rounded-xl hover:bg-red-500/20 transition-all" onclick="return confirm('Cancel this order?')">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <div class="flex justify-center gap-2 mt-6">
            <?php for($i=1;$i<=$pages;$i++): ?>
            <a href="?status=<?= $status ?>&page=<?= $i ?>" class="w-9 h-9 flex items-center justify-center rounded-xl text-sm font-semibold transition-all <?= $i===$page?'btn-primary text-white':'bg-gray-900 border border-white/10 text-gray-400 hover:text-white' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
