<?php
require_once 'config/db.php';
$pageTitle = 'EyeZone – See the World Clearly';

// Fetch featured products
$featured = $conn->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_featured = 1 AND p.is_active = 1 LIMIT 8");

// Fetch categories
$cats = $conn->query("SELECT * FROM categories WHERE is_active = 1");

include 'includes/header.php';
?>

<!-- HERO SECTION -->
<section class="relative overflow-hidden min-h-[90vh] flex items-center" style="background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #1a0533 100%);">
    <!-- Animated blobs -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-20 left-10 w-72 h-72 bg-orange-500 rounded-full mix-blend-multiply filter blur-3xl opacity-15 animate-pulse"></div>
        <div class="absolute bottom-20 right-10 w-80 h-80 bg-pink-500 rounded-full mix-blend-multiply filter blur-3xl opacity-15 animate-pulse" style="animation-delay:1s"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-purple-600 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    </div>

    <!-- Grid lines overlay -->
    <div class="absolute inset-0 opacity-5" style="background-image:linear-gradient(rgba(255,255,255,.1) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.1) 1px,transparent 1px);background-size:50px 50px"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
                <div class="inline-flex items-center gap-2 bg-orange-500/10 border border-orange-500/20 rounded-full px-4 py-1.5 text-orange-300 text-sm font-medium mb-6">
                    <span class="w-2 h-2 rounded-full bg-orange-400 animate-pulse"></span>
                    India's #1 Online Eyewear Store
                </div>
                <h1 class="text-5xl lg:text-6xl font-black leading-tight text-white mb-6">
                    See The World<br>
                    <span class="gradient-text">More Clearly</span>
                </h1>
                <p class="text-gray-400 text-lg leading-relaxed mb-8 max-w-lg">
                    Premium eyeglasses, sunglasses & contact lenses. 10,000+ styles from top brands. Try at home for free. Free delivery across India.
                </p>
                <div class="flex flex-wrap gap-4 mb-10">
                    <a href="<?= BASE_URL ?>/products.php" class="btn-primary px-8 py-4 text-white font-bold rounded-2xl text-sm shadow-lg shadow-orange-500/25 hover:opacity-90 transition-all flex items-center gap-2">
                        <i class="fas fa-shopping-bag"></i> Shop Now
                    </a>
                    <a href="<?= BASE_URL ?>/products.php?featured=1" class="px-8 py-4 text-white font-bold rounded-2xl text-sm border border-white/20 hover:bg-white/5 transition-all flex items-center gap-2">
                        <i class="fas fa-tag"></i> View Offers
                    </a>
                </div>

                <!-- Trust badges -->
                <div class="flex flex-wrap gap-6">
                    <div class="flex items-center gap-2 text-gray-400 text-xs">
                        <div class="w-8 h-8 bg-green-500/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-shipping-fast text-green-400"></i>
                        </div>
                        <span>Free Delivery</span>
                    </div>
                    <div class="flex items-center gap-2 text-gray-400 text-xs">
                        <div class="w-8 h-8 bg-blue-500/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-undo text-blue-400"></i>
                        </div>
                        <span>Easy Returns</span>
                    </div>
                    <div class="flex items-center gap-2 text-gray-400 text-xs">
                        <div class="w-8 h-8 bg-purple-500/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-shield-alt text-purple-400"></i>
                        </div>
                        <span>2 Year Warranty</span>
                    </div>
                    <div class="flex items-center gap-2 text-gray-400 text-xs">
                        <div class="w-8 h-8 bg-orange-500/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-star text-orange-400"></i>
                        </div>
                        <span>4.8★ Rating</span>
                    </div>
                </div>
            </div>

            <!-- Hero Image / Stats -->
            <div class="relative hidden lg:flex items-center justify-center">
                <div class="relative animate-float-slow">
                    <!-- Decorative glowing rings -->
                    <div class="absolute inset-0 -m-8 rounded-full border border-orange-500/20 animate-spin" style="animation-duration:25s"></div>
                    <div class="absolute inset-0 -m-16 rounded-full border border-pink-500/10 animate-spin" style="animation-duration:35s;animation-direction:reverse"></div>

                    <!-- Main Hero Image Showcase -->
                    <div class="w-88 h-88 rounded-3xl overflow-hidden bg-gradient-to-br from-orange-500/20 via-purple-500/10 to-pink-500/20 p-1 border border-white/15 shadow-2xl shadow-orange-500/10">
                        <div class="w-full h-full rounded-[22px] overflow-hidden relative group">
                            <img src="<?= BASE_URL ?>/uploads/products/jj-aviator.jpg" alt="Featured Eyewear" class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-gray-950/80 via-transparent to-transparent flex items-end p-5">
                                <div>
                                    <span class="text-orange-400 text-xs font-bold uppercase tracking-wider">Editor's Choice</span>
                                    <h4 class="text-white font-bold text-base">John Jacobs Aviator</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floating cards -->
                    <div class="absolute -top-4 -left-12 bg-gray-900/80 backdrop-blur-xl border border-white/15 rounded-2xl px-4 py-3 text-xs text-white shadow-xl animate-float">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-orange-500/20 flex items-center justify-center text-orange-400 font-black"><i class="fas fa-star"></i></span>
                            <div>
                                <div class="font-bold text-base text-orange-400">4.9★</div>
                                <div class="text-gray-400 text-[11px]">10K+ Reviews</div>
                            </div>
                        </div>
                    </div>
                    <div class="absolute -bottom-4 -right-10 bg-gray-900/80 backdrop-blur-xl border border-white/15 rounded-2xl px-4 py-3 text-xs text-white shadow-xl animate-float" style="animation-delay: 1.5s;">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-green-500/20 flex items-center justify-center text-green-400 font-black"><i class="fas fa-glasses"></i></span>
                            <div>
                                <div class="font-bold text-base text-green-400">500+</div>
                                <div class="text-gray-400 text-[11px]">New Styles</div>
                            </div>
                        </div>
                    </div>
                    <div class="absolute top-1/2 -right-16 -translate-y-1/2 bg-gray-900/80 backdrop-blur-xl border border-white/15 rounded-2xl px-4 py-3 text-xs text-white shadow-xl animate-float" style="animation-delay: 2.5s;">
                        <div class="text-pink-400 font-extrabold text-base">₹499</div>
                        <div class="text-gray-400 text-[11px]">Starting Price</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Wave -->
    <div class="absolute bottom-0 left-0 right-0">
        <svg viewBox="0 0 1440 60" class="w-full" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,30 C360,60 1080,0 1440,30 L1440,60 L0,60 Z" fill="rgb(3 7 18)"/>
        </svg>
    </div>
