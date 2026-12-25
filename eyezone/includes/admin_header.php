<?php
// includes/admin_header.php
if (!defined('BASE_URL')) require_once __DIR__ . '/../config/db.php';
requireAdmin();
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF']);

// Sidebar stats for badge
$pendingOrders = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='pending'")->fetch_assoc()['c'];
$lowStock      = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock <= 5 AND is_active=1")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin – EyeZone' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .sidebar { width: 260px; min-height: 100vh; background: #0d0d1a; border-right: 1px solid rgba(255,255,255,0.06); }
        .sidebar-link { display:flex; align-items:center; gap:12px; padding:10px 16px; border-radius:12px; transition:all .2s; color:#6b7280; font-size:14px; font-weight:500; }
        .sidebar-link:hover, .sidebar-link.active { background:rgba(249,115,22,0.1); color:#f97316; }
        .sidebar-link.active { border-left:3px solid #f97316; }
        .sidebar-link i { width:18px; text-align:center; }
        .main-content { flex:1; background:#070714; min-height:100vh; }
        .card { background:#0d0d1a; border:1px solid rgba(255,255,255,0.06); border-radius:16px; }
        .btn-primary { background:linear-gradient(90deg,#f97316,#ec4899); color:#fff; }
        .btn-primary:hover { opacity:.9; }
        .badge-orange { background:rgba(249,115,22,.15); color:#f97316; }
        .badge-green  { background:rgba(34,197,94,.15); color:#22c55e; }
        .badge-red    { background:rgba(239,68,68,.15); color:#ef4444; }
        .badge-blue   { background:rgba(59,130,246,.15); color:#3b82f6; }
        .badge-yellow { background:rgba(234,179,8,.15); color:#eab308; }
        .badge-gray   { background:rgba(107,114,128,.15); color:#9ca3af; }
        .stat-card { background:linear-gradient(135deg,rgba(255,255,255,.04),rgba(255,255,255,.02)); border:1px solid rgba(255,255,255,0.06); border-radius:16px; }
        input, select, textarea { background:#111827 !important; border:1px solid rgba(255,255,255,0.1) !important; color:#fff !important; border-radius:10px; }
        input:focus, select:focus, textarea:focus { border-color:#f97316 !important; outline:none !important; box-shadow:0 0 0 2px rgba(249,115,22,0.2) !important; }
        .table-row:hover { background:rgba(255,255,255,0.02); }
        ::-webkit-scrollbar { width:4px; }
        ::-webkit-scrollbar-thumb { background:#f97316; border-radius:2px; }
        .flash-anim { animation:slideDown .4s ease; }
        @keyframes slideDown { from{transform:translateY(-20px);opacity:0} to{transform:translateY(0);opacity:1} }
    </style>
</head>
<body class="flex bg-gray-950 text-white">

<!-- SIDEBAR -->
<aside class="sidebar fixed top-0 left-0 z-40 flex flex-col overflow-y-auto hidden lg:flex" id="sidebar">
    <!-- Logo -->
    <div class="p-5 border-b border-white/5">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl btn-primary flex items-center justify-center">
                <i class="fas fa-glasses text-white text-sm"></i>
            </div>
            <div>
                <p class="text-white font-black text-base leading-none">EyeZone</p>
                <p class="text-gray-500 text-xs">Admin Panel</p>
            </div>
        </div>
    </div>

    <!-- Admin Info -->
    <div class="px-4 py-4 border-b border-white/5">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full btn-primary flex items-center justify-center text-sm font-bold text-white">
                <?= strtoupper(substr($_SESSION['user_name'],0,1)) ?>
            </div>
            <div class="min-w-0">
                <p class="text-white text-sm font-semibold truncate"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                <p class="text-gray-500 text-xs">Administrator</p>
            </div>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 py-4 space-y-1">
        <p class="text-gray-600 text-xs uppercase tracking-widest px-2 mb-2">Main</p>
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="sidebar-link <?= $currentPage==='dashboard.php'?'active':'' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>

        <p class="text-gray-600 text-xs uppercase tracking-widest px-2 mt-4 mb-2">Catalog</p>
        <a href="<?= BASE_URL ?>/admin/products.php" class="sidebar-link <?= in_array($currentPage,['products.php','product_add.php','product_edit.php'])?'active':'' ?>">
            <i class="fas fa-glasses"></i> Products
            <?php if($lowStock): ?><span class="ml-auto text-xs badge-red px-2 py-0.5 rounded-full"><?= $lowStock ?> low</span><?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>/admin/categories.php" class="sidebar-link <?= $currentPage==='categories.php'?'active':'' ?>">
            <i class="fas fa-tags"></i> Categories
        </a>

        <p class="text-gray-600 text-xs uppercase tracking-widest px-2 mt-4 mb-2">Sales</p>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="sidebar-link <?= $currentPage==='orders.php'?'active':'' ?>">
            <i class="fas fa-shopping-bag"></i> Orders
            <?php if($pendingOrders): ?><span class="ml-auto text-xs badge-orange px-2 py-0.5 rounded-full"><?= $pendingOrders ?> new</span><?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>/admin/orders.php?status=pending" class="sidebar-link">
            <i class="fas fa-clock"></i> Pending Orders
        </a>

        <p class="text-gray-600 text-xs uppercase tracking-widest px-2 mt-4 mb-2">Users</p>
        <a href="<?= BASE_URL ?>/admin/users.php" class="sidebar-link <?= $currentPage==='users.php'?'active':'' ?>">
            <i class="fas fa-users"></i> All Users
        </a>

        <p class="text-gray-600 text-xs uppercase tracking-widest px-2 mt-4 mb-2">System</p>
        <a href="<?= BASE_URL ?>" target="_blank" class="sidebar-link">
            <i class="fas fa-external-link-alt"></i> View Store
        </a>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="sidebar-link text-red-400 hover:text-red-300" onclick="return confirm('Logout?')">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</aside>

<!-- MAIN WRAPPER -->
<div class="flex-1 lg:ml-[260px] flex flex-col min-h-screen">

    <!-- Top Bar -->
    <header class="sticky top-0 z-30 bg-gray-950/90 backdrop-blur border-b border-white/5 px-6 py-3 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white">
                <i class="fas fa-bars text-lg"></i>
            </button>
            <h1 class="text-white font-bold text-base"><?= $pageTitle ?? 'Dashboard' ?></h1>
        </div>
        <div class="flex items-center gap-3">
            <?php if($pendingOrders): ?>
            <a href="<?= BASE_URL ?>/admin/orders.php?status=pending" class="relative p-2 text-gray-400 hover:text-white">
                <i class="fas fa-bell"></i>
                <span class="absolute -top-1 -right-1 w-4 h-4 bg-orange-500 rounded-full text-white text-xs flex items-center justify-center"><?= min($pendingOrders,9) ?></span>
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="text-xs text-gray-500 hover:text-red-400 transition-colors flex items-center gap-1" onclick="return confirm('Logout?')">
                <i class="fas fa-sign-out-alt"></i><span class="hidden sm:inline">Logout</span>
            </a>
        </div>
    </header>

    <!-- Flash -->
    <?php if($flash): ?>
    <div class="flash-anim fixed top-16 right-4 z-50 max-w-sm px-5 py-3 rounded-2xl shadow-2xl text-sm font-medium flex items-center gap-3
        <?= $flash['type']==='success' ? 'bg-green-500/90 text-white' : 'bg-red-500/90 text-white' ?>" id="flashMsg">
        <i class="fas fa-<?= $flash['type']==='success'?'check-circle':'times-circle' ?>"></i>
        <span><?= htmlspecialchars($flash['message']) ?></span>
        <button onclick="this.parentElement.remove()" class="ml-auto opacity-70 hover:opacity-100"><i class="fas fa-times text-xs"></i></button>
    </div>
    <script>setTimeout(()=>{ const f=document.getElementById('flashMsg'); if(f){f.style.opacity='0';setTimeout(()=>f.remove(),400);} },4000);</script>
    <?php endif; ?>

    <!-- Page Content -->
    <main class="flex-1 p-6">
