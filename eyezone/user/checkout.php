<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$pageTitle = 'Checkout – EyeZone';
$uid = intval($_SESSION['user_id']);

// Fetch cart
$cartItems = $conn->query("SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.sale_price, p.stock, p.image FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=$uid");
$items = [];
$subtotal = 0;
while ($row = $cartItems->fetch_assoc()) {
    $row['unit_price'] = $row['sale_price'] ?? $row['price'];
    $row['item_total'] = $row['unit_price'] * $row['quantity'];
    $subtotal += $row['item_total'];
    $items[] = $row;
}

if (empty($items)) {
    setFlash('error', 'Your cart is empty!');
    redirect(BASE_URL . '/user/cart.php');
}

$shipping = $subtotal > 500 ? 0 : 49;
$discount = 0;

if (isset($_SESSION['coupon'])) {
    $code = $conn->real_escape_string($_SESSION['coupon']['code']);
    $cpn  = $conn->query("SELECT * FROM coupons WHERE code='$code' AND is_active=1 LIMIT 1")->fetch_assoc();
    if ($cpn && $subtotal >= $cpn['min_order']) {
        $discount = $cpn['type'] === 'percentage' ? ($subtotal * $cpn['value'] / 100) : $cpn['value'];
        $discount = min($discount, $subtotal);
    }
}
$final = $subtotal + $shipping - $discount;

// Fetch user info
$userInfo = $conn->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();

// Process Order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($_POST['shipping_name'] ?? '');
    $phone   = sanitize($_POST['shipping_phone'] ?? '');
    $address = sanitize($_POST['shipping_address'] ?? '');
    $city    = sanitize($_POST['shipping_city'] ?? '');
    $state   = sanitize($_POST['shipping_state'] ?? '');
    $pin     = sanitize($_POST['shipping_pincode'] ?? '');
    $payment = sanitize($_POST['payment_method'] ?? 'cod');
    $notes   = sanitize($_POST['notes'] ?? '');

    if (empty($name)||empty($phone)||empty($address)||empty($city)||empty($pin)) {
        $error = 'Please fill all required shipping fields.';
    } else {
        $orderNum = generateOrderNumber();
        $stmt = $conn->prepare("INSERT INTO orders (user_id,order_number,total_amount,discount_amount,shipping_amount,final_amount,status,payment_method,payment_status,shipping_name,shipping_phone,shipping_address,shipping_city,shipping_state,shipping_pincode,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $initialStatus = 'pending';
        $pStatus = $payment === 'cod' ? 'pending' : 'paid';
        $stmt->bind_param('isddddssssssssss', $uid,$orderNum,$subtotal,$discount,$shipping,$final,$initialStatus,$payment,$pStatus,$name,$phone,$address,$city,$state,$pin,$notes);
        $stmt->execute();
        $orderId = $conn->insert_id;
        $stmt->close();

        // Insert items & reduce stock
        foreach ($items as $item) {
            $imgField = $conn->real_escape_string($item['image']??'');
            $nameField = $conn->real_escape_string($item['name']);
            $conn->query("INSERT INTO order_items (order_id,product_id,product_name,product_image,quantity,price,total) VALUES ($orderId,{$item['product_id']},'$nameField','$imgField',{$item['quantity']},{$item['unit_price']},{$item['item_total']})");
            $conn->query("UPDATE products SET stock=stock-{$item['quantity']} WHERE id={$item['product_id']}");
        }

        // Add initial tracking entry
        $conn->query("INSERT INTO order_tracking (order_id, status, message, location) VALUES ($orderId, 'Order Placed', 'Your order has been placed successfully. We will confirm it shortly.', 'EyeZone Warehouse')");

        // Update coupon usage
        if (isset($_SESSION['coupon'])) {
            $code = $conn->real_escape_string($_SESSION['coupon']['code']);
            $conn->query("UPDATE coupons SET used_count=used_count+1 WHERE code='$code'");
            unset($_SESSION['coupon']);
        }

        // Clear cart
        $conn->query("DELETE FROM cart WHERE user_id=$uid");

        setFlash('success', "Order #$orderNum placed successfully! 🎉");
        redirect(BASE_URL . '/user/order_detail.php?id=' . $orderId);
    }
}

