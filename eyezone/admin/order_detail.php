<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'Order Detail – Admin';
$oid = intval($_GET['id'] ?? 0);

$order = $conn->query("SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=$oid LIMIT 1")->fetch_assoc();
if (!$order) { setFlash('error','Order not found.'); redirect(BASE_URL.'/admin/orders.php'); }

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $newStatus = $conn->real_escape_string($_POST['status'] ?? '');
        $trackMsg  = $conn->real_escape_string($_POST['tracking_message'] ?? '');
        $location  = $conn->real_escape_string($_POST['location'] ?? '');
        $trackNum  = $conn->real_escape_string($_POST['tracking_number'] ?? '');
        $payStatus = $conn->real_escape_string($_POST['payment_status'] ?? $order['payment_status']);

        $conn->query("UPDATE orders SET status='$newStatus', payment_status='$payStatus'" . ($trackNum ? ", tracking_number='$trackNum'" : "") . " WHERE id=$oid");

        if ($trackMsg) {
            $statusLabel = ucfirst(str_replace('_',' ',$newStatus));
            $conn->query("INSERT INTO order_tracking (order_id, status, message, location) VALUES ($oid, '$statusLabel', '$trackMsg', '$location')");
        }

        setFlash('success', 'Order updated successfully.');
        redirect(BASE_URL . '/admin/order_detail.php?id=' . $oid);
    }
}

$orderItems = $conn->query("SELECT oi.*, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id=p.id WHERE oi.order_id=$oid");
$tracking   = $conn->query("SELECT * FROM order_tracking WHERE order_id=$oid ORDER BY created_at DESC");

