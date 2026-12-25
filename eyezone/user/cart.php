<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$pageTitle = 'My Cart – EyeZone';
$uid = intval($_SESSION['user_id']);

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pid = intval($_POST['product_id'] ?? 0);
        $qty = max(1, intval($_POST['quantity'] ?? 1));
        if ($pid > 0) {
            $exists = $conn->query("SELECT id, quantity FROM cart WHERE user_id=$uid AND product_id=$pid");
            if ($exists->num_rows) {
                $row = $exists->fetch_assoc();
                $newQty = $row['quantity'] + $qty;
                $conn->query("UPDATE cart SET quantity=$newQty WHERE id={$row['id']}");
            } else {
                $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($uid, $pid, $qty)");
            }
            setFlash('success', 'Item added to cart!');
        }
    } elseif ($action === 'update') {
        $cartId = intval($_POST['cart_id'] ?? 0);
        $qty    = max(1, intval($_POST['quantity'] ?? 1));
        $conn->query("UPDATE cart SET quantity=$qty WHERE id=$cartId AND user_id=$uid");
    } elseif ($action === 'remove') {
        $cartId = intval($_POST['cart_id'] ?? 0);
        $conn->query("DELETE FROM cart WHERE id=$cartId AND user_id=$uid");
        setFlash('success', 'Item removed from cart.');
    } elseif ($action === 'clear') {
        $conn->query("DELETE FROM cart WHERE user_id=$uid");
        setFlash('success', 'Cart cleared.');
    }

    redirect(BASE_URL . '/user/cart.php');
}

// Fetch cart items
$cartItems = $conn->query("
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.slug, p.price, p.sale_price, p.stock, p.image, p.brand, cat.name as cat_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    LEFT JOIN categories cat ON p.category_id = cat.id
    WHERE c.user_id = $uid
");

$subtotal = 0;
$items    = [];
while ($row = $cartItems->fetch_assoc()) {
    $row['unit_price'] = $row['sale_price'] ?? $row['price'];
    $row['item_total'] = $row['unit_price'] * $row['quantity'];
    $subtotal += $row['item_total'];
    $items[] = $row;
}

$shipping = $subtotal > 500 ? 0 : 49;
$total    = $subtotal + $shipping;

// Coupon
$discount = 0;
$couponMsg = '';
if (isset($_SESSION['coupon'])) {
    $code = $conn->real_escape_string($_SESSION['coupon']['code']);
    $cpn  = $conn->query("SELECT * FROM coupons WHERE code='$code' AND is_active=1 LIMIT 1")->fetch_assoc();
    if ($cpn && $subtotal >= $cpn['min_order']) {
        $discount = $cpn['type'] === 'percentage' ? ($subtotal * $cpn['value'] / 100) : $cpn['value'];
        $discount = min($discount, $subtotal);
        $total    = $subtotal + $shipping - $discount;
        $couponMsg = 'Coupon applied: ' . htmlspecialchars($cpn['code']);
    }
}

// Apply coupon
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['coupon'])) {
    $code = $conn->real_escape_string(strtoupper(trim($_GET['coupon'])));
    $cpn  = $conn->query("SELECT * FROM coupons WHERE code='$code' AND is_active=1 LIMIT 1")->fetch_assoc();
    if ($cpn) {
        if ($subtotal < $cpn['min_order']) {
            setFlash('error', 'Minimum order ₹' . number_format($cpn['min_order']) . ' required for this coupon.');
        } else {
            $_SESSION['coupon'] = ['code' => $cpn['code']];
            setFlash('success', 'Coupon applied!');
        }
    } else {
        setFlash('error', 'Invalid coupon code.');
        unset($_SESSION['coupon']);
    }
    redirect(BASE_URL . '/user/cart.php');
}
if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['coupon']);
    redirect(BASE_URL . '/user/cart.php');
}

