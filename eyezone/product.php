<?php
require_once 'config/db.php';

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) { redirect(BASE_URL . '/products.php'); }

$stmt = $conn->prepare("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.slug=? AND p.is_active=1 LIMIT 1");
$stmt->bind_param('s', $slug);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$p) { redirect(BASE_URL . '/products.php'); }

$pageTitle = $p['name'] . ' – EyeZone';

// Related products
$catId    = intval($p['category_id']);
$pid      = intval($p['id']);
$related  = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.category_id=$catId AND p.id!=$pid AND p.is_active=1 LIMIT 4");

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cart'])) {
    requireUser();
    $qty = max(1, intval($_POST['qty'] ?? 1));
    $uid = intval($_SESSION['user_id']);
    // Check if already in cart
    $check = $conn->query("SELECT id, quantity FROM cart WHERE user_id=$uid AND product_id=$pid");
    if ($check->num_rows) {
        $row = $check->fetch_assoc();
        $conn->query("UPDATE cart SET quantity=quantity+$qty WHERE id=" . $row['id']);
    } else {
        $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($uid, $pid, $qty)");
    }
    setFlash('success', 'Added to cart!');
    redirect(BASE_URL . '/product.php?slug=' . urlencode($slug));
}

// Handle Wishlist
if (isset($_GET['wishlist'])) {
    requireUser();
    $uid = intval($_SESSION['user_id']);
    $exists = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND product_id=$pid");
    if ($exists->num_rows) {
        $conn->query("DELETE FROM wishlist WHERE user_id=$uid AND product_id=$pid");
        setFlash('success', 'Removed from wishlist.');
    } else {
        $conn->query("INSERT INTO wishlist (user_id, product_id) VALUES ($uid, $pid)");
        setFlash('success', 'Added to wishlist!');
    }
    redirect(BASE_URL . '/product.php?slug=' . urlencode($slug));
}

$inWishlist = false;
if (isUserLoggedIn()) {
    $uid = intval($_SESSION['user_id']);
    $wl = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND product_id=$pid");
    $inWishlist = $wl->num_rows > 0;
}