$statusColors=['pending'=>'badge-yellow','confirmed'=>'badge-blue','processing'=>'badge-blue','shipped'=>'badge-orange','out_for_delivery'=>'badge-orange','delivered'=>'badge-green','cancelled'=>'badge-red','refunded'=>'badge-gray'];
$sc = $statusColors[$order['status']] ?? 'badge-gray';

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex items-center gap-3 mb-6">
    <a href="<?= BASE_URL ?>/admin/orders.php" class="text-gray-500 hover:text-white transition-colors"><i class="fas fa-arrow-left"></i></a>
    <h2 class="text-white font-bold text-lg">Order #<?= $order['order_number'] ?></h2>
    <span class="px-3 py-1 rounded-xl text-xs font-semibold <?= $sc ?>"><?= ucfirst(str_replace('_',' ',$order['status'])) ?></span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Left -->
    <div class="lg:col-span-2 space-y-4">

        <!-- Update Status -->
        <div class="card p-5">
            <h3 class="text-white font-bold text-sm mb-4"><i class="fas fa-edit text-orange-400 mr-2"></i>Update Order</h3>
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Order Status</label>
                        <select name="status" class="w-full px-4 py-2.5 text-sm rounded-xl">
                            <?php foreach(['pending','confirmed','processing','shipped','out_for_delivery','delivered','cancelled','refunded'] as $st): ?>
                            <option value="<?= $st ?>" <?= $order['status']===$st?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Payment Status</label>
                        <select name="payment_status" class="w-full px-4 py-2.5 text-sm rounded-xl">
                            <?php foreach(['pending','paid','failed','refunded'] as $ps): ?>
                            <option value="<?= $ps ?>" <?= $order['payment_status']===$ps?'selected':'' ?>><?= ucfirst($ps) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Tracking Number</label>
                        <input type="text" name="tracking_number" value="<?= htmlspecialchars($order['tracking_number']??'') ?>" placeholder="e.g. DTDC123456789" class="w-full px-4 py-2.5 text-sm rounded-xl">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Current Location</label>
                        <input type="text" name="location" placeholder="e.g. Mumbai Sorting Facility" class="w-full px-4 py-2.5 text-sm rounded-xl">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-gray-400 text-xs mb-1">Tracking Message (adds to timeline)</label>
                        <input type="text" name="tracking_message" placeholder="e.g. Package picked up by courier partner" class="w-full px-4 py-2.5 text-sm rounded-xl">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn-primary text-white font-bold px-6 py-2.5 rounded-xl text-sm hover:opacity-90 transition-all">
                        <i class="fas fa-save mr-2"></i>Update Order
                    </button>
                </div>
            </form>
        </div>

        <!-- Items -->
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-white/5">
                <h3 class="text-white font-bold text-sm">Order Items</h3>
            </div>
            <div class="divide-y divide-white/5">
                <?php while($item=$orderItems->fetch_assoc()): ?>
                <div class="flex items-center gap-4 px-5 py-4">
                    <div class="w-12 h-12 shrink-0 bg-gray-800 rounded-xl overflow-hidden flex items-center justify-center">
                        <?php if ($item['product_image']): ?><img src="<?= BASE_URL ?>/uploads/products/<?= $item['product_image'] ?>" class="w-full h-full object-cover"><?php else: ?><i class="fas fa-glasses text-gray-600 text-sm"></i><?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <p class="text-white text-sm font-semibold"><?= htmlspecialchars($item['product_name']) ?></p>
                        <p class="text-gray-500 text-xs">Qty: <?= $item['quantity'] ?> × <?= formatPrice($item['price']) ?></p>
                    </div>
                    <span class="text-white font-bold"><?= formatPrice($item['total']) ?></span>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Tracking Timeline -->
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-white/5">
                <h3 class="text-white font-bold text-sm"><i class="fas fa-route text-orange-400 mr-2"></i>Tracking Timeline</h3>
            </div>
            <div class="p-5">
                <?php if ($tracking->num_rows===0): ?>
                <p class="text-gray-500 text-sm">No tracking updates yet.</p>
                <?php else: ?>
                <div class="relative">
                    <div class="absolute left-4 top-0 bottom-0 w-px bg-white/5"></div>
                    <div class="space-y-4">
                        <?php while($t=$tracking->fetch_assoc()): ?>
                        <div class="flex gap-4 relative">
                            <div class="w-8 h-8 rounded-full btn-primary shrink-0 z-10 flex items-center justify-center">
                                <i class="fas fa-circle text-white text-xs"></i>
                            </div>
                            <div class="flex-1 pt-1">
                                <div class="flex justify-between gap-2">
                                    <div>
                                        <p class="text-white text-sm font-semibold"><?= htmlspecialchars($t['status']) ?></p>
                                        <p class="text-gray-400 text-xs"><?= htmlspecialchars($t['message']) ?></p>
                                        <?php if ($t['location']): ?><p class="text-gray-600 text-xs"><i class="fas fa-map-pin text-orange-400 mr-1"></i><?= htmlspecialchars($t['location']) ?></p><?php endif; ?>
                                    </div>
                                    <p class="text-gray-600 text-xs shrink-0"><?= date('d M, h:i A', strtotime($t['created_at'])) ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right -->
    <div class="space-y-4">
        <!-- Summary -->
        <div class="card p-5">
            <h3 class="text-white font-bold text-sm mb-4">Payment Summary</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between text-gray-400"><span>Subtotal</span><span class="text-white"><?= formatPrice($order['total_amount']) ?></span></div>
                <?php if ($order['discount_amount']>0): ?><div class="flex justify-between text-green-400"><span>Discount</span><span>−<?= formatPrice($order['discount_amount']) ?></span></div><?php endif; ?>
                <div class="flex justify-between text-gray-400"><span>Shipping</span><span class="<?= $order['shipping_amount']==0?'text-green-400':'text-white' ?>"><?= $order['shipping_amount']==0?'FREE':formatPrice($order['shipping_amount']) ?></span></div>
            </div>
            <div class="border-t border-white/5 mt-3 pt-3 flex justify-between">
                <span class="text-white font-bold">Total</span>
                <span class="text-white font-black text-lg"><?= formatPrice($order['final_amount']) ?></span>
            </div>
        </div>

        <!-- Customer -->
        <div class="card p-5">
            <h3 class="text-white font-bold text-sm mb-3"><i class="fas fa-user text-orange-400 mr-2"></i>Customer</h3>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full btn-primary flex items-center justify-center text-white font-bold shrink-0"><?= strtoupper(substr($order['user_name'],0,1)) ?></div>
                <div>
                    <p class="text-white text-sm font-semibold"><?= htmlspecialchars($order['user_name']) ?></p>
                    <p class="text-gray-500 text-xs"><?= htmlspecialchars($order['user_email']) ?></p>
                    <?php if ($order['user_phone']): ?><p class="text-gray-500 text-xs"><?= htmlspecialchars($order['user_phone']) ?></p><?php endif; ?>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/admin/users.php?search=<?= urlencode($order['user_email']) ?>" class="text-orange-400 text-xs hover:text-orange-300 transition-colors">View Customer Profile →</a>
        </div>

        <!-- Shipping Address -->
        <div class="card p-5">
            <h3 class="text-white font-bold text-sm mb-3"><i class="fas fa-map-marker-alt text-orange-400 mr-2"></i>Shipping To</h3>
            <p class="text-white text-sm font-semibold"><?= htmlspecialchars($order['shipping_name']) ?></p>
            <p class="text-gray-400 text-xs mt-1"><?= htmlspecialchars($order['shipping_phone']) ?></p>
            <p class="text-gray-400 text-xs mt-1"><?= htmlspecialchars($order['shipping_address']) ?></p>
            <p class="text-gray-400 text-xs"><?= htmlspecialchars($order['shipping_city'].', '.$order['shipping_state'].' – '.$order['shipping_pincode']) ?></p>
            <?php if ($order['notes']): ?><p class="text-gray-600 text-xs mt-2 italic">"<?= htmlspecialchars($order['notes']) ?>"</p><?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