include __DIR__ . '/../includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex items-center justify-between mb-8">
            <h1 class="text-2xl font-black text-white">
                <i class="fas fa-shopping-cart text-orange-400 mr-2"></i>My Cart
                <span class="text-gray-500 text-base font-normal ml-2">(<?= count($items) ?> items)</span>
            </h1>
            <?php if (count($items) > 0): ?>
            <form method="POST">
                <input type="hidden" name="action" value="clear">
                <button type="submit" onclick="return confirm('Clear cart?')" class="text-red-400 text-sm hover:text-red-300 flex items-center gap-1 transition-colors">
                    <i class="fas fa-trash text-xs"></i> Clear Cart
                </button>
            </form>
            <?php endif; ?>
        </div>

        <?php if (empty($items)): ?>
        <!-- Empty Cart -->
        <div class="text-center py-20">
            <div class="w-24 h-24 bg-gray-900 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-shopping-cart text-4xl text-gray-600"></i>
            </div>
            <h2 class="text-white text-xl font-bold mb-2">Your cart is empty</h2>
            <p class="text-gray-500 text-sm mb-6">Add some products to continue shopping!</p>
            <a href="<?= BASE_URL ?>/products.php" class="btn-primary text-white px-8 py-3 rounded-xl font-bold text-sm inline-flex items-center gap-2">
                <i class="fas fa-shopping-bag"></i> Start Shopping
            </a>
        </div>

        <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <!-- Cart Items -->
            <div class="lg:col-span-2 space-y-3">
                <?php foreach($items as $item): ?>
                <div class="bg-gray-900 border border-white/5 rounded-2xl p-4 flex items-center gap-4 hover:border-white/10 transition-all">
                    <!-- Image -->
                    <div class="w-20 h-20 shrink-0 bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl flex items-center justify-center overflow-hidden">
                        <?php if ($item['image'] && file_exists(__DIR__.'/../uploads/products/'.$item['image'])): ?>
                        <img src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($item['image']) ?>" alt="" class="w-full h-full object-cover">
                        <?php else: ?>
                        <i class="fas fa-glasses text-2xl text-gray-600"></i>
                        <?php endif; ?>
                    </div>

                    <!-- Info -->
                    <div class="flex-1 min-w-0">
                        <p class="text-orange-400 text-xs mb-0.5"><?= htmlspecialchars($item['cat_name']??'') ?></p>
                        <h3 class="text-white text-sm font-semibold truncate">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($item['slug']) ?>" class="hover:text-orange-300"><?= htmlspecialchars($item['name']) ?></a>
                        </h3>
                        <?php if ($item['brand']): ?>
                        <p class="text-gray-500 text-xs"><?= htmlspecialchars($item['brand']) ?></p>
                        <?php endif; ?>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-white font-bold text-sm"><?= formatPrice($item['unit_price']) ?></span>
                            <?php if ($item['sale_price'] && $item['sale_price'] < $item['price']): ?>
                            <span class="text-gray-600 line-through text-xs"><?= formatPrice($item['price']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Qty + Actions -->
                    <div class="flex flex-col items-end gap-2 shrink-0">
                        <span class="text-white font-black text-base"><?= formatPrice($item['item_total']) ?></span>
                        <form method="POST" class="flex items-center gap-1">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                            <div class="flex items-center border border-white/10 rounded-lg overflow-hidden">
                                <button type="button" onclick="changeCartQty(this,-1,<?= $item['stock'] ?>)" class="w-7 h-7 text-gray-400 hover:text-white hover:bg-white/5 transition-all text-sm font-bold">−</button>
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>"
                                    class="w-10 h-7 !bg-transparent !border-0 text-white text-center text-xs focus:outline-none" onchange="this.form.submit()">
                                <button type="button" onclick="changeCartQty(this,1,<?= $item['stock'] ?>)" class="w-7 h-7 text-gray-400 hover:text-white hover:bg-white/5 transition-all text-sm font-bold">+</button>
                            </div>
                        </form>
                        <form method="POST">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                            <button type="submit" class="text-red-400 hover:text-red-300 transition-colors text-xs flex items-center gap-1">
                                <i class="fas fa-trash text-xs"></i> Remove
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-gray-900 border border-white/5 rounded-2xl p-5 sticky top-20">
                    <h3 class="text-white font-bold text-base mb-4">Order Summary</h3>

                    <!-- Coupon -->
                    <div class="mb-4">
                        <?php if (isset($_SESSION['coupon'])): ?>
                        <div class="flex items-center justify-between bg-green-500/10 border border-green-500/20 rounded-xl px-3 py-2 text-xs">
                            <span class="text-green-400"><i class="fas fa-tag mr-1"></i><?= htmlspecialchars($_SESSION['coupon']['code']) ?> applied</span>
                            <a href="?remove_coupon=1" class="text-red-400 hover:text-red-300"><i class="fas fa-times"></i></a>
                        </div>
                        <?php else: ?>
                        <form action="cart.php" method="GET" class="flex gap-2">
                            <input type="text" name="coupon" placeholder="Coupon code"
                                class="flex-1 !bg-white/5 !border-white/10 !rounded-xl px-3 py-2 text-sm text-white placeholder-gray-500">
                            <button type="submit" class="btn-primary text-white px-3 py-2 rounded-xl text-xs font-bold">Apply</button>
                        </form>
                        <p class="text-gray-600 text-xs mt-1">Try: <span class="text-orange-400 cursor-pointer" onclick="document.querySelector('[name=coupon]').value='EYEZONE10'">EYEZONE10</span> or <span class="text-orange-400 cursor-pointer" onclick="document.querySelector('[name=coupon]').value='FLAT200'">FLAT200</span></p>
                        <?php endif; ?>
                    </div>

                    <div class="space-y-2.5 text-sm border-t border-white/5 pt-4">
                        <div class="flex justify-between text-gray-400">
                            <span>Subtotal (<?= count($items) ?> items)</span>
                            <span class="text-white"><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div class="flex justify-between text-gray-400">
                            <span>Shipping</span>
                            <span class="<?= $shipping===0 ? 'text-green-400 font-medium' : 'text-white' ?>">
                                <?= $shipping===0 ? 'FREE' : formatPrice($shipping) ?>
                            </span>
                        </div>
                        <?php if ($discount > 0): ?>
                        <div class="flex justify-between text-green-400">
                            <span>Discount</span>
                            <span>−<?= formatPrice($discount) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($shipping > 0): ?>
                        <p class="text-gray-600 text-xs">Add <?= formatPrice(500-$subtotal) ?> more for free shipping</p>
                        <?php endif; ?>
                    </div>

                    <div class="border-t border-white/5 mt-4 pt-4 flex justify-between items-center mb-5">
                        <span class="text-white font-bold">Total</span>
                        <span class="text-white font-black text-xl"><?= formatPrice($total) ?></span>
                    </div>

                    <a href="<?= BASE_URL ?>/user/checkout.php" class="w-full btn-primary text-white font-bold py-3.5 rounded-xl text-sm flex items-center justify-center gap-2 hover:opacity-90 transition-all">
                        <i class="fas fa-lock text-xs"></i> Proceed to Checkout
                    </a>
                    <a href="<?= BASE_URL ?>/products.php" class="block text-center text-gray-500 text-xs mt-3 hover:text-gray-300 transition-colors">
                        <i class="fas fa-arrow-left mr-1"></i>Continue Shopping
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
function changeCartQty(btn, delta, maxStock) {
    const input = btn.parentElement.querySelector('input[name="quantity"]');
    let val = parseInt(input.value) + delta;
    val = Math.max(1, Math.min(maxStock, val));
    input.value = val;
    input.form.submit();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