include 'includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-gray-500 mb-8">
            <a href="<?= BASE_URL ?>" class="hover:text-orange-400">Home</a>
            <i class="fas fa-chevron-right text-xs"></i>
            <a href="<?= BASE_URL ?>/products.php" class="hover:text-orange-400">Shop</a>
            <?php if ($p['cat_name']): ?>
            <i class="fas fa-chevron-right text-xs"></i>
            <a href="<?= BASE_URL ?>/products.php?category=<?= $p['cat_slug'] ?>" class="hover:text-orange-400"><?= htmlspecialchars($p['cat_name']) ?></a>
            <?php endif; ?>
            <i class="fas fa-chevron-right text-xs"></i>
            <span class="text-gray-300"><?= htmlspecialchars($p['name']) ?></span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 mb-16">

            <!-- Product Image & Gallery -->
            <div>
                <?php
                $galleryImages = !empty($p['images']) ? json_decode($p['images'], true) : [];
                if (!is_array($galleryImages) || empty($galleryImages)) {
                    $galleryImages = $p['image'] ? [$p['image']] : [];
                }
                ?>
                <div class="bg-gray-900 border border-white/10 rounded-3xl aspect-square flex items-center justify-center overflow-hidden relative shadow-2xl group">
                    <?php if ($p['image'] && file_exists(__DIR__.'/uploads/products/'.$p['image'])): ?>
                    <img id="mainProductImg" src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="w-full h-full object-cover transition-all duration-300">
                    <?php else: ?>
                    <div class="text-center">
                        <i class="fas fa-glasses text-8xl text-gray-600 mb-4"></i>
                        <p class="text-gray-500"><?= htmlspecialchars($p['brand']??'') ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($p['sale_price']): ?>
                    <span class="absolute top-4 left-4 bg-red-500 text-white text-xs font-black px-3 py-1 rounded-xl shadow-lg">
                        <?= round((($p['price']-$p['sale_price'])/$p['price'])*100) ?>% OFF
                    </span>
                    <?php endif; ?>
                </div>

                <?php if (count($galleryImages) > 1): ?>
                <div class="flex gap-3 mt-4 overflow-x-auto pb-2">
                    <?php foreach($galleryImages as $idx => $gImg): ?>
                        <?php if ($gImg && file_exists(__DIR__ . '/uploads/products/' . $gImg)): ?>
                        <img src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($gImg) ?>"
                             data-img-src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($gImg) ?>"
                             alt="Thumbnail <?= $idx+1 ?>"
                             class="gallery-thumb w-20 h-20 object-cover rounded-xl bg-gray-900 <?= $idx === 0 ? 'active' : '' ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Product Details -->
            <div>
                <?php if ($p['cat_name']): ?>
                <span class="text-orange-400 text-sm font-semibold"><?= htmlspecialchars($p['cat_name']) ?></span>
                <?php endif; ?>

                <h1 class="text-2xl lg:text-3xl font-black text-white mt-2 mb-1"><?= htmlspecialchars($p['name']) ?></h1>
                <?php if ($p['brand']): ?>
                <p class="text-gray-400 text-sm mb-4">by <span class="text-orange-300 font-medium"><?= htmlspecialchars($p['brand']) ?></span></p>
                <?php endif; ?>

                <!-- Rating -->
                <div class="flex items-center gap-2 mb-4">
                    <div class="flex text-yellow-400 text-sm">★★★★<span class="text-gray-600">★</span></div>
                    <span class="text-gray-500 text-xs">(127 reviews)</span>
                </div>

                <!-- Price -->
                <div class="flex items-end gap-3 mb-6">
                    <?php if ($p['sale_price']): ?>
                    <span class="text-3xl font-black text-white"><?= formatPrice($p['sale_price']) ?></span>
                    <span class="text-gray-500 line-through text-lg"><?= formatPrice($p['price']) ?></span>
                    <span class="bg-red-500/20 text-red-400 text-sm font-bold px-2 py-0.5 rounded-lg">
                        <?= round((($p['price']-$p['sale_price'])/$p['price'])*100) ?>% OFF
                    </span>
                    <?php else: ?>
                    <span class="text-3xl font-black text-white"><?= formatPrice($p['price']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Specs -->
                <div class="grid grid-cols-2 gap-3 mb-6">
                    <?php
                    $specs = [
                        'Frame Material' => $p['frame_material'],
                        'Frame Color'    => $p['frame_color'],
                        'Lens Type'      => $p['lens_type'],
                        'Gender'         => $p['gender'] ? ucfirst($p['gender']) : null,
                        'SKU'            => $p['sku'],
                        'Stock'          => $p['stock'] > 0 ? $p['stock'].' available' : '0 (Out of Stock)',
                    ];
                    foreach($specs as $key=>$val): if (!$val) continue; ?>
                    <div class="bg-white/3 border border-white/5 rounded-xl p-3">
                        <p class="text-gray-500 text-xs mb-0.5"><?= $key ?></p>
                        <p class="text-white text-sm font-medium"><?= htmlspecialchars($val) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Description -->
                <?php if ($p['description']): ?>
                <p class="text-gray-400 text-sm leading-relaxed mb-6"><?= htmlspecialchars($p['description']) ?></p>
                <?php endif; ?>

                <!-- Actions -->
                <?php if ($p['stock'] > 0): ?>
                <form method="POST" class="flex gap-3 items-center mb-4">
                    <input type="hidden" name="add_cart" value="1">
                    <div class="flex items-center border border-white/10 rounded-xl overflow-hidden">
                        <button type="button" onclick="changeQty(-1)" class="w-10 h-11 text-gray-400 hover:text-white hover:bg-white/5 transition-all text-lg font-bold">−</button>
                        <input type="number" name="qty" id="qtyInput" value="1" min="1" max="<?= $p['stock'] ?>" class="w-12 h-11 bg-transparent text-white text-center text-sm focus:outline-none">
                        <button type="button" onclick="changeQty(1)" class="w-10 h-11 text-gray-400 hover:text-white hover:bg-white/5 transition-all text-lg font-bold">+</button>
                    </div>
                    <?php if (isUserLoggedIn()): ?>
                    <button type="submit" class="flex-1 btn-primary text-white font-bold py-3 rounded-xl text-sm hover:opacity-90 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-cart-plus"></i> Add to Cart
                    </button>
                    <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="flex-1 btn-primary text-white font-bold py-3 rounded-xl text-sm hover:opacity-90 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-sign-in-alt"></i> Login to Buy
                    </a>
                    <?php endif; ?>
                </form>
                <?php else: ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-xl px-4 py-3 text-red-400 text-sm font-medium mb-4">
                    <i class="fas fa-times-circle mr-2"></i>Out of Stock – check back soon!
                </div>
                <?php endif; ?>

                <!-- Wishlist -->
                <?php if (isUserLoggedIn()): ?>
                <a href="?slug=<?= urlencode($slug) ?>&wishlist=1" class="flex items-center gap-2 text-sm <?= $inWishlist ? 'text-pink-400' : 'text-gray-400 hover:text-pink-400' ?> transition-colors">
                    <i class="fas fa-heart <?= $inWishlist ? '' : 'far' ?>"></i>
                    <?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>
                </a>
                <?php endif; ?>

                <!-- Delivery info -->
                <div class="mt-6 space-y-2">
                    <div class="flex items-center gap-3 text-xs text-gray-500">
                        <i class="fas fa-shipping-fast text-green-400 w-4"></i> Free delivery on orders above ₹500
                    </div>
                    <div class="flex items-center gap-3 text-xs text-gray-500">
                        <i class="fas fa-shield-alt text-blue-400 w-4"></i> 2-year manufacturer warranty
                    </div>
                    <div class="flex items-center gap-3 text-xs text-gray-500">
                        <i class="fas fa-undo text-orange-400 w-4"></i> 14-day easy returns
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if ($related->num_rows > 0): ?>
        <div>
            <h2 class="text-xl font-black text-white mb-6">You Might Also Like</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                <?php while($r = $related->fetch_assoc()): ?>
                <div class="product-card rounded-2xl overflow-hidden group">
                    <div class="bg-gradient-to-br from-gray-800 to-gray-900 aspect-square flex items-center justify-center overflow-hidden">
                        <?php if ($r['image'] && file_exists(__DIR__ . '/uploads/products/' . $r['image'])): ?>
                        <img src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($r['image']) ?>" alt="<?= htmlspecialchars($r['name']) ?>" class="w-full h-full object-cover img-zoom">
                        <?php else: ?>
                        <i class="fas fa-glasses text-4xl text-gray-600"></i>
                        <?php endif; ?>
                    </div>
                    <div class="p-3">
                        <h3 class="text-white text-xs font-semibold mb-1 line-clamp-2">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($r['slug']) ?>" class="hover:text-orange-300 transition-colors"><?= htmlspecialchars($r['name']) ?></a>
                        </h3>
                        <p class="text-white font-bold text-sm"><?= formatPrice($r['sale_price'] ?? $r['price']) ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
function changeQty(delta) {
    const inp = document.getElementById('qtyInput');
    const max = parseInt(inp.max);
    let val = parseInt(inp.value) + delta;
    inp.value = Math.max(1, Math.min(max, val));
}
</script>

<?php include 'includes/footer.php'; ?>
