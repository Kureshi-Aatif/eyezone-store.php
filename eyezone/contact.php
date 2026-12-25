<?php
require_once __DIR__ . '/config/db.php';
$pageTitle = 'Customer Support & Contact Us – EyeZone';

$successTicket = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $orderNum = sanitize($_POST['order_number'] ?? '');
    $subject  = sanitize($_POST['subject'] ?? 'General Inquiry');
    $message  = sanitize($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Please fill out your Name, Email, and Message.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $ticketId = 'TKT-EZ-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
        $stmt = $conn->prepare("INSERT INTO support_tickets (ticket_id, name, email, phone, order_number, subject, message) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssssss', $ticketId, $name, $email, $phone, $orderNum, $subject, $message);
        
        if ($stmt->execute()) {
            $successTicket = $ticketId;
            setFlash('success', "Your support request has been submitted! Ticket reference: $ticketId");
        } else {
            $error = 'Could not submit your request. Please try calling our direct line.';
        }
        $stmt->close();
    }
}

include 'includes/header.php';
?>

<section class="relative overflow-hidden py-16 bg-gray-950">
    <!-- Background glow decoration -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-10 right-10 w-96 h-96 bg-orange-500/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-10 left-10 w-96 h-96 bg-pink-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 1.5s;"></div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        
        <!-- Breadcrumbs -->
        <nav class="flex items-center gap-2 text-xs text-gray-500 mb-8">
            <a href="<?= BASE_URL ?>" class="hover:text-orange-400 transition-colors">Home</a>
            <i class="fas fa-chevron-right text-xs"></i>
            <span class="text-gray-300">Customer Support & Contact</span>
        </nav>

        <!-- Header -->
        <div class="text-center max-w-3xl mx-auto mb-16">
            <div class="inline-flex items-center gap-2 bg-orange-500/10 border border-orange-500/20 rounded-full px-4 py-1.5 text-orange-400 text-xs font-semibold mb-4">
                <i class="fas fa-headset"></i> 24/7 Dedicated Eyecare Support
            </div>
            <h1 class="text-3xl sm:text-5xl font-black text-white mb-4">
                How Can We <span class="gradient-text">Help You Today?</span>
            </h1>
            <p class="text-gray-400 text-sm sm:text-base leading-relaxed">
                Whether you have questions about your prescription, want help picking the ideal frames, or need assistance tracking your order, our eyecare specialists are ready to assist.
            </p>
        </div>

        <!-- Quick Channels Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-16">
            <!-- Channel 1: Phone -->
            <a href="tel:+919876543210" class="glass-panel p-6 rounded-2xl border border-white/10 hover:border-orange-500/40 hover:-translate-y-1 transition-all group block">
                <div class="w-12 h-12 rounded-xl bg-orange-500/15 text-orange-400 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <h3 class="text-white font-bold text-base mb-1">Direct Call</h3>
                <p class="text-orange-400 font-semibold text-sm mb-1">+91 98765 43210</p>
                <p class="text-gray-500 text-xs">Mon–Sat: 9AM – 7PM IST</p>
            </a>

            <!-- Channel 2: WhatsApp -->
            <a href="https://wa.me/919876543210" target="_blank" class="glass-panel p-6 rounded-2xl border border-white/10 hover:border-green-500/40 hover:-translate-y-1 transition-all group block">
                <div class="w-12 h-12 rounded-xl bg-green-500/15 text-green-400 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <h3 class="text-white font-bold text-base mb-1">WhatsApp Chat</h3>
                <p class="text-green-400 font-semibold text-sm mb-1">Chat Instantly</p>
                <p class="text-gray-500 text-xs">Typical reply in under 5 mins</p>
            </a>

            <!-- Channel 3: Email -->
            <a href="mailto:support@eyezone.com" class="glass-panel p-6 rounded-2xl border border-white/10 hover:border-blue-500/40 hover:-translate-y-1 transition-all group block">
                <div class="w-12 h-12 rounded-xl bg-blue-500/15 text-blue-400 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fas fa-envelope"></i>
                </div>
                <h3 class="text-white font-bold text-base mb-1">Email Desk</h3>
                <p class="text-blue-400 font-semibold text-sm mb-1">support@eyezone.com</p>
                <p class="text-gray-500 text-xs">Guaranteed response within 2 hours</p>
            </a>

            <!-- Channel 4: Store Location -->
            <div class="glass-panel p-6 rounded-2xl border border-white/10 hover:border-purple-500/40 hover:-translate-y-1 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-purple-500/15 text-purple-400 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h3 class="text-white font-bold text-base mb-1">Fitting Experience Lab</h3>
                <p class="text-purple-300 font-medium text-xs mb-1">123 Vision Street, Mumbai</p>
                <p class="text-gray-500 text-xs">Free eye tests & adjustments</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            
            <!-- Left Column: Support Form -->
            <div class="lg:col-span-7">
                <div class="bg-gray-900/90 border border-white/10 rounded-3xl p-6 sm:p-8 shadow-2xl relative">
                    <h2 class="text-2xl font-black text-white mb-2 flex items-center gap-2">
                        <i class="fas fa-paper-plane text-orange-400 text-xl"></i> Send Us a Message
                    </h2>
                    <p class="text-gray-400 text-sm mb-6">Fill in the details below and an eyecare consultant will get back to you promptly.</p>

                    <?php if ($successTicket): ?>
                    <!-- Success Banner -->
                    <div class="mb-6 p-5 rounded-2xl bg-green-500/10 border border-green-500/30 text-green-300">
                        <div class="flex items-center gap-3 mb-2">
                            <i class="fas fa-check-circle text-2xl text-green-400"></i>
                            <h3 class="font-bold text-lg text-white">Ticket Created Successfully!</h3>
                        </div>
                        <p class="text-sm text-gray-300 mb-2">Thank you! Your inquiry has been registered under reference code:</p>
                        <span class="inline-block font-mono bg-green-500/20 text-green-300 px-3 py-1 rounded-lg text-sm font-bold tracking-wider">
                            <?= htmlspecialchars($successTicket) ?>
                        </span>
                        <p class="text-xs text-gray-400 mt-3">We have dispatched a confirmation note to your email address and will reach out shortly.</p>
                    </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                    <!-- Error Banner -->
                    <div class="mb-6 p-4 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-sm flex items-center gap-3">
                        <i class="fas fa-exclamation-circle text-red-400 text-base shrink-0"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="contact.php" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Your Full Name *</label>
                                <input type="text" name="name" required
                                    value="<?= htmlspecialchars($_POST['name'] ?? ($_SESSION['user_name'] ?? '')) ?>"
                                    placeholder="e.g. John Doe"
                                    class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>

                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Email Address *</label>
                                <input type="email" name="email" required
                                    value="<?= htmlspecialchars($_POST['email'] ?? ($_SESSION['user_email'] ?? '')) ?>"
                                    placeholder="you@example.com"
                                    class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Phone Number (Optional)</label>
                                <input type="tel" name="phone"
                                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                    placeholder="10-digit mobile"
                                    class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>

                            <div>
                                <label class="block text-gray-300 text-xs font-medium mb-1.5">Order Number (if applicable)</label>
                                <input type="text" name="order_number"
                                    value="<?= htmlspecialchars($_POST['order_number'] ?? '') ?>"
                                    placeholder="e.g. EZ123456"
                                    class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                            </div>
                        </div>

                        <div>
                            <label class="block text-gray-300 text-xs font-medium mb-1.5">How can we help? (Subject) *</label>
                            <select name="subject" class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all">
                                <option value="Order Tracking & Status">Order Tracking & Delivery Status</option>
                                <option value="Prescription & Lens Assistance">Prescription & Lens Assistance</option>
                                <option value="Frame Fitting & Size Advice">Frame Fitting & Size Advice</option>
                                <option value="Returns, Exchanges & Warranty">Returns, Exchanges & Warranty</option>
                                <option value="Payment or Billing Query">Payment or Billing Query</option>
                                <option value="General Question">General Inquiry / Feedback</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-300 text-xs font-medium mb-1.5">Message Details *</label>
                            <textarea name="message" required rows="4"
                                placeholder="Describe your question or issue in detail..."
                                class="w-full bg-[#121026] text-white border border-white/15 px-4 py-3 text-sm rounded-xl resize-none focus:border-orange-500 focus:bg-[#171433] focus:ring-1 focus:ring-orange-500 transition-all"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn-primary w-full py-3.5 rounded-xl text-white font-bold text-sm shadow-xl flex items-center justify-center gap-2 hover:opacity-95 transition-all">
                            <i class="fas fa-paper-plane"></i> Submit Support Request
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Column: FAQ Accordion & Quick Actions -->
            <div class="lg:col-span-5 space-y-6">
                
                <!-- Track Order Quick Action Card -->
                <div class="bg-gradient-to-br from-orange-500/15 via-purple-500/10 to-transparent border border-orange-500/20 rounded-3xl p-6">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-xl btn-primary flex items-center justify-center text-white">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div>
                            <h3 class="text-white font-bold text-base">Looking for your order?</h3>
                            <p class="text-gray-400 text-xs">Track real-time shipment updates</p>
                        </div>
                    </div>
                    <p class="text-gray-400 text-xs mb-4">You can track your dispatch status, courier details, and estimated delivery anytime from your orders dashboard.</p>
                    <a href="<?= BASE_URL ?>/user/orders.php" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white px-4 py-2 rounded-xl text-xs font-bold transition-all border border-white/10">
                        <i class="fas fa-search-location text-orange-400"></i> Track My Orders
                    </a>
                </div>

                <!-- FAQ Accordion -->
                <div id="faq" class="bg-gray-900 border border-white/10 rounded-3xl p-6">
                    <h3 class="text-lg font-black text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-question-circle text-orange-400"></i> Frequently Asked Questions
                    </h3>
                    
                    <div class="space-y-3">
                        <!-- Q1 -->
                        <details class="group bg-white/3 border border-white/5 rounded-2xl p-4 transition-all">
                            <summary class="flex justify-between items-center font-semibold text-sm text-gray-200 cursor-pointer list-none">
                                <span>How do I determine my frame size?</span>
                                <span class="transition group-open:rotate-180 text-orange-400"><i class="fas fa-chevron-down text-xs"></i></span>
                            </summary>
                            <p class="text-gray-400 text-xs mt-3 leading-relaxed">
                                Most eyeglasses have three numbers printed on the inside of the temple (e.g. 52-18-140): Lens Width, Bridge Width, and Temple Length in millimeters. You can match these to your current comfortable frames or filter by size in our catalog.
                            </p>
                        </details>

                        <!-- Q2 -->
                        <details id="returns" class="group bg-white/3 border border-white/5 rounded-2xl p-4 transition-all">
                            <summary class="flex justify-between items-center font-semibold text-sm text-gray-200 cursor-pointer list-none">
                                <span>What is your Return & Exchange policy?</span>
                                <span class="transition group-open:rotate-180 text-orange-400"><i class="fas fa-chevron-down text-xs"></i></span>
                            </summary>
                            <p class="text-gray-400 text-xs mt-3 leading-relaxed">
                                We offer a 14-day hassle-free return and replacement policy on all eyewear. If the frame doesn't fit or you're unsatisfied with the lens clarity, initiate a return from your Dashboard and our courier will pick it up free of charge.
                            </p>
                        </details>

                        <!-- Q3 -->
                        <details id="shipping" class="group bg-white/3 border border-white/5 rounded-2xl p-4 transition-all">
                            <summary class="flex justify-between items-center font-semibold text-sm text-gray-200 cursor-pointer list-none">
                                <span>How long does delivery take?</span>
                                <span class="transition group-open:rotate-180 text-orange-400"><i class="fas fa-chevron-down text-xs"></i></span>
                            </summary>
                            <p class="text-gray-400 text-xs mt-3 leading-relaxed">
                                Ready-to-wear sunglasses and contact lenses ship within 24 hours. Custom prescription eyeglasses take 2–4 business days for robotic optical fitting and quality checks before shipping via express air.
                            </p>
                        </details>

                        <!-- Q4 -->
                        <details class="group bg-white/3 border border-white/5 rounded-2xl p-4 transition-all">
                            <summary class="flex justify-between items-center font-semibold text-sm text-gray-200 cursor-pointer list-none">
                                <span>What does the 2-Year Warranty cover?</span>
                                <span class="transition group-open:rotate-180 text-orange-400"><i class="fas fa-chevron-down text-xs"></i></span>
                            </summary>
                            <p class="text-gray-400 text-xs mt-3 leading-relaxed">
                                All our eyeglasses and sunglasses come with an unconditional 2-Year Manufacturer Warranty against spontaneous hinge failure, lens coating peeling, or frame material defects.
                            </p>
                        </details>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<?php include 'includes/footer.php'; ?>
