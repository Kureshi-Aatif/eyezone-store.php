<?php
require_once __DIR__ . '/../config/db.php';
$isEdit = isset($_GET['id']);
$pid    = $isEdit ? intval($_GET['id']) : 0;
$product = [];

if ($isEdit) {
    $product = $conn->query("SELECT * FROM products WHERE id=$pid LIMIT 1")->fetch_assoc();
    if (!$product) { setFlash('error','Product not found.'); redirect(BASE_URL.'/admin/products.php'); }
}

$pageTitle = ($isEdit ? 'Edit' : 'Add') . ' Product – Admin';
$cats = $conn->query("SELECT * FROM categories WHERE is_active=1");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $slug     = sanitize(strtolower(preg_replace('/[^a-z0-9]+/','-',trim($_POST['name']??''))));
    $catId    = intval($_POST['category_id'] ?? 0);
    $desc     = sanitize($_POST['description'] ?? '');
    $price    = floatval($_POST['price'] ?? 0);
    $salePrice= $_POST['sale_price'] !== '' ? floatval($_POST['sale_price']) : null;
    $stock    = intval($_POST['stock'] ?? 0);
    $brand    = sanitize($_POST['brand'] ?? '');
    $sku      = sanitize($_POST['sku'] ?? '');
    $fMat     = sanitize($_POST['frame_material'] ?? '');
    $fColor   = sanitize($_POST['frame_color'] ?? '');
    $lensType = sanitize($_POST['lens_type'] ?? '');
    $gender   = sanitize($_POST['gender'] ?? 'unisex');
    $featured = isset($_POST['is_featured']) ? 1 : 0;

    if (empty($name))  $errors[] = 'Product name is required.';
    if ($price <= 0)   $errors[] = 'Price must be greater than 0.';

    // Make slug unique on create or change
    if (empty($errors)) {
        $slugCheck = $conn->query("SELECT id FROM products WHERE slug='$slug'" . ($isEdit?" AND id!=$pid":""));
        if ($slugCheck->num_rows > 0) $slug .= '-'.time();
    }

    // Image upload
    $imageName = $product['image'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext,['jpg','jpeg','png','webp'])) {
            $errors[] = 'Image must be JPG, PNG, or WEBP.';
        } elseif ($_FILES['image']['size'] > 2*1024*1024) {
            $errors[] = 'Image size must be under 2MB.';
        } else {
            $imageName = uniqid().'.'.$ext;
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/../uploads/products/'.$imageName);
        }
    }

    if (empty($errors)) {
        $salePriceSQL = $salePrice !== null ? $salePrice : 'NULL';
        if ($isEdit) {
            $stmt = $conn->prepare("UPDATE products SET name=?,slug=?,category_id=?,description=?,price=?,sale_price=?,stock=?,brand=?,sku=?,frame_material=?,frame_color=?,lens_type=?,gender=?,is_featured=?,image=? WHERE id=?");
            $stmt->bind_param('ssisddissssssisi', $name,$slug,$catId,$desc,$price,$salePrice,$stock,$brand,$sku,$fMat,$fColor,$lensType,$gender,$featured,$imageName,$pid);
        } else {
            $stmt = $conn->prepare("INSERT INTO products (name,slug,category_id,description,price,sale_price,stock,brand,sku,frame_material,frame_color,lens_type,gender,is_featured,image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('ssisddissssssis', $name,$slug,$catId,$desc,$price,$salePrice,$stock,$brand,$sku,$fMat,$fColor,$lensType,$gender,$featured,$imageName);
        }
        $stmt->execute();
        $stmt->close();
        setFlash('success', 'Product '.($isEdit?'updated':'created').' successfully!');
        redirect(BASE_URL.'/admin/products.php');
    }
}

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex items-center gap-3 mb-6">
    <a href="<?= BASE_URL ?>/admin/products.php" class="text-gray-500 hover:text-white transition-colors"><i class="fas fa-arrow-left"></i></a>
    <h2 class="text-white font-bold text-lg"><?= $isEdit ? 'Edit Product' : 'Add New Product' ?></h2>
</div>

