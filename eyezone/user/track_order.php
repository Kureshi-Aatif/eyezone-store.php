<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$uid = intval($_SESSION['user_id']);
$oid = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param('ii', $oid, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) { redirect(BASE_URL . '/user/orders.php'); }

$pageTitle = 'Track Order #'.$order['order_number'].' – EyeZone';
$tracking  = $conn->query("SELECT * FROM order_tracking WHERE order_id=$oid ORDER BY created_at ASC");
$rows = [];
while($t = $tracking->fetch_assoc()) $rows[] = $t;

// All possible stages in order
$allStages = [
    'Order Placed'      => ['icon'=>'fa-shopping-cart','color'=>'orange'],
    'Confirmed'         => ['icon'=>'fa-check-circle','color'=>'blue'],
    'Processing'        => ['icon'=>'fa-cog','color'=>'purple'],
    'Shipped'           => ['icon'=>'fa-box','color'=>'orange'],
    'Out for Delivery'  => ['icon'=>'fa-motorcycle','color'=>'yellow'],
    'Delivered'         => ['icon'=>'fa-home','color'=>'green'],
];

// Map order status to stage label
$statusToStage = [
    'pending'          => 'Order Placed',
    'confirmed'        => 'Confirmed',
    'processing'       => 'Processing',
    'shipped'          => 'Shipped',
    'out_for_delivery' => 'Out for Delivery',
    'delivered'        => 'Delivered',
];
$currentStage = $statusToStage[$order['status']] ?? 'Order Placed';
$stageKeys = array_keys($allStages);
$currentIdx = array_search($currentStage, $stageKeys);

include __DIR__ . '/../includes/header.php';
?>

