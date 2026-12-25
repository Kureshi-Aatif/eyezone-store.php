<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'Categories – Admin';

// Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("UPDATE categories SET is_active=0 WHERE id=$id");
    setFlash('success','Category deactivated.');
    redirect(BASE_URL.'/admin/categories.php');
}

// Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catId = intval($_POST['cat_id'] ?? 0);
    $name  = sanitize($_POST['name'] ?? '');
    $desc  = sanitize($_POST['description'] ?? '');
    $slug  = strtolower(preg_replace('/[^a-z0-9]+/','-',trim($name)));

    if ($name) {
        if ($catId) {
            $conn->query("UPDATE categories SET name='$name', description='$desc' WHERE id=$catId");
            setFlash('success','Category updated.');
        } else {
            $slugCheck = $conn->query("SELECT id FROM categories WHERE slug='$slug'");
            if ($slugCheck->num_rows) $slug .= '-'.time();
            $conn->query("INSERT INTO categories (name, slug, description) VALUES ('$name','$slug','$desc')");
            setFlash('success','Category added.');
        }
    }
    redirect(BASE_URL.'/admin/categories.php');
}

$cats = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.is_active=1) as product_count FROM categories c WHERE c.is_active=1 ORDER BY c.created_at DESC");
$editCat = null;
if (isset($_GET['edit'])) {
    $editCat = $conn->query("SELECT * FROM categories WHERE id=".intval($_GET['edit'])." LIMIT 1")->fetch_assoc();
}

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Form -->
    <div class="card p-5">
        <h3 class="text-white font-bold text-sm mb-4"><?= $editCat ? 'Edit Category' : 'Add Category' ?></h3>
        <form method="POST">
            <input type="hidden" name="cat_id" value="<?= $editCat['id'] ?? 0 ?>">
            <div class="space-y-3">
                <div>
                    <label class="block text-gray-400 text-xs mb-1">Category Name *</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($editCat['name']??'') ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="e.g. Eyeglasses">
                </div>
                <div>
                    <label class="block text-gray-400 text-xs mb-1">Description</label>
                    <textarea name="description" rows="3" class="w-full px-4 py-2.5 text-sm rounded-xl resize-none" placeholder="Short description..."><?= htmlspecialchars($editCat['description']??'') ?></textarea>
                </div>
                <button type="submit" class="w-full btn-primary text-white font-bold py-2.5 rounded-xl text-sm">
                    <i class="fas fa-save mr-2"></i><?= $editCat ? 'Update' : 'Add' ?> Category
                </button>
                <?php if ($editCat): ?>
                <a href="<?= BASE_URL ?>/admin/categories.php" class="block text-center text-gray-500 text-xs hover:text-white transition-colors">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- List -->
    <div class="lg:col-span-2 card overflow-hidden">
        <div class="px-5 py-4 border-b border-white/5">
            <h3 class="text-white font-bold text-sm">All Categories</h3>
        </div>
        <div class="divide-y divide-white/5">
            <?php while($c=$cats->fetch_assoc()): ?>
            <div class="flex items-center justify-between px-5 py-3.5">
                <div>
                    <p class="text-white text-sm font-semibold"><?= htmlspecialchars($c['name']) ?></p>
                    <p class="text-gray-500 text-xs"><?= htmlspecialchars($c['slug']) ?> · <?= $c['product_count'] ?> products</p>
                </div>
                <div class="flex gap-2">
                    <a href="?edit=<?= $c['id'] ?>" class="badge-orange px-3 py-1.5 rounded-lg text-xs font-medium hover:opacity-80 transition-all">Edit</a>
                    <a href="?delete=<?= $c['id'] ?>" class="btn-delete badge-red px-3 py-1.5 rounded-lg text-xs font-medium hover:opacity-80 transition-all">Delete</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
