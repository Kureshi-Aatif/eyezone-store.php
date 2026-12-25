<?php
// includes/header.php - Shared public/user navbar
if (!defined('BASE_URL')) require_once __DIR__ . '/../config/db.php';
$cartCount = (isUserLoggedIn()) ? getCartCount($_SESSION['user_id']) : 0;
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'EyeZone – See the World Clearly' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        :root {
            --primary: #f97316;
            --primary-dark: #ea580c;
            --secondary: #ec4899;
            --dark: #0f0c29;
        }
        .gradient-text { background: linear-gradient(90deg,#f97316,#ec4899); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        .btn-primary { background: linear-gradient(90deg,#f97316,#ec4899); }
        .btn-primary:hover { opacity:.9; }
        .nav-glass { background: rgba(15,12,41,0.92); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(255,255,255,0.08); }
        .dropdown { display:none; }
        .dropdown-parent:hover .dropdown { display:block; }
        .flash-anim { animation: slideDown .4s ease; }
        @keyframes slideDown { from{transform:translateY(-20px);opacity:0} to{transform:translateY(0);opacity:1} }
        .cart-badge { background: linear-gradient(135deg,#f97316,#ec4899); }
        /* Custom scrollbar */
        ::-webkit-scrollbar { width:6px; }
        ::-webkit-scrollbar-track { background:#1e1b4b; }
        ::-webkit-scrollbar-thumb { background:#f97316; border-radius:3px; }
    </style>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body class="bg-gray-950 text-white">

<!-- Flash Message -->
<?php if ($flash): ?>
<div id="flashMsg" class="flash-anim fixed top-4 right-4 z-[9999] max-w-sm px-5 py-3 rounded-2xl shadow-2xl text-sm font-medium flex items-center gap-3
    <?= $flash['type'] === 'success' ? 'bg-green-500/90 text-white' : ($flash['type'] === 'error' ? 'bg-red-500/90 text-white' : 'bg-blue-500/90 text-white') ?>">
    <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'times-circle' : 'info-circle') ?>"></i>
    <span><?= htmlspecialchars($flash['message']) ?></span>
    <button onclick="this.parentElement.remove()" class="ml-auto opacity-70 hover:opacity-100"><i class="fas fa-times text-xs"></i></button>
</div>
<script>setTimeout(()=>{ const f=document.getElementById('flashMsg'); if(f) f.style.opacity='0'; setTimeout(()=>f&&f.remove(),400); }, 4000);</script>
<?php endif; ?>

<!-- Navigation -->
<nav class="nav-glass sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            <!-- Logo -->
            <a href="<?= BASE_URL ?>" class="flex items-center gap-2 shrink-0">
                <div class="w-9 h-9 rounded-lg btn-primary flex items-center justify-center">
                    <i class="fas fa-glasses text-white text-base"></i>
                </div>
                <span class="text-xl font-black text-white">Eye<span class="text-orange-400">Zone</span></span>
            </a>

            <!-- Desktop Nav Links -->
            <div class="hidden md:flex items-center gap-1">
                <a href="<?= BASE_URL ?>" class="px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg transition-all">Home</a>
                <div class="relative dropdown-parent">
                    <button class="px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg transition-all flex items-center gap-1">
                        Shop <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                    <div class="dropdown absolute top-full left-0 mt-2 w-52 bg-gray-900 border border-white/10 rounded-2xl shadow-2xl py-2 z-50">
                        <a href="<?= BASE_URL ?>/products.php?category=eyeglasses" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-all">
                            <i class="fas fa-glasses text-orange-400 w-4"></i> Eyeglasses
                        </a>
                        <a href="<?= BASE_URL ?>/products.php?category=sunglasses" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-all">
                            <i class="fas fa-sun text-yellow-400 w-4"></i> Sunglasses
                        </a>
                        <a href="<?= BASE_URL ?>/products.php?category=contact-lenses" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-all">
                            <i class="fas fa-eye text-blue-400 w-4"></i> Contact Lenses
                        </a>
                        <a href="<?= BASE_URL ?>/products.php?category=reading-glasses" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-all">
                            <i class="fas fa-book-open text-green-400 w-4"></i> Reading Glasses
                        </a>
                        <a href="<?= BASE_URL ?>/products.php?category=kids-glasses" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-all">
                            <i class="fas fa-child text-pink-400 w-4"></i> Kids Glasses
                        </a>
                        <div class="border-t border-white/10 my-1"></div>
                        <a href="<?= BASE_URL ?>/products.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-orange-400 hover:text-orange-300 hover:bg-white/5 transition-all font-medium">
                            <i class="fas fa-th w-4"></i> All Products
                        </a>
                    </div>
                </div>
                <a href="<?= BASE_URL ?>/products.php?featured=1" class="px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg transition-all">Offers</a>
                <a href="<?= BASE_URL ?>/contact.php" class="px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg transition-all flex items-center gap-1.5">
                    <i class="fas fa-headset text-orange-400 text-xs"></i> Support
                </a>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center gap-2">
                <!-- Search -->
                <a href="<?= BASE_URL ?>/products.php" class="p-2 text-gray-400 hover:text-white hover:bg-white/5 rounded-lg transition-all">
                    <i class="fas fa-search"></i>
                </a>

                <?php if (isUserLoggedIn()): ?>
                <!-- Cart -->
                <a href="<?= BASE_URL ?>/user/cart.php" class="relative p-2 text-gray-400 hover:text-white hover:bg-white/5 rounded-lg transition-all">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cartCount > 0): ?>
                    <span class="cart-badge absolute -top-1 -right-1 text-white text-xs w-5 h-5 rounded-full flex items-center justify-center font-bold"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
                <!-- Wishlist -->
                <a href="<?= BASE_URL ?>/user/wishlist.php" class="p-2 text-gray-400 hover:text-white hover:bg-white/5 rounded-lg transition-all hidden sm:block">
                    <i class="fas fa-heart"></i>
                </a>
                <!-- User menu -->
                <div class="relative dropdown-parent">
                    <button class="flex items-center gap-2 px-3 py-2 bg-white/5 hover:bg-white/10 rounded-xl transition-all text-sm">
                        <div class="w-7 h-7 rounded-full btn-primary flex items-center justify-center text-xs font-bold text-white">
                            <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                        </div>
                        <span class="text-gray-300 hidden sm:block max-w-[80px] truncate"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                        <i class="fas fa-chevron-down text-xs text-gray-400"></i>
                    </button>
                    <div class="dropdown absolute right-0 top-full mt-2 w-48 bg-gray-900 border border-white/10 rounded-2xl shadow-2xl py-2 z-50">
                        <div class="px-4 py-2 border-b border-white/10 mb-1">
                            <p class="text-xs text-gray-500">Signed in as</p>
                            <p class="text-sm font-medium text-white truncate"><?= htmlspecialchars($_SESSION['user_email']) ?></p>
                        </div>
                        <a href="<?= BASE_URL ?>/user/dashboard.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5"><i class="fas fa-tachometer-alt w-4 text-orange-400"></i> Dashboard</a>
                        <a href="<?= BASE_URL ?>/user/orders.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5"><i class="fas fa-box w-4 text-blue-400"></i> My Orders</a>
                        <a href="<?= BASE_URL ?>/user/profile.php" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5"><i class="fas fa-user-edit w-4 text-green-400"></i> Profile</a>
                        <div class="border-t border-white/10 mt-1 pt-1">
                            <a href="<?= BASE_URL ?>/auth/logout.php" class="flex items-center gap-3 px-4 py-2 text-sm text-red-400 hover:text-red-300 hover:bg-white/5"><i class="fas fa-sign-out-alt w-4"></i> Logout</a>
                        </div>
                    </div>
                </div>

                <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php" class="px-4 py-2 text-sm text-gray-300 hover:text-white border border-white/10 hover:border-white/30 rounded-xl transition-all hidden sm:block">Login</a>
                <a href="<?= BASE_URL ?>/auth/register.php" class="px-4 py-2 text-sm text-white btn-primary rounded-xl font-semibold transition-all hidden sm:block">Sign Up</a>
                <?php endif; ?>

                <!-- Mobile menu button -->
                <button onclick="toggleMobileMenu()" class="md:hidden p-2 text-gray-400 hover:text-white">
                    <i class="fas fa-bars" id="menuIcon"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobileMenu" class="hidden md:hidden bg-gray-900/95 border-t border-white/10">
        <div class="px-4 py-4 space-y-1">
            <a href="<?= BASE_URL ?>" class="block px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg">Home</a>
            <a href="<?= BASE_URL ?>/products.php" class="block px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg">All Products</a>
            <a href="<?= BASE_URL ?>/products.php?category=eyeglasses" class="block px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg pl-6">Eyeglasses</a>
            <a href="<?= BASE_URL ?>/products.php?category=sunglasses" class="block px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg pl-6">Sunglasses</a>
            <a href="<?= BASE_URL ?>/products.php?category=contact-lenses" class="block px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg pl-6">Contact Lenses</a>
            <a href="<?= BASE_URL ?>/contact.php" class="block px-3 py-2 text-sm text-orange-400 hover:text-orange-300 hover:bg-white/5 rounded-lg font-medium"><i class="fas fa-headset mr-2"></i>Customer Support</a>
            <?php if (isUserLoggedIn()): ?>
            <div class="border-t border-white/10 pt-2 mt-2">
                <a href="<?= BASE_URL ?>/user/dashboard.php" class="block px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg">Dashboard</a>
                <a href="<?= BASE_URL ?>/user/cart.php" class="block px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/5 rounded-lg">Cart (<?= $cartCount ?>)</a>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="block px-3 py-2 text-sm text-red-400 hover:bg-white/5 rounded-lg">Logout</a>
            </div>
            <?php else: ?>
            <div class="border-t border-white/10 pt-2 mt-2 flex gap-2">
                <a href="<?= BASE_URL ?>/auth/login.php" class="flex-1 text-center py-2 text-sm border border-white/10 rounded-xl text-gray-300">Login</a>
                <a href="<?= BASE_URL ?>/auth/register.php" class="flex-1 text-center py-2 text-sm btn-primary rounded-xl text-white font-semibold">Sign Up</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
function toggleMobileMenu() {
    const m = document.getElementById('mobileMenu');
    const i = document.getElementById('menuIcon');
    m.classList.toggle('hidden');
    i.classList.toggle('fa-bars');
    i.classList.toggle('fa-times');
}
</script>