</section>

<!-- CATEGORY CARDS -->
<section class="py-16 bg-gray-950 reveal">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-black text-white mb-2">Shop by Category</h2>
            <p class="text-gray-500 text-sm">Find exactly what you need</p>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <?php
            $catIcons = ['eyeglasses'=>'fa-glasses','sunglasses'=>'fa-sun','contact-lenses'=>'fa-eye','reading-glasses'=>'fa-book-open','kids-glasses'=>'fa-child'];
            $catColors= ['eyeglasses'=>'from-orange-500/20 to-orange-500/5','sunglasses'=>'from-yellow-500/20 to-yellow-500/5','contact-lenses'=>'from-blue-500/20 to-blue-500/5','reading-glasses'=>'from-green-500/20 to-green-500/5','kids-glasses'=>'from-pink-500/20 to-pink-500/5'];
            $catIconColors=['eyeglasses'=>'text-orange-400','sunglasses'=>'text-yellow-400','contact-lenses'=>'text-blue-400','reading-glasses'=>'text-green-400','kids-glasses'=>'text-pink-400'];
            $cats->data_seek(0);
            while($cat = $cats->fetch_assoc()):
                $slug=$cat['slug'];
                $icon=$catIcons[$slug]??'fa-tag';
                $grad=$catColors[$slug]??'from-purple-500/20 to-purple-500/5';
                $icCol=$catIconColors[$slug]??'text-purple-400';
            ?>
            <a href="<?= BASE_URL ?>/products.php?category=<?= $slug ?>"
               class="group bg-gradient-to-br <?= $grad ?> border border-white/5 rounded-2xl p-6 text-center hover:border-white/20 hover:scale-105 transition-all duration-300">
                <div class="w-14 h-14 rounded-xl bg-white/5 flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition-transform">
                    <i class="fas <?= $icon ?> text-2xl <?= $icCol ?>"></i>
                </div>
                <h3 class="text-white text-sm font-semibold"><?= htmlspecialchars($cat['name']) ?></h3>
            </a>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- PROMO BANNER -->