include __DIR__ . '/../includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Steps -->
        <div class="flex items-center justify-center gap-2 mb-8">
            <div class="flex items-center gap-2 text-xs">
                <div class="w-7 h-7 rounded-full bg-green-500 flex items-center justify-center text-white font-bold"><i class="fas fa-check text-xs"></i></div>
                <span class="text-green-400 font-medium hidden sm:inline">Cart</span>
            </div>
            <div class="w-8 h-px bg-gray-700"></div>
            <div class="flex items-center gap-2 text-xs">
                <div class="w-7 h-7 rounded-full btn-primary flex items-center justify-center text-white font-bold">2</div>
                <span class="text-white font-medium hidden sm:inline">Checkout</span>
            </div>
            <div class="w-8 h-px bg-gray-700"></div>
            <div class="flex items-center gap-2 text-xs">
                <div class="w-7 h-7 rounded-full bg-gray-800 border border-white/10 flex items-center justify-center text-gray-500 font-bold">3</div>
                <span class="text-gray-500 hidden sm:inline">Confirmation</span>
            </div>
        </div>

        <?php if (isset($error)): ?>
        <div class="mb-6 px-4 py-3 rounded-xl bg-red-500/20 text-red-300 border border-red-500/30 text-sm">
            <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Shipping Form -->
                <div class="lg:col-span-2 space-y-4">
                    <div class="bg-gray-900 border border-white/5 rounded-2xl p-6">
                        <h3 class="text-white font-bold text-base mb-4">
                            <i class="fas fa-map-marker-alt text-orange-400 mr-2"></i>Shipping Address
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Full Name *</label>
                                <input type="text" name="shipping_name" required
                                    value="<?= htmlspecialchars($_POST['shipping_name'] ?? $userInfo['name']) ?>"
                                    placeholder="Your full name"
                                    class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-2.5 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Phone *</label>
                                <input type="tel" name="shipping_phone" required
                                    value="<?= htmlspecialchars($_POST['shipping_phone'] ?? $userInfo['phone']) ?>"
                                    placeholder="10-digit mobile number"
                                    class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-2.5 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Address *</label>
                                <textarea name="shipping_address" required rows="2"
                                    placeholder="House/Flat no., Street, Area"
                                    class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-2.5 text-sm rounded-xl resize-none focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all"><?= htmlspecialchars($_POST['shipping_address'] ?? $userInfo['address'] ?? '') ?></textarea>
                            </div>
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">City *</label>
                                <input type="text" name="shipping_city" required
                                    value="<?= htmlspecialchars($_POST['shipping_city'] ?? '') ?>"
                                    placeholder="e.g. Mumbai"
                                    class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-2.5 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">State</label>
                                <input type="text" name="shipping_state"
                                    value="<?= htmlspecialchars($_POST['shipping_state'] ?? '') ?>"
                                    placeholder="e.g. Maharashtra"
                                    class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-2.5 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">PIN Code *</label>
                                <input type="text" name="shipping_pincode" required maxlength="10"
                                    value="<?= htmlspecialchars($_POST['shipping_pincode'] ?? '') ?>"
                                    placeholder="e.g. 400001"
                                    class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-2.5 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Order Notes (Optional)</label>
                                <input type="text" name="notes" placeholder="Any special instructions for delivery"
                                    class="w-full bg-[#121026] text-white placeholder-gray-500 border border-white/15 px-4 py-2.5 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="bg-gray-900 border border-white/5 rounded-2xl p-6">
                        <h3 class="text-white font-bold text-base mb-4">
                            <i class="fas fa-credit-card text-orange-400 mr-2"></i>Payment Method
                        </h3>
                        <div class="space-y-3">
                            <?php
                            $pmethods = [
                                ['value'=>'cod','icon'=>'fa-money-bill-wave','label'=>'Cash on Delivery','desc'=>'Pay when your order arrives','color'=>'text-green-400'],
                                ['value'=>'online','icon'=>'fa-mobile-alt','label'=>'UPI / Net Banking','desc'=>'Pay via UPI, IMPS, NEFT','color'=>'text-blue-400'],
                                ['value'=>'card','icon'=>'fa-credit-card','label'=>'Credit / Debit Card','desc'=>'Visa, Mastercard, RuPay','color'=>'text-purple-400'],
                            ];
                            foreach($pmethods as $pm):
                            ?>
                            <label class="flex items-center gap-4 p-4 border rounded-xl cursor-pointer transition-all hover:border-orange-500/30 border-white/5 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-500/5">
                                <input type="radio" name="payment_method" value="<?= $pm['value'] ?>"
                                    <?= ($pm['value']==='cod') ? 'checked' : '' ?> class="accent-orange-500 mt-0.5">
                                <div class="w-9 h-9 bg-white/5 rounded-lg flex items-center justify-center shrink-0">
                                    <i class="fas <?= $pm['icon'] ?> <?= $pm['color'] ?>"></i>
                                </div>
                                <div>
                                    <p class="text-white text-sm font-semibold"><?= $pm['label'] ?></p>
                                    <p class="text-gray-500 text-xs"><?= $pm['desc'] ?></p>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div>
                    <div class="bg-gray-900 border border-white/5 rounded-2xl p-5 sticky top-20">
                        <h3 class="text-white font-bold text-base mb-4">Order Summary</h3>

                        <!-- Items -->
                        <div class="space-y-3 mb-4 max-h-48 overflow-y-auto">
                            <?php foreach($items as $item): ?>
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 shrink-0 bg-gray-800 rounded-lg flex items-center justify-center overflow-hidden">
                                    <?php if ($item['image']): ?><img src="<?= BASE_URL ?>/uploads/products/<?= $item['image'] ?>" class="w-full h-full object-cover"><?php else: ?><i class="fas fa-glasses text-gray-600 text-sm"></i><?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-white text-xs truncate"><?= htmlspecialchars($item['name']) ?></p>
                                    <p class="text-gray-500 text-xs">Qty: <?= $item['quantity'] ?></p>
                                </div>
                                <span class="text-white text-xs font-bold shrink-0"><?= formatPrice($item['item_total']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="space-y-2 text-sm border-t border-white/5 pt-4">
                            <div class="flex justify-between text-gray-400"><span>Subtotal</span><span class="text-white"><?= formatPrice($subtotal) ?></span></div>
                            <div class="flex justify-between text-gray-400"><span>Shipping</span><span class="<?= $shipping===0?'text-green-400':'text-white' ?>"><?= $shipping===0?'FREE':formatPrice($shipping) ?></span></div>
                            <?php if ($discount>0): ?><div class="flex justify-between text-green-400"><span>Discount</span><span>−<?= formatPrice($discount) ?></span></div><?php endif; ?>
                        </div>

                        <div class="border-t border-white/5 mt-4 pt-4 flex justify-between items-center mb-5">
                            <span class="text-white font-bold">Total</span>
                            <span class="text-white font-black text-xl"><?= formatPrice($final) ?></span>
                        </div>

                        <button type="submit" class="w-full btn-primary text-white font-bold py-4 rounded-xl text-sm hover:opacity-90 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-lock text-xs"></i> Place Order – <?= formatPrice($final) ?>
                        </button>

                        <p class="text-gray-600 text-xs text-center mt-3">
                            <i class="fas fa-shield-alt text-green-400 mr-1"></i>
                            Secure checkout. Your info is protected.
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
