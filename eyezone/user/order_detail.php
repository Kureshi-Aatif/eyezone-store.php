<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$uid = intval($_SESSION['user_id']);
$oid = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param('ii', $oid, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) { redirect(BASE_URL . '/user/orders.php'); }

$pageTitle = 'Order #'.$order['order_number'].' – EyeZone';

$orderItems = $conn->query("SELECT oi.*, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id=p.id WHERE oi.order_id=$oid");
$tracking   = $conn->query("SELECT * FROM order_tracking WHERE order_id=$oid ORDER BY created_at ASC");

$statusColors=['pending'=>'bg-yellow-500/10 text-yellow-400','confirmed'=>'bg-blue-500/10 text-blue-400','processing'=>'bg-blue-500/10 text-blue-400','shipped'=>'bg-orange-500/10 text-orange-400','out_for_delivery'=>'bg-orange-500/10 text-orange-400','delivered'=>'bg-green-500/10 text-green-400','cancelled'=>'bg-red-500/10 text-red-400','refunded'=>'bg-gray-500/10 text-gray-400'];
$sc = $statusColors[$order['status']] ?? 'bg-gray-500/10 text-gray-400';

include __DIR__ . '/../includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <a href="<?= BASE_URL ?>/user/orders.php" class="text-gray-500 hover:text-white transition-colors text-sm"><i class="fas fa-arrow-left mr-1"></i>Orders</a>
                    <span class="text-gray-600">/</span>
                    <span class="text-white text-sm font-bold"><?= $order['order_number'] ?></span>
                </div>
                <h1 class="text-2xl font-black text-white">Order Details</h1>
            </div>
            <span class="px-3 py-1.5 rounded-xl text-sm font-semibold <?= $sc ?>"><?= ucfirst(str_replace('_',' ',$order['status'])) ?></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Left: Items + Tracking -->
            <div class="lg:col-span-2 space-y-4">

                <!-- Items -->
                <div class="bg-gray-900 border border-white/5 rounded-2xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-white/5">
                        <h3 class="text-white font-bold text-sm">Order Items</h3>
                    </div>
                    <div class="divide-y divide-white/5">
                        <?php while($item = $orderItems->fetch_assoc()): ?>
                        <div class="flex items-center gap-4 px-5 py-4">
                            <div class="w-14 h-14 shrink-0 bg-gray-800 rounded-xl flex items-center justify-center overflow-hidden">
                                <?php if ($item['product_image'] && file_exists(__DIR__.'/../uploads/products/'.$item['product_image'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/products/<?= $item['product_image'] ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                <i class="fas fa-glasses text-gray-600"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1">
                                <p class="text-white text-sm font-semibold"><?= htmlspecialchars($item['product_name']) ?></p>
                                <p class="text-gray-500 text-xs">Qty: <?= $item['quantity'] ?> × <?= formatPrice($item['price']) ?></p>
                            </div>
                            <span class="text-white font-bold text-sm"><?= formatPrice($item['total']) ?></span>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- Order Tracking Timeline -->
                <div class="bg-gray-900 border border-white/5 rounded-2xl overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-white/5">
                        <h3 class="text-white font-bold text-sm"><i class="fas fa-route text-orange-400 mr-2"></i>Order Tracking</h3>
                        <a href="<?= BASE_URL ?>/user/track_order.php?id=<?= $oid ?>" class="text-orange-400 text-xs hover:text-orange-300">Full Tracking →</a>
                    </div>
                    <div class="p-5">
                        <?php if ($tracking->num_rows === 0): ?>
                        <p class="text-gray-500 text-sm text-center py-4">No tracking updates yet.</p>
                        <?php else: ?>
                        <div class="relative">
                            <div class="absolute left-4 top-0 bottom-0 w-px bg-white/5"></div>
                            <div class="space-y-4">
                                <?php $rows=[]; while($t=$tracking->fetch_assoc()) $rows[]=$t; $rows=array_reverse($rows); foreach($rows as $i=>$t): ?>
                                <div class="flex gap-4 relative">
                                    <div class="w-8 h-8 rounded-full shrink-0 flex items-center justify-center z-10 <?= $i===0 ? 'btn-primary' : 'bg-gray-800 border border-white/10' ?>">
                                        <i class="fas fa-circle text-xs <?= $i===0 ? 'text-white' : 'text-gray-600' ?>"></i>
                                    </div>
                                    <div class="flex-1 pb-2">
                                        <p class="text-white text-sm font-semibold"><?= htmlspecialchars($t['status']) ?></p>
                                        <p class="text-gray-400 text-xs"><?= htmlspecialchars($t['message']) ?></p>
                                        <?php if ($t['location']): ?><p class="text-gray-600 text-xs"><i class="fas fa-map-pin mr-1"></i><?= htmlspecialchars($t['location']) ?></p><?php endif; ?>
                                        <p class="text-gray-600 text-xs mt-0.5"><?= date('d M Y, h:i A', strtotime($t['created_at'])) ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Summary + Info -->
            <div class="space-y-4">

                <!-- Price Summary -->
                <div class="bg-gray-900 border border-white/5 rounded-2xl p-5">
                    <h3 class="text-white font-bold text-sm mb-4">Payment Summary</h3>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between text-gray-400"><span>Subtotal</span><span class="text-white"><?= formatPrice($order['total_amount']) ?></span></div>
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="flex justify-between text-green-400"><span>Discount</span><span>−<?= formatPrice($order['discount_amount']) ?></span></div>
                        <?php endif; ?>
                        <div class="flex justify-between text-gray-400">
                            <span>Shipping</span>
                            <span class="<?= $order['shipping_amount']==0?'text-green-400':'text-white' ?>"><?= $order['shipping_amount']==0?'FREE':formatPrice($order['shipping_amount']) ?></span>
                        </div>
                    </div>
                    <div class="border-t border-white/5 mt-3 pt-3 flex justify-between">
                        <span class="text-white font-bold">Total Paid</span>
                        <span class="text-white font-black text-lg"><?= formatPrice($order['final_amount']) ?></span>
                    </div>
                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span class="text-gray-500">Payment</span>
                        <span class="uppercase font-semibold <?= $order['payment_status']==='paid'?'text-green-400':'text-yellow-400' ?>"><?= $order['payment_method'].' · '.$order['payment_status'] ?></span>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="bg-gray-900 border border-white/5 rounded-2xl p-5">
                    <h3 class="text-white font-bold text-sm mb-3"><i class="fas fa-map-marker-alt text-orange-400 mr-2"></i>Shipping To</h3>
                    <p class="text-white text-sm font-semibold"><?= htmlspecialchars($order['shipping_name']) ?></p>
                    <p class="text-gray-400 text-xs mt-1"><?= htmlspecialchars($order['shipping_phone']) ?></p>
                    <p class="text-gray-400 text-xs mt-1"><?= htmlspecialchars($order['shipping_address']) ?></p>
                    <p class="text-gray-400 text-xs"><?= htmlspecialchars($order['shipping_city'].', '.$order['shipping_state'].' – '.$order['shipping_pincode']) ?></p>
                </div>

                <!-- Order Info -->
                <div class="bg-gray-900 border border-white/5 rounded-2xl p-5">
                    <h3 class="text-white font-bold text-sm mb-3">Order Info</h3>
                    <div class="space-y-2 text-xs text-gray-400">
                        <div class="flex justify-between"><span>Order No.</span><span class="text-white font-mono"><?= $order['order_number'] ?></span></div>
                        <div class="flex justify-between"><span>Placed On</span><span><?= date('d M Y', strtotime($order['created_at'])) ?></span></div>
                        <?php if ($order['tracking_number']): ?><div class="flex justify-between"><span>Tracking No.</span><span class="text-orange-400 font-mono"><?= $order['tracking_number'] ?></span></div><?php endif; ?>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex gap-2">
                    <a href="<?= BASE_URL ?>/user/track_order.php?id=<?= $oid ?>" class="flex-1 btn-primary text-white text-xs font-bold py-3 rounded-xl text-center hover:opacity-90 transition-all">
                        <i class="fas fa-map-marker-alt mr-1"></i> Track
                    </a>
                    <?php if (in_array($order['status'],['pending','confirmed'])): ?>
                    <a href="<?= BASE_URL ?>/user/cancel_order.php?id=<?= $oid ?>" class="flex-1 bg-red-500/10 text-red-400 border border-red-500/20 text-xs font-bold py-3 rounded-xl text-center hover:bg-red-500/20 transition-all" onclick="return confirm('Cancel this order?')">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
