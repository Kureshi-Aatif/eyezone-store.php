<?php
require_once 'config/db.php';
$pageTitle = 'Shop Eyewear – EyeZone';

// Filters
$search   = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$gender   = sanitize($_GET['gender'] ?? '');
$minPrice = floatval($_GET['min_price'] ?? 0);
$maxPrice = floatval($_GET['max_price'] ?? 99999);
$sortBy   = sanitize($_GET['sort'] ?? 'newest');
$featured = isset($_GET['featured']) ? 1 : 0;
$page     = max(1, intval($_GET['page'] ?? 1));
$perPage  = 12;
$offset   = ($page - 1) * $perPage;

// Build WHERE
$where = "p.is_active = 1";
if ($search)   $where .= " AND (p.name LIKE '%$search%' OR p.brand LIKE '%$search%' OR p.description LIKE '%$search%')";
if ($category) $where .= " AND c.slug = '$category'";
if ($gender)   $where .= " AND p.gender IN ('$gender','unisex')";
if ($featured) $where .= " AND p.is_featured = 1";
if ($minPrice) $where .= " AND COALESCE(p.sale_price, p.price) >= $minPrice";
if ($maxPrice < 99999) $where .= " AND COALESCE(p.sale_price, p.price) <= $maxPrice";

$orderSQL = match($sortBy) {
    'price_asc'  => 'COALESCE(p.sale_price,p.price) ASC',
    'price_desc' => 'COALESCE(p.sale_price,p.price) DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.created_at DESC'
};

$baseSQL = "FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $where";
$countRes = $conn->query("SELECT COUNT(*) as total $baseSQL");
$total    = $countRes->fetch_assoc()['total'];
$pages    = ceil($total / $perPage);

$products = $conn->query("SELECT p.*, c.name as cat_name, c.slug as cat_slug $baseSQL ORDER BY $orderSQL LIMIT $perPage OFFSET $offset");
$cats     = $conn->query("SELECT * FROM categories WHERE is_active = 1");

