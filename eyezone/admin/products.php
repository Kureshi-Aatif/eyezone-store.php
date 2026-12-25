<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'Products – Admin';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("UPDATE products SET is_active=0 WHERE id=$id");
    setFlash('success','Product deactivated.');
    redirect(BASE_URL . '/admin/products.php');
}

// Handle toggle featured
if (isset($_GET['toggle_featured'])) {
    $id = intval($_GET['toggle_featured']);
    $conn->query("UPDATE products SET is_featured = 1 - is_featured WHERE id=$id");
    redirect(BASE_URL . '/admin/products.php');
}

// Filter
$search = sanitize($_GET['search'] ?? '');
$filter = sanitize($_GET['filter'] ?? '');
$catFilter = sanitize($_GET['category'] ?? '');
$page   = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page-1)*$perPage;

$where = "p.is_active=1";
if ($search)    $where .= " AND (p.name LIKE '%$search%' OR p.brand LIKE '%$search%' OR p.sku LIKE '%$search%')";
if ($filter === 'low_stock') $where .= " AND p.stock<=5";
if ($catFilter) $where .= " AND c.slug='$catFilter'";

$total = $conn->query("SELECT COUNT(*) as c FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE $where")->fetch_assoc()['c'];
$pages = ceil($total/$perPage);
$products = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE $where ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
$cats = $conn->query("SELECT * FROM categories WHERE is_active=1");

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-gray-500 text-sm"><?= number_format($total) ?> products found</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/product_form.php" class="btn-primary text-white font-bold px-5 py-2.5 rounded-xl text-sm hover:opacity-90 transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> Add Product
    </a>
</div>

<!-- Filters -->
<div class="card p-4 mb-5 flex flex-wrap gap-3 items-center">
    <form method="GET" class="flex gap-2 flex-1 min-w-[200px]">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search products..."
                class="w-full pl-9 pr-4 py-2 text-sm rounded-xl !bg-white/5">
        </div>
        <select name="category" class="px-3 py-2 text-sm rounded-xl !bg-white/5 !border-white/10 text-gray-300" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php $cats->data_seek(0); while($c=$cats->fetch_assoc()): ?>
            <option value="<?= $c['slug'] ?>" <?= $catFilter===$c['slug']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn-primary text-white px-4 py-2 rounded-xl text-sm font-semibold">Filter</button>
    </form>
    <div class="flex gap-2 flex-wrap">
        <a href="?filter=low_stock" class="px-3 py-2 text-xs rounded-xl font-semibold transition-all <?= $filter==='low_stock'?'bg-red-500 text-white':'badge-red' ?>">
            <i class="fas fa-exclamation-triangle mr-1"></i> Low Stock
        </a>
        <a href="?" class="px-3 py-2 text-xs rounded-xl font-semibold bg-white/5 text-gray-400 hover:text-white transition-all">Clear</a>
    </div>
</div>

<!-- Products Table -->
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/5">
                    <th class="text-left text-gray-500 text-xs font-semibold px-5 py-3 uppercase">Product</th>
                    <th class="text-left text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Category</th>
                    <th class="text-right text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Price</th>
                    <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Stock</th>
                    <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Featured</th>
                    <th class="text-right text-gray-500 text-xs font-semibold px-5 py-3 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                <?php if ($products->num_rows===0): ?>
                <tr><td colspan="6" class="text-center py-10 text-gray-500">No products found.</td></tr>
                <?php endif; ?>
                <?php while($p=$products->fetch_assoc()): ?>
                <tr class="table-row">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-gray-800 rounded-lg overflow-hidden flex items-center justify-center shrink-0">
                                <?php if ($p['image'] && file_exists(__DIR__.'/../uploads/products/'.$p['image'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/products/<?= $p['image'] ?>" class="w-full h-full object-cover">
                                <?php else: ?><i class="fas fa-glasses text-gray-600 text-sm"></i><?php endif; ?>
                            </div>
                            <div>
                                <p class="text-white font-semibold text-xs"><?= htmlspecialchars($p['name']) ?></p>
                                <p class="text-gray-500 text-xs"><?= htmlspecialchars($p['brand']??'') ?><?= $p['sku']?' · SKU: '.$p['sku']:'' ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-3 py-3"><span class="badge-orange px-2 py-0.5 rounded-lg text-xs"><?= htmlspecialchars($p['cat_name']??'–') ?></span></td>
                    <td class="px-3 py-3 text-right">
                        <?php if ($p['sale_price']): ?>
                        <p class="text-white font-bold text-xs"><?= formatPrice($p['sale_price']) ?></p>
                        <p class="text-gray-600 line-through text-xs"><?= formatPrice($p['price']) ?></p>
                        <?php else: ?>
                        <p class="text-white font-bold text-xs"><?= formatPrice($p['price']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <span class="text-xs font-bold px-2 py-0.5 rounded-lg <?= $p['stock']<=0?'badge-red':($p['stock']<=5?'badge-yellow':'badge-green') ?>">
                            <?= $p['stock'] ?>
                        </span>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <a href="?toggle_featured=<?= $p['id'] ?>" title="Toggle featured" class="<?= $p['is_featured']?'text-yellow-400 hover:text-yellow-300':'text-gray-600 hover:text-yellow-400' ?> transition-colors">
                            <i class="fas fa-star"></i>
                        </a>
                    </td>
                    <td class="px-5 py-3">
                        <div class="flex items-center justify-end gap-2">
                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($p['slug']) ?>" target="_blank" class="text-gray-500 hover:text-blue-400 transition-colors p-1.5 hover:bg-blue-500/10 rounded-lg" title="View"><i class="fas fa-eye text-xs"></i></a>
                            <a href="<?= BASE_URL ?>/admin/product_form.php?id=<?= $p['id'] ?>" class="text-gray-500 hover:text-orange-400 transition-colors p-1.5 hover:bg-orange-500/10 rounded-lg" title="Edit"><i class="fas fa-edit text-xs"></i></a>
                            <a href="?delete=<?= $p['id'] ?>" class="btn-delete text-gray-500 hover:text-red-400 transition-colors p-1.5 hover:bg-red-500/10 rounded-lg" title="Delete"><i class="fas fa-trash text-xs"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div class="flex justify-center gap-2 mt-5">
    <?php for($i=1;$i<=$pages;$i++): ?>
    <?php $pParams = array_merge($_GET, ['page'=>$i]); ?>
    <a href="?<?= http_build_query($pParams) ?>" class="w-9 h-9 flex items-center justify-center rounded-xl text-xs font-semibold transition-all <?= $i===$page?'btn-primary text-white':'bg-white/5 text-gray-400 hover:text-white' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