<?php if ($errors): ?>
<div class="mb-4 p-4 bg-red-500/10 border border-red-500/20 rounded-xl text-red-300 text-sm">
    <ul class="space-y-1"><?php foreach($errors as $e): ?><li><i class="fas fa-times mr-2"></i><?= $e ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Main Fields -->
        <div class="lg:col-span-2 space-y-4">
            <div class="card p-5">
                <h3 class="text-white font-bold text-sm mb-4">Basic Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-gray-400 text-xs mb-1">Product Name *</label>
                        <input type="text" name="name" required value="<?= htmlspecialchars($product['name']??$_POST['name']??'') ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="e.g. Ray-Ban Aviator Sunglasses">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Brand</label>
                        <input type="text" name="brand" value="<?= htmlspecialchars($product['brand']??$_POST['brand']??'') ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="Ray-Ban, Vincent Chase...">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">SKU</label>
                        <input type="text" name="sku" value="<?= htmlspecialchars($product['sku']??$_POST['sku']??'') ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="RB-3025-001">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-gray-400 text-xs mb-1">Description</label>
                        <textarea name="description" rows="4" class="w-full px-4 py-2.5 text-sm rounded-xl resize-none" placeholder="Describe the product features..."><?= htmlspecialchars($product['description']??$_POST['description']??'') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <h3 class="text-white font-bold text-sm mb-4">Pricing & Stock</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Price (₹) *</label>
                        <input type="number" name="price" step="0.01" min="0" required value="<?= $product['price']??$_POST['price']??'' ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="1299.00">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Sale Price (₹) <span class="text-gray-600">optional</span></label>
                        <input type="number" name="sale_price" step="0.01" min="0" value="<?= $product['sale_price']??$_POST['sale_price']??'' ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="899.00">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Stock Quantity *</label>
                        <input type="number" name="stock" min="0" required value="<?= $product['stock']??$_POST['stock']??'0' ?>" class="w-full px-4 py-2.5 text-sm rounded-xl">
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <h3 class="text-white font-bold text-sm mb-4">Frame & Lens Details</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Frame Material</label>
                        <input type="text" name="frame_material" value="<?= htmlspecialchars($product['frame_material']??'') ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="Metal, TR90, Acetate...">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Frame Color</label>
                        <input type="text" name="frame_color" value="<?= htmlspecialchars($product['frame_color']??'') ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="Black, Gold, Brown...">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Lens Type</label>
                        <input type="text" name="lens_type" value="<?= htmlspecialchars($product['lens_type']??'') ?>" class="w-full px-4 py-2.5 text-sm rounded-xl" placeholder="Anti-Glare, UV400...">
                    </div>
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Gender</label>
                        <select name="gender" class="w-full px-4 py-2.5 text-sm rounded-xl">
                            <?php foreach(['unisex','men','women'] as $g): ?>
                            <option value="<?= $g ?>" <?= ($product['gender']??'unisex')===$g?'selected':'' ?>><?= ucfirst($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Side Panel -->
        <div class="space-y-4">
            <!-- Category + Status -->
            <div class="card p-5">
                <h3 class="text-white font-bold text-sm mb-4">Organisation</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-gray-400 text-xs mb-1">Category</label>
                        <select name="category_id" class="w-full px-4 py-2.5 text-sm rounded-xl">
                            <option value="">Select Category</option>
                            <?php $cats->data_seek(0); while($c=$cats->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>" <?= ($product['category_id']??0)===$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer p-3 bg-white/3 rounded-xl hover:bg-white/5 transition-all">
                        <input type="checkbox" name="is_featured" <?= !empty($product['is_featured'])?'checked':'' ?> class="w-4 h-4 accent-orange-500">
                        <div>
                            <p class="text-white text-sm font-medium">Mark as Featured</p>
                            <p class="text-gray-500 text-xs">Show on homepage</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Image Upload -->
            <div class="card p-5">
                <h3 class="text-white font-bold text-sm mb-4">Product Image</h3>
                <?php if (!empty($product['image']) && file_exists(__DIR__.'/../uploads/products/'.$product['image'])): ?>
                <div class="mb-3">
                    <img src="<?= BASE_URL ?>/uploads/products/<?= $product['image'] ?>" class="w-full aspect-square object-cover rounded-xl">
                </div>
                <?php endif; ?>
                <label class="block">
                    <div class="border-2 border-dashed border-white/10 rounded-xl p-6 text-center cursor-pointer hover:border-orange-500/50 transition-colors" id="dropZone">
                        <i class="fas fa-cloud-upload-alt text-3xl text-gray-600 mb-2"></i>
                        <p class="text-gray-400 text-xs">Click to upload or drag image here</p>
                        <p class="text-gray-600 text-xs mt-1">JPG, PNG, WEBP · Max 2MB</p>
                        <p id="fileName" class="text-orange-400 text-xs mt-2 hidden"></p>
                    </div>
                    <input type="file" name="image" accept="image/*" class="hidden" id="imageInput" onchange="showFileName(this)">
                </label>
            </div>

            <!-- Actions -->
            <div class="flex gap-2">
                <button type="submit" class="flex-1 btn-primary text-white font-bold py-3 rounded-xl text-sm hover:opacity-90 transition-all">
                    <i class="fas fa-save mr-2"></i><?= $isEdit ? 'Update' : 'Create' ?> Product
                </button>
                <a href="<?= BASE_URL ?>/admin/products.php" class="px-4 py-3 bg-white/5 text-gray-400 hover:text-white border border-white/10 rounded-xl text-sm font-semibold transition-all">Cancel</a>
            </div>
        </div>
    </div>
</form>

<script>
document.getElementById('dropZone').addEventListener('click', () => document.getElementById('imageInput').click());
function showFileName(input) {
    const el = document.getElementById('fileName');
    if (input.files.length) { el.textContent = input.files[0].name; el.classList.remove('hidden'); }
    // Preview
    const reader = new FileReader();
    reader.onload = e => {
        const existing = document.querySelector('.card img[class*="aspect-square"]');
        if (existing) existing.src = e.target.result;
    };
    reader.readAsDataURL(input.files[0]);
}
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