<section class="py-8 bg-gray-950 reveal">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-gradient-to-r from-orange-600 to-red-600 rounded-3xl p-8 relative overflow-hidden">
                <div class="absolute right-0 top-0 bottom-0 opacity-10 text-white text-[120px] flex items-center"><i class="fas fa-sun"></i></div>
                <div class="relative z-10">
                    <span class="bg-white/20 text-white text-xs font-bold px-3 py-1 rounded-full">LIMITED OFFER</span>
                    <h3 class="text-white text-2xl font-black mt-3 mb-2">Buy 1 Get 1 FREE</h3>
                    <p class="text-orange-100 text-sm mb-4">On all sunglasses. Use code: <strong>BOGO2024</strong></p>
                    <a href="<?= BASE_URL ?>/products.php?category=sunglasses" class="bg-white text-orange-600 font-bold px-5 py-2 rounded-xl text-sm hover:bg-orange-50 transition-colors inline-block">Shop Sunglasses</a>
                </div>
            </div>
            <div class="bg-gradient-to-r from-purple-600 to-indigo-600 rounded-3xl p-8 relative overflow-hidden">
                <div class="absolute right-0 top-0 bottom-0 opacity-10 text-white text-[120px] flex items-center"><i class="fas fa-glasses"></i></div>
                <div class="relative z-10">
                    <span class="bg-white/20 text-white text-xs font-bold px-3 py-1 rounded-full">FLAT 30% OFF</span>
                    <h3 class="text-white text-2xl font-black mt-3 mb-2">Premium Eyeglasses</h3>
                    <p class="text-purple-100 text-sm mb-4">Starting at just ₹499. Free anti-glare coating.</p>
                    <a href="<?= BASE_URL ?>/products.php?category=eyeglasses" class="bg-white text-purple-600 font-bold px-5 py-2 rounded-xl text-sm hover:bg-purple-50 transition-colors inline-block">Shop Eyeglasses</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="py-16 bg-gray-950 reveal">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-10">
            <div>
                <h2 class="text-3xl font-black text-white mb-1">Featured Products</h2>
                <p class="text-gray-500 text-sm">Our bestsellers & top picks</p>
            </div>
            <a href="<?= BASE_URL ?>/products.php" class="text-orange-400 text-sm font-semibold hover:text-orange-300 flex items-center gap-1">
                View All <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-5">
            <?php while($p = $featured->fetch_assoc()): ?>
            <div class="product-card rounded-2xl overflow-hidden group">
                <!-- Product Image -->
                <div class="relative bg-gradient-to-br from-gray-800 to-gray-900 aspect-square flex items-center justify-center overflow-hidden">
                    <?php if ($p['image'] && file_exists(__DIR__ . '/uploads/products/' . $p['image'])): ?>
                    <img src="<?= BASE_URL ?>/uploads/products/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="w-full h-full object-cover img-zoom">
                    <?php else: ?>
                    <div class="text-center">
                        <i class="fas fa-glasses text-5xl text-gray-600 mb-2"></i>
                        <p class="text-gray-600 text-xs"><?= htmlspecialchars($p['brand'] ?? '') ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Badges -->
                    <div class="absolute top-3 left-3 flex flex-col gap-1">
                        <?php if ($p['sale_price']): ?>
                        <span class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-lg">
                            <?= round((($p['price']-$p['sale_price'])/$p['price'])*100) ?>% OFF
                        </span>
                        <?php endif; ?>
                        <?php if ($p['is_featured']): ?>
                        <span class="bg-orange-500/90 text-white text-xs font-bold px-2 py-0.5 rounded-lg">Featured</span>
                        <?php endif; ?>
                    </div>

                    <!-- Quick actions -->
                    <div class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <?php if (isUserLoggedIn()): ?>
                        <a href="<?= BASE_URL ?>/user/wishlist.php?add=<?= $p['id'] ?>" class="w-8 h-8 bg-white/10 backdrop-blur-sm rounded-lg flex items-center justify-center text-gray-300 hover:text-pink-400 hover:bg-white/20 transition-all">
                            <i class="fas fa-heart text-xs"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Product Info -->
                <div class="p-4">
                    <p class="text-orange-400 text-xs font-medium mb-1"><?= htmlspecialchars($p['cat_name'] ?? '') ?></p>
                    <h3 class="text-white text-sm font-semibold mb-1 line-clamp-2 leading-snug">
                        <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($p['slug']) ?>" class="hover:text-orange-300 transition-colors">
                            <?= htmlspecialchars($p['name']) ?>
                        </a>
                    </h3>
                    <?php if ($p['brand']): ?>
                    <p class="text-gray-500 text-xs mb-2"><?= htmlspecialchars($p['brand']) ?></p>
                    <?php endif; ?>

                    <div class="flex items-center gap-2 mb-3">
                        <?php if ($p['sale_price']): ?>
                        <span class="text-white font-black text-base"><?= formatPrice($p['sale_price']) ?></span>
                        <span class="text-gray-600 line-through text-xs"><?= formatPrice($p['price']) ?></span>
                        <?php else: ?>
                        <span class="text-white font-black text-base"><?= formatPrice($p['price']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Stock indicator -->
                    <?php if ($p['stock'] <= 5 && $p['stock'] > 0): ?>
                    <p class="text-red-400 text-xs mb-2"><i class="fas fa-exclamation-triangle mr-1"></i>Only <?= $p['stock'] ?> left!</p>
                    <?php endif; ?>

                    <?php if (isUserLoggedIn()): ?>
                    <form method="POST" action="<?= BASE_URL ?>/user/cart.php">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="w-full btn-primary text-white text-xs font-bold py-2.5 rounded-xl hover:opacity-90 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    </form>
                    <?php else: ?>
                    <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($p['slug']) ?>" class="w-full btn-primary text-white text-xs font-bold py-2.5 rounded-xl hover:opacity-90 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-eye"></i> View Details
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- WHY CHOOSE US -->
<section class="py-16 bg-gray-900/50 reveal">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-black text-white mb-2">Why Choose EyeZone?</h2>
            <p class="text-gray-500 text-sm">We make eyewear shopping easy, affordable & fun</p>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <?php
            $features = [
                ['icon'=>'fa-shipping-fast','color'=>'text-green-400','bg'=>'bg-green-500/10','title'=>'Free Shipping','desc'=>'On all orders above ₹500 across India'],
                ['icon'=>'fa-undo-alt','color'=>'text-blue-400','bg'=>'bg-blue-500/10','title'=>'Easy Returns','desc'=>'14-day hassle-free return policy'],
                ['icon'=>'fa-shield-alt','color'=>'text-purple-400','bg'=>'bg-purple-500/10','title'=>'2 Year Warranty','desc'=>'Manufacturer warranty on all frames'],
                ['icon'=>'fa-headset','color'=>'text-orange-400','bg'=>'bg-orange-500/10','title'=>'24/7 Support','desc'=>'Expert eyecare support always available'],
            ];
            $links = ['Free Shipping'=>'contact.php#shipping', 'Easy Returns'=>'contact.php#returns', '2 Year Warranty'=>'contact.php#faq', '24/7 Support'=>'contact.php'];
            foreach($features as $f):
                $linkUrl = BASE_URL . '/' . ($links[$f['title']] ?? 'contact.php');
            ?>
            <a href="<?= $linkUrl ?>" class="text-center p-6 rounded-2xl bg-white/3 border border-white/5 hover:border-orange-500/30 hover:-translate-y-1 transition-all block group">
                <div class="w-14 h-14 <?= $f['bg'] ?> rounded-2xl flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition-transform">
                    <i class="fas <?= $f['icon'] ?> text-2xl <?= $f['color'] ?>"></i>
                </div>
                <h3 class="text-white font-bold text-sm mb-1 group-hover:text-orange-400 transition-colors"><?= $f['title'] ?></h3>
                <p class="text-gray-500 text-xs"><?= $f['desc'] ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- NEWSLETTER -->
<section class="py-16 bg-gray-950 reveal">
    <div class="max-w-2xl mx-auto px-4 text-center">
        <div class="bg-gradient-to-r from-orange-500/10 to-pink-500/10 border border-white/5 rounded-3xl p-10">
            <i class="fas fa-envelope-open-text text-4xl text-orange-400 mb-4"></i>
            <h2 class="text-2xl font-black text-white mb-2">Get Exclusive Deals</h2>
            <p class="text-gray-400 text-sm mb-6">Subscribe and get 10% off your first order + early access to sales.</p>
            <div class="flex gap-2 max-w-sm mx-auto">
                <input type="email" placeholder="Enter your email"
                    class="flex-1 bg-white/5 border border-white/10 text-white rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-orange-500 transition-colors">
                <button class="btn-primary text-white font-bold px-5 py-3 rounded-xl text-sm hover:opacity-90 transition-all">
                    Subscribe
                </button>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