include 'includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-black text-white mb-1">
                <?= $search ? "Search: \"$search\"" : ($category ? ucwords(str_replace('-',' ',$category)) : ($featured ? '🔥 Featured & Offers' : 'All Eyewear')) ?>
            </h1>
            <p class="text-gray-500 text-sm"><?= number_format($total) ?> products found</p>
        </div>

        <div class="flex gap-6">
            <!-- SIDEBAR FILTERS -->
            <aside class="hidden lg:block w-60 shrink-0">
                <form method="GET" id="filterForm">
                    <?php if ($search): ?><input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>"><?php endif; ?>

                    <div class="bg-gray-900 border border-white/5 rounded-2xl p-5 sticky top-20 space-y-6">
                        <h3 class="text-white font-bold text-sm uppercase tracking-wider">Filters</h3>

                        <!-- Category -->
                        <div>
                            <h4 class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-3">Category</h4>
                            <div class="space-y-2">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="category" value="" <?= !$category ? 'checked' : '' ?> class="accent-orange-500" onchange="this.form.submit()">
                                    <span class="text-gray-300 text-sm">All</span>
                                </label>
                                <?php $cats->data_seek(0); while($c=$cats->fetch_assoc()): ?>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="category" value="<?= $c['slug'] ?>" <?= $category===$c['slug'] ? 'checked' : '' ?> class="accent-orange-500" onchange="this.form.submit()">
                                    <span class="text-gray-300 text-sm"><?= htmlspecialchars($c['name']) ?></span>
                                </label>
                                <?php endwhile; ?>
                            </div>
                        </div>

                        <!-- Gender -->
                        <div>
                            <h4 class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-3">Gender</h4>
                            <div class="space-y-2">
                                <?php foreach([''=>'All','men'=>'Men','women'=>'Women'] as $g=>$gl): ?>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="gender" value="<?= $g ?>" <?= $gender===$g ? 'checked' : '' ?> class="accent-orange-500" onchange="this.form.submit()">
                                    <span class="text-gray-300 text-sm"><?= $gl ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Price Range -->
                        <div>
                            <h4 class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-3">Price Range</h4>
                            <div class="space-y-2">
                                <div class="flex gap-2">
                                    <input type="number" name="min_price" placeholder="Min" value="<?= $minPrice ?: '' ?>"
                                        class="w-full bg-white/5 border border-white/10 text-white text-xs rounded-lg px-2 py-2">
                                    <input type="number" name="max_price" placeholder="Max" value="<?= $maxPrice < 99999 ? $maxPrice : '' ?>"
                                        class="w-full bg-white/5 border border-white/10 text-white text-xs rounded-lg px-2 py-2">
                                </div>
                                <button type="submit" class="w-full btn-primary text-white text-xs font-bold py-2 rounded-lg">Apply</button>
                            </div>
                        </div>

                        <!-- Clear -->
                        <a href="<?= BASE_URL ?>/products.php" class="block text-center text-red-400 text-xs hover:text-red-300 transition-colors">
                            <i class="fas fa-times mr-1"></i>Clear All Filters
                        </a>
                    </div>
                </form>
            </aside>

            <!-- MAIN CONTENT -->
            <div class="flex-1 min-w-0">
                <!-- Sort & Search Bar -->
                <div class="flex flex-col sm:flex-row gap-3 mb-6">
                    <form method="GET" class="flex-1 flex gap-2">
                        <div class="relative flex-1">
                            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm"></i>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                placeholder="Search frames, brands..."
                                class="w-full bg-gray-900 border border-white/10 text-white rounded-xl pl-10 pr-4 py-2.5 text-sm focus:outline-none focus:border-orange-500 transition-colors">
                        </div>
                        <button type="submit" class="btn-primary text-white px-4 py-2.5 rounded-xl text-sm font-semibold">Search</button>
                    </form>
                    <select onchange="location.href=this.value" class="bg-gray-900 border border-white/10 text-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-orange-500 shrink-0">
                        <?php
                        $sortOpts=['newest'=>'Newest First','price_asc'=>'Price: Low to High','price_desc'=>'Price: High to Low','name_asc'=>'Name A–Z'];
                        foreach($sortOpts as $val=>$lbl):
                            $params = array_merge($_GET, ['sort'=>$val, 'page'=>1]);
                            $url = BASE_URL.'/products.php?'.http_build_query($params);
                        ?>
                        <option value="<?= $url ?>" <?= $sortBy===$val ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($products->num_rows === 0): ?>
                <div class="text-center py-20">
                    <i class="fas fa-search text-5xl text-gray-700 mb-4"></i>
                    <h3 class="text-white font-bold text-lg mb-2">No products found</h3>
                    <p class="text-gray-500 text-sm mb-6">Try adjusting your filters or search terms.</p>
                    <a href="<?= BASE_URL ?>/products.php" class="btn-primary text-white px-6 py-2.5 rounded-xl text-sm font-semibold inline-block">View All Products</a>
                </div>
                <?php else: ?>

                <!-- Product Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                    <?php while($p = $products->fetch_assoc()): ?>
                    <div class="product-card rounded-2xl overflow-hidden group flex flex-col justify-between">
                        <div>
                            <div class="relative bg-gradient-to-br from-gray-800 to-gray-900 aspect-square flex items-center justify-center overflow-hidden">
                                <?php if ($p['image'] && file_exists(__DIR__.'/uploads/products/'.$p['image'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="w-full h-full object-cover img-zoom">
                                <?php else: ?>
                                <div class="text-center"><i class="fas fa-glasses text-4xl text-gray-600 mb-2"></i><p class="text-gray-600 text-xs"><?= htmlspecialchars($p['brand']??'') ?></p></div>
                                <?php endif; ?>
                                
                                <div class="absolute top-2 left-2 flex flex-col gap-1">
                                    <?php if ($p['sale_price']): ?>
                                    <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-lg shadow"><?= round((($p['price']-$p['sale_price'])/$p['price'])*100) ?>% OFF</span>
                                    <?php endif; ?>
                                </div>

                                <div class="absolute top-2 right-2 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <?php if (isUserLoggedIn()): ?>
                                    <a href="<?= BASE_URL ?>/user/wishlist.php?add=<?= $p['id'] ?>" class="w-8 h-8 bg-gray-900/80 backdrop-blur-sm rounded-lg flex items-center justify-center text-gray-300 hover:text-pink-400 hover:bg-gray-800 transition-all shadow">
                                        <i class="fas fa-heart text-xs"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="p-3">
                                <p class="text-orange-400 text-xs mb-0.5 font-medium"><?= htmlspecialchars($p['cat_name']??'') ?></p>
                                <h3 class="text-white text-xs font-semibold mb-1 line-clamp-2">
                                    <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($p['slug']) ?>" class="hover:text-orange-300 transition-colors"><?= htmlspecialchars($p['name']) ?></a>
                                </h3>
                                <div class="flex items-center gap-2 mb-3">
                                    <?php if ($p['sale_price']): ?>
                                    <span class="text-white font-black text-sm"><?= formatPrice($p['sale_price']) ?></span>
                                    <span class="text-gray-600 line-through text-xs"><?= formatPrice($p['price']) ?></span>
                                    <?php else: ?>
                                    <span class="text-white font-black text-sm"><?= formatPrice($p['price']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="p-3 pt-0">
                            <?php if (isUserLoggedIn()): ?>
                            <form method="POST" action="<?= BASE_URL ?>/user/cart.php">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="w-full btn-primary text-white text-xs font-bold py-2 rounded-xl hover:opacity-90 transition-all">
                                    <i class="fas fa-cart-plus mr-1"></i> Add to Cart
                                </button>
                            </form>
                            <?php else: ?>
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($p['slug']) ?>" class="block w-full text-center btn-primary text-white text-xs font-bold py-2 rounded-xl hover:opacity-90 transition-all">View Details</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($pages > 1): ?>
                <div class="flex justify-center gap-2 mt-8">
                    <?php for($i=1;$i<=$pages;$i++): ?>
                    <?php $pParams = array_merge($_GET, ['page'=>$i]); ?>
                    <a href="<?= BASE_URL ?>/products.php?<?= http_build_query($pParams) ?>"
                        class="w-9 h-9 flex items-center justify-center rounded-xl text-sm font-semibold transition-all
                        <?= $i===$page ? 'btn-primary text-white' : 'bg-gray-900 border border-white/10 text-gray-400 hover:text-white hover:border-white/30' ?>">
                        <?= $i ?>
                    </a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