<section class="min-h-screen bg-gray-950 py-8">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="flex items-center gap-3 mb-6">
            <a href="<?= BASE_URL ?>/user/order_detail.php?id=<?= $oid ?>" class="text-gray-500 hover:text-white transition-colors">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-xl font-black text-white">Track Order</h1>
                <p class="text-gray-500 text-xs"><?= $order['order_number'] ?></p>
            </div>
        </div>

        <!-- Status Banner -->
        <?php
        $bannerColors = ['delivered'=>'from-green-600 to-green-700','cancelled'=>'from-red-600 to-red-700','shipped'=>'from-orange-600 to-orange-700','out_for_delivery'=>'from-yellow-600 to-yellow-700'];
        $bannerGrad = $bannerColors[$order['status']] ?? 'from-blue-600 to-purple-700';
        $bannerIcons = ['delivered'=>'fa-check-circle','cancelled'=>'fa-times-circle','shipped'=>'fa-truck','out_for_delivery'=>'fa-motorcycle','pending'=>'fa-clock','confirmed'=>'fa-check','processing'=>'fa-cog'];
        $bIcon = $bannerIcons[$order['status']] ?? 'fa-circle';
        ?>
        <div class="bg-gradient-to-r <?= $bannerGrad ?> rounded-2xl p-6 mb-6 flex items-center justify-between">
            <div>
                <p class="text-white/70 text-xs mb-1">Current Status</p>
                <p class="text-white text-2xl font-black"><?= ucfirst(str_replace('_',' ',$order['status'])) ?></p>
                <?php if ($order['tracking_number']): ?>
                <p class="text-white/70 text-xs mt-1">Tracking #: <span class="font-mono font-bold text-white"><?= $order['tracking_number'] ?></span></p>
                <?php endif; ?>
            </div>
            <div class="w-16 h-16 bg-white/10 rounded-full flex items-center justify-center">
                <i class="fas <?= $bIcon ?> text-white text-2xl"></i>
            </div>
        </div>

        <?php if ($order['status'] !== 'cancelled'): ?>
        <!-- Progress Stepper -->
        <div class="bg-gray-900 border border-white/5 rounded-2xl p-6 mb-6">
            <h3 class="text-white font-bold text-sm mb-6">Delivery Progress</h3>
            <div class="flex items-start justify-between relative">
                <!-- Progress bar -->
                <div class="absolute top-4 left-4 right-4 h-0.5 bg-gray-800 z-0">
                    <div class="h-full btn-primary transition-all duration-500"
                        style="width: <?= $currentIdx === false ? 0 : ($currentIdx / (count($allStages)-1)) * 100 ?>%"></div>
                </div>

                <?php foreach($allStages as $stageLabel => $stageInfo):
                    $idx = array_search($stageLabel, $stageKeys);
                    $isDone = $currentIdx !== false && $idx <= $currentIdx;
                    $isActive = $stageLabel === $currentStage;
                ?>
                <div class="flex flex-col items-center z-10 flex-1">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center mb-2 transition-all
                        <?= $isDone ? 'btn-primary' : 'bg-gray-800 border border-white/10' ?>
                        <?= $isActive ? 'ring-2 ring-orange-400 ring-offset-2 ring-offset-gray-900' : '' ?>">
                        <i class="fas <?= $stageInfo['icon'] ?> text-xs <?= $isDone ? 'text-white' : 'text-gray-600' ?>"></i>
                    </div>
                    <p class="text-center text-xs <?= $isDone ? 'text-white font-semibold' : 'text-gray-600' ?> leading-tight max-w-[60px]">
                        <?= $stageLabel ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Timeline -->
        <div class="bg-gray-900 border border-white/5 rounded-2xl overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-white/5">
                <h3 class="text-white font-bold text-sm"><i class="fas fa-history text-orange-400 mr-2"></i>Tracking History</h3>
            </div>
            <div class="p-5">
                <?php if (empty($rows)): ?>
                <p class="text-gray-500 text-sm text-center py-4">No tracking updates yet. Check back soon!</p>
                <?php else: ?>
                <div class="relative">
                    <div class="absolute left-4 top-2 bottom-2 w-0.5 bg-white/5"></div>
                    <div class="space-y-5">
                        <?php foreach(array_reverse($rows) as $i=>$t): ?>
                        <div class="flex gap-4 relative">
                            <div class="w-8 h-8 rounded-full shrink-0 z-10 flex items-center justify-center <?= $i===0 ? 'btn-primary' : 'bg-gray-800 border border-white/10' ?>">
                                <?php
                                $stageIconMap=['Order Placed'=>'fa-shopping-cart','Confirmed'=>'fa-check','Processing'=>'fa-cog','Shipped'=>'fa-box','Out for Delivery'=>'fa-motorcycle','Delivered'=>'fa-home'];
                                $tIcon = $stageIconMap[$t['status']] ?? 'fa-circle';
                                ?>
                                <i class="fas <?= $tIcon ?> text-xs <?= $i===0?'text-white':'text-gray-600' ?>"></i>
                            </div>
                            <div class="flex-1 pt-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-white text-sm font-semibold"><?= htmlspecialchars($t['status']) ?></p>
                                        <?php if ($t['message']): ?>
                                        <p class="text-gray-400 text-xs mt-0.5"><?= htmlspecialchars($t['message']) ?></p>
                                        <?php endif; ?>
                                        <?php if ($t['location']): ?>
                                        <p class="text-gray-600 text-xs mt-0.5"><i class="fas fa-map-pin text-orange-400 mr-1"></i><?= htmlspecialchars($t['location']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-gray-600 text-xs shrink-0"><?= date('d M Y', strtotime($t['created_at'])) ?><br><?= date('h:i A', strtotime($t['created_at'])) ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="bg-gray-900 border border-white/5 rounded-2xl p-5">
            <h3 class="text-white font-bold text-sm mb-3">Order Summary</h3>
            <div class="flex flex-wrap gap-4 text-xs text-gray-400">
                <div><span class="text-gray-600">Order No.</span><br><span class="text-white font-mono font-semibold"><?= $order['order_number'] ?></span></div>
                <div><span class="text-gray-600">Placed On</span><br><span class="text-white"><?= date('d M Y', strtotime($order['created_at'])) ?></span></div>
                <div><span class="text-gray-600">Amount</span><br><span class="text-white font-bold"><?= formatPrice($order['final_amount']) ?></span></div>
                <div><span class="text-gray-600">Payment</span><br><span class="text-white uppercase"><?= $order['payment_method'] ?></span></div>
                <div><span class="text-gray-600">Deliver To</span><br><span class="text-white"><?= htmlspecialchars($order['shipping_city'].', '.$order['shipping_pincode']) ?></span></div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
