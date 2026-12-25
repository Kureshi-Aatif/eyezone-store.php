<?php
require_once __DIR__ . '/../config/db.php';
$pageTitle = 'Users – Admin';

// Handle toggle active
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $user = $conn->query("SELECT is_active, role FROM users WHERE id=$id")->fetch_assoc();
    if ($user && $user['role'] !== 'admin') {
        $newState = $user['is_active'] ? 0 : 1;
        $conn->query("UPDATE users SET is_active=$newState WHERE id=$id");
        setFlash('success', 'User status updated.');
    }
    redirect(BASE_URL . '/admin/users.php');
}

$search  = sanitize($_GET['search'] ?? '');
$roleF   = sanitize($_GET['role'] ?? '');
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page-1)*$perPage;

$where = "1=1";
if ($search) $where .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
if ($roleF)  $where .= " AND role='$roleF'";

$total = $conn->query("SELECT COUNT(*) as c FROM users WHERE $where")->fetch_assoc()['c'];
$pages = ceil($total/$perPage);
$users = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count, (SELECT COALESCE(SUM(final_amount),0) FROM orders WHERE user_id=u.id AND status='delivered') as total_spent FROM users u WHERE $where ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset");

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="flex items-center justify-between mb-5">
    <p class="text-gray-500 text-sm"><?= number_format($total) ?> users found</p>
</div>

<!-- Filters -->
<div class="card p-4 mb-5 flex flex-wrap gap-3 items-center">
    <form method="GET" class="flex gap-2 flex-1 min-w-[200px]">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name, email, phone..."
                class="w-full pl-9 pr-4 py-2 text-sm rounded-xl !bg-white/5">
        </div>
        <select name="role" class="px-3 py-2 text-sm rounded-xl !bg-white/5 !border-white/10 text-gray-300" onchange="this.form.submit()">
            <option value="">All Roles</option>
            <option value="user" <?= $roleF==='user'?'selected':'' ?>>Users</option>
            <option value="admin" <?= $roleF==='admin'?'selected':'' ?>>Admins</option>
        </select>
        <button type="submit" class="btn-primary text-white px-4 py-2 rounded-xl text-sm font-semibold">Search</button>
        <?php if ($search||$roleF): ?><a href="?" class="px-3 py-2 text-xs bg-white/5 text-gray-400 rounded-xl hover:text-white">Clear</a><?php endif; ?>
    </form>
</div>

<!-- Users Table -->
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/5">
                    <th class="text-left text-gray-500 text-xs font-semibold px-5 py-3 uppercase">User</th>
                    <th class="text-left text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Contact</th>
                    <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Role</th>
                    <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Orders</th>
                    <th class="text-right text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Spent</th>
                    <th class="text-center text-gray-500 text-xs font-semibold px-3 py-3 uppercase">Status</th>
                    <th class="text-right text-gray-500 text-xs font-semibold px-5 py-3 uppercase">Joined</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                <?php if ($users->num_rows===0): ?>
                <tr><td colspan="8" class="text-center py-10 text-gray-500">No users found.</td></tr>
                <?php endif; ?>
                <?php while($u=$users->fetch_assoc()): ?>
                <tr class="table-row">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full btn-primary flex items-center justify-center text-white text-sm font-bold shrink-0">
                                <?= strtoupper(substr($u['name'],0,1)) ?>
                            </div>
                            <div>
                                <p class="text-white text-sm font-semibold"><?= htmlspecialchars($u['name']) ?></p>
                                <p class="text-gray-500 text-xs">#<?= $u['id'] ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-3 py-3">
                        <p class="text-gray-300 text-xs"><?= htmlspecialchars($u['email']) ?></p>
                        <?php if ($u['phone']): ?><p class="text-gray-500 text-xs"><?= htmlspecialchars($u['phone']) ?></p><?php endif; ?>
                    </td>
                    <td class="px-3 py-3 text-center">
                        <span class="text-xs px-2 py-0.5 rounded-lg font-semibold <?= $u['role']==='admin'?'badge-orange':'badge-blue' ?>">
                            <?= ucfirst($u['role']) ?>
                        </span>
                    </td>
                    <td class="px-3 py-3 text-center text-white font-bold"><?= $u['order_count'] ?></td>
                    <td class="px-3 py-3 text-right text-white font-semibold text-xs"><?= formatPrice($u['total_spent']) ?></td>
                    <td class="px-3 py-3 text-center">
                        <span class="text-xs px-2 py-0.5 rounded-lg font-semibold <?= $u['is_active']?'badge-green':'badge-red' ?>">
                            <?= $u['is_active']?'Active':'Inactive' ?>
                        </span>
                    </td>
                    <td class="px-3 py-3 text-right text-gray-500 text-xs"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td class="px-5 py-3">
                        <?php if ($u['role'] !== 'admin'): ?>
                        <a href="?toggle=<?= $u['id'] ?>&search=<?= urlencode($search) ?>&role=<?= $roleF ?>"
                            class="text-xs px-3 py-1.5 rounded-lg font-medium transition-all <?= $u['is_active']?'badge-red hover:bg-red-500/20':'badge-green hover:bg-green-500/20' ?>">
                            <?= $u['is_active']?'Disable':'Enable' ?>
                        </a>
                        <?php else: ?>
                        <span class="text-gray-600 text-xs">–</span>
                        <?php endif; ?>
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
