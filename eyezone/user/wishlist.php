<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$pageTitle = 'My Wishlist – EyeZone';
$uid = intval($_SESSION['user_id']);

// Handle add/remove
if (isset($_GET['add'])) {
    $pid = intval($_GET['add']);
    $conn->query("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES ($uid, $pid)");
    setFlash('success','Added to wishlist!');
    redirect(BASE_URL . '/user/wishlist.php');
}
if (isset($_GET['remove'])) {
    $pid = intval($_GET['remove']);
    $conn->query("DELETE FROM wishlist WHERE user_id=$uid AND product_id=$pid");
    setFlash('success','Removed from wishlist.');
    redirect(BASE_URL . '/user/wishlist.php');
}

$items = $conn->query("SELECT p.*, c.name as cat_name, w.id as wid FROM wishlist w JOIN products p ON w.product_id=p.id LEFT JOIN categories c ON p.category_id=c.id WHERE w.user_id=$uid ORDER BY w.created_at DESC");

include __DIR__ . '/../includes/header.php';
?>
<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-black text-white mb-6"><i class="fas fa-heart text-pink-400 mr-2"></i>My Wishlist</h1>

        <?php if ($items->num_rows === 0): ?>
        <div class="text-center py-20">
            <i class="fas fa-heart text-5xl text-gray-700 mb-4"></i>
            <h2 class="text-white font-bold text-lg mb-2">Your wishlist is empty</h2>
            <p class="text-gray-500 text-sm mb-5">Save products you love to buy them later.</p>
            <a href="<?= BASE_URL ?>/products.php" class="btn-primary text-white px-8 py-3 rounded-xl font-bold text-sm inline-block">Browse Products</a>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            <?php while($p = $items->fetch_assoc()): ?>
            <div class="bg-gray-900 border border-white/5 rounded-2xl overflow-hidden hover:border-pink-500/30 transition-all group">
                <div class="relative bg-gradient-to-br from-gray-800 to-gray-900 aspect-square flex items-center justify-center overflow-hidden">
                    <?php if ($p['image'] && file_exists(__DIR__.'/../uploads/products/'.$p['image'])): ?>
                    <img src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($p['image']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                    <?php else: ?><i class="fas fa-glasses text-4xl text-gray-600"></i><?php endif; ?>
                    <a href="?remove=<?= $p['id'] ?>" class="absolute top-2 right-2 w-8 h-8 bg-red-500/80 rounded-lg flex items-center justify-center text-white opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-500">
                        <i class="fas fa-times text-xs"></i>
                    </a>
                </div>
                <div class="p-3">
                    <p class="text-orange-400 text-xs mb-0.5"><?= htmlspecialchars($p['cat_name']??'') ?></p>
                    <h3 class="text-white text-xs font-semibold mb-1 line-clamp-2">
                        <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($p['slug']) ?>" class="hover:text-orange-300"><?= htmlspecialchars($p['name']) ?></a>
                    </h3>
                    <div class="flex items-center gap-1 mb-2">
                        <?php if ($p['sale_price']): ?><span class="text-white font-bold text-sm"><?= formatPrice($p['sale_price']) ?></span><span class="text-gray-600 line-through text-xs"><?= formatPrice($p['price']) ?></span>
                        <?php else: ?><span class="text-white font-bold text-sm"><?= formatPrice($p['price']) ?></span><?php endif; ?>
                    </div>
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
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
