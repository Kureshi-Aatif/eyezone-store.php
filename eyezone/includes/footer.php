<!-- Footer -->
<footer class="bg-gray-950 border-t border-white/5 mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

            <!-- Brand -->
            <div class="md:col-span-1">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-9 h-9 rounded-lg btn-primary flex items-center justify-center">
                        <i class="fas fa-glasses text-white text-base"></i>
                    </div>
                    <span class="text-xl font-black text-white">Eye<span class="text-orange-400">Zone</span></span>
                </div>
                <p class="text-gray-500 text-sm leading-relaxed">India's trusted destination for eyewear. Premium glasses, contacts, and sunglasses delivered to your door.</p>
                <div class="flex gap-3 mt-4">
                    <a href="#" class="w-9 h-9 bg-white/5 hover:bg-orange-500/20 rounded-lg flex items-center justify-center text-gray-400 hover:text-orange-400 transition-all"><i class="fab fa-facebook-f text-sm"></i></a>
                    <a href="#" class="w-9 h-9 bg-white/5 hover:bg-pink-500/20 rounded-lg flex items-center justify-center text-gray-400 hover:text-pink-400 transition-all"><i class="fab fa-instagram text-sm"></i></a>
                    <a href="#" class="w-9 h-9 bg-white/5 hover:bg-blue-500/20 rounded-lg flex items-center justify-center text-gray-400 hover:text-blue-400 transition-all"><i class="fab fa-twitter text-sm"></i></a>
                    <a href="#" class="w-9 h-9 bg-white/5 hover:bg-red-500/20 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-400 transition-all"><i class="fab fa-youtube text-sm"></i></a>
                </div>
            </div>

            <!-- Shop -->
            <div>
                <h4 class="text-white font-semibold mb-4 text-sm uppercase tracking-wider">Shop</h4>
                <ul class="space-y-2 text-sm text-gray-500">
                    <li><a href="<?= BASE_URL ?>/products.php?category=eyeglasses" class="hover:text-orange-400 transition-colors">Eyeglasses</a></li>
                    <li><a href="<?= BASE_URL ?>/products.php?category=sunglasses" class="hover:text-orange-400 transition-colors">Sunglasses</a></li>
                    <li><a href="<?= BASE_URL ?>/products.php?category=contact-lenses" class="hover:text-orange-400 transition-colors">Contact Lenses</a></li>
                    <li><a href="<?= BASE_URL ?>/products.php?category=reading-glasses" class="hover:text-orange-400 transition-colors">Reading Glasses</a></li>
                    <li><a href="<?= BASE_URL ?>/products.php?category=kids-glasses" class="hover:text-orange-400 transition-colors">Kids Glasses</a></li>
                    <li><a href="<?= BASE_URL ?>/products.php?featured=1" class="hover:text-orange-400 transition-colors">Sale & Offers</a></li>
                </ul>
            </div>

            <!-- Support -->
            <div>
                <h4 class="text-white font-semibold mb-4 text-sm uppercase tracking-wider">Support</h4>
                <ul class="space-y-2 text-sm text-gray-500">
                    <li><a href="<?= BASE_URL ?>/contact.php#faq" class="hover:text-orange-400 transition-colors">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/contact.php#shipping" class="hover:text-orange-400 transition-colors">Shipping Policy</a></li>
                    <li><a href="<?= BASE_URL ?>/contact.php#returns" class="hover:text-orange-400 transition-colors">Return Policy</a></li>
                    <li><a href="<?= BASE_URL ?>/user/orders.php" class="hover:text-orange-400 transition-colors">Track Your Order</a></li>
                    <li><a href="<?= BASE_URL ?>/contact.php" class="hover:text-orange-400 transition-colors">Customer Support</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/login.php?role=admin" class="hover:text-orange-400 transition-colors">Admin Login</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div>
                <h4 class="text-white font-semibold mb-4 text-sm uppercase tracking-wider">Contact</h4>
                <ul class="space-y-3 text-sm text-gray-500">
                    <li class="flex items-start gap-2"><i class="fas fa-map-marker-alt text-orange-400 mt-0.5 w-4"></i><span>123 Vision Street, Mumbai, Maharashtra 400001</span></li>
                    <li class="flex items-center gap-2"><i class="fas fa-phone text-orange-400 w-4"></i><a href="tel:+919876543210" class="hover:text-white transition-colors">+91 98765 43210</a></li>
                    <li class="flex items-center gap-2"><i class="fas fa-envelope text-orange-400 w-4"></i><a href="mailto:support@eyezone.com" class="hover:text-white transition-colors">support@eyezone.com</a></li>
                    <li class="flex items-center gap-2"><i class="fas fa-clock text-orange-400 w-4"></i><span>Mon–Sat: 9AM – 7PM IST</span></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/5 mt-10 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-gray-600 text-xs">© <?= date('Y') ?> EyeZone. All rights reserved. Made with <i class="fas fa-heart text-red-500"></i> in India.</p>
            <div class="flex items-center gap-4 text-xs text-gray-600">
                <a href="#" class="hover:text-gray-400">Privacy Policy</a>
                <a href="#" class="hover:text-gray-400">Terms of Service</a>
                <a href="#" class="hover:text-gray-400">Sitemap</a>
            </div>
        </div>
    </div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
