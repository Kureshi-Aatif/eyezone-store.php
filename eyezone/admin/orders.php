<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'Orders – Admin';

$status  = sanitize($_GET['status'] ?? '');
$search  = sanitize($_GET['search'] ?? '');
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page-1)*$perPage;

$where = "1=1";
if ($status) $where .= " AND o.status='$status'";
if ($search) $where .= " AND (o.order_number LIKE '%$search%' OR u.name LIKE '%$search%' OR u.email LIKE '%$search%')";

$total  = $conn->query("SELECT COUNT(*) as c FROM orders o JOIN users u ON o.user_id=u.id WHERE $where")->fetch_assoc()['c'];
$pages  = ceil($total/$perPage);
$orders = $conn->query("SELECT o.*, u.name as user_name, u.email as user_email FROM orders o JOIN users u ON o.user_id=u.id WHERE $where ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex items-center justify-between mb-5">
    <p class="text-gray-500 text-sm"><?= number_format($total) ?> orders</p>
</div>

<!-- Status Tabs -->
<div class="flex flex-wrap gap-2 mb-5">
    <?php
    $tabs=[''=>'All','pending'=>'Pending','confirmed'=>'Confirmed','processing'=>'Processing','shipped'=>'Shipped','out_for_delivery'=>'Out for Delivery','delivered'=>'Delivered','cancelled'=>'Cancelled'];
    foreach($tabs as $val=>$lbl):
        $cnt=$conn->query("SELECT COUNT(*) as c FROM orders WHERE 1=1".($val?" AND status='$val'":""))->fetch_assoc()['c'];
    ?>
    <a href="?status=<?= $val ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-all <?= $status===$val?'btn-primary text-white':'bg-white/5 border border-white/5 text-gray-400 hover:text-white' ?>">
        <?= $lbl ?> (<?= $cnt ?>)
    </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<div class="card p-3 mb-5">
    <form method="GET" class="flex gap-2">
        <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by order number, customer name..."
                class="w-full pl-9 pr-4 py-2 text-sm rounded-xl !bg-white/5">
        </div>
        <button type="submit" class="btn-primary text-white px-4 py-2 rounded-xl text-sm font-semibold">Search</button>
        <?php if ($search): ?><a href="?status=<?= $status ?>" class="px-4 py-2 text-xs bg-white/5 text-gray-400 rounded-xl hover:text-white">Clear</a><?php endif; ?>
    </form>
</div>

<!-- Orders Table -->
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/5">
                    <th class="text-left text-gray-500 text-xs font-semibold px-5 py-3 uppercase">Order</th>
                    <th class="text-left text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Customer</th>
                    <th class="text-left text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Date</th>
                    <th class="text-right text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Amount</th>
                    <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Payment</th>
                    <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Status</th>
                    <th class="text-right text-gray-500 text-xs font-semibold px-5 py-3 uppercase">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                <?php if ($orders->num_rows===0): ?>
                <tr><td colspan="7" class="text-center py-10 text-gray-500 text-sm">No orders found.</td></tr>
                <?php endif; ?>
                <?php while($o=$orders->fetch_assoc()):
                    $sc=['pending'=>'badge-yellow','confirmed'=>'badge-blue','processing'=>'badge-blue','shipped'=>'badge-orange','out_for_delivery'=>'badge-orange','delivered'=>'badge-green','cancelled'=>'badge-red','refunded'=>'badge-gray'];
                    $s=$sc[$o['status']]??'badge-gray';
                    $pc=$o['payment_status']==='paid'?'badge-green':($o['payment_status']==='failed'?'badge-red':'badge-yellow');
                ?>
                <tr class="table-row">
                    <td class="px-5 py-3">
                        <p class="text-white font-mono text-xs font-bold"><?= $o['order_number'] ?></p>
                        <p class="text-gray-600 text-xs"><?= $o['shipping_city']?htmlspecialchars($o['shipping_city']):'' ?></p>
                    </td>
                    <td class="px-3 py-3">
                        <p class="text-white text-xs font-medium"><?= htmlspecialchars($o['user_name']) ?></p>
                        <p class="text-gray-600 text-xs truncate max-w-[140px]"><?= htmlspecialchars($o['user_email']) ?></p>
                    </td>
                    <td class="px-3 py-3 text-gray-400 text-xs"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                    <td class="px-3 py-3 text-right text-white font-bold text-sm"><?= formatPrice($o['final_amount']) ?></td>
                    <td class="px-3 py-3 text-center">
                        <span class="text-xs px-2 py-0.5 rounded-lg font-medium <?= $pc ?>"><?= ucfirst($o['payment_method']) ?><br><?= ucfirst($o['payment_status']) ?></span>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <span class="text-xs px-2 py-0.5 rounded-lg font-semibold <?= $s ?>"><?= ucfirst(str_replace('_',' ',$o['status'])) ?></span>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <a href="<?= BASE_URL ?>/admin/order_detail.php?id=<?= $o['id'] ?>" class="btn-primary text-white text-xs font-bold px-3 py-1.5 rounded-lg hover:opacity-90 transition-all">
                            Manage
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($pages > 1): ?>
<div class="flex justify-center gap-2 mt-5">
    <?php for($i=1;$i<=$pages;$i++): ?>
    <?php $pParams = array_merge($_GET, ['page'=>$i]); ?>
    <a href="?<?= http_build_query($pParams) ?>" class="w-9 h-9 flex items-center justify-center rounded-xl text-xs font-semibold transition-all <?= $i===$page?'btn-primary text-white':'bg-white/5 text-gray-400 hover:text-white' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
