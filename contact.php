<?php
require_once 'includes/functions.php';
enforceMaintenanceMode();
$s = getSettings();
$appName = $s['app_name'] ?? 'CampusDine';
$supportEmail = $s['support_email'] ?? 'support@campusdine.com';
$supportPhone = $s['support_phone'] ?? '';
$address = $s['address'] ?? '';
$fbUrl = $s['facebook_url'] ?? '#';
$twUrl = $s['twitter_url'] ?? '#';
$igUrl = $s['instagram_url'] ?? '#';
$waNum = !empty($s['whatsapp_number']) ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $s['whatsapp_number']) : '';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | <?= htmlspecialchars($appName) ?></title>
    <meta name="description"
        content="Get in touch with the <?= htmlspecialchars($appName) ?> team. We're here to help with any questions, feedback, or partnership inquiries.">
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .orange-gradient {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }

        .glass-nav {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }

        .hero-bg {
            background: linear-gradient(135deg, #fff7ed 0%, #fff 60%, #fef3c7 100%);
        }

        .contact-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #f1f5f9;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
            transition: transform 0.25s, box-shadow 0.25s;
        }

        .contact-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.1);
        }

        .form-card {
            background: white;
            border-radius: 32px;
            border: 1px solid #f1f5f9;
            box-shadow: 0 8px 48px rgba(249, 115, 22, 0.08);
        }

        .form-field {
            width: 100%;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 18px;
            font-size: 15px;
            font-family: 'Outfit', sans-serif;
            transition: all 0.2s;
            color: #1e293b;
        }

        .form-field:focus {
            outline: none;
            border-color: #f97316;
            background: white;
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.08);
        }

        .form-label {
            display: block;
            font-weight: 700;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
            margin-bottom: 8px;
        }

        .btn-send {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
            padding: 16px 36px;
            border-radius: 16px;
            font-weight: 800;
            font-size: 16px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
            letter-spacing: 0.2px;
        }

        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(249, 115, 22, 0.35);
        }

        .btn-send:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .faq-item {
            border-bottom: 1px solid #f1f5f9;
        }

        .faq-question {
            cursor: pointer;
            transition: color 0.2s;
        }

        .faq-answer {
            display: none;
            overflow: hidden;
        }

        .faq-item.open .faq-answer {
            display: block;
        }

        .faq-item.open .faq-icon {
            transform: rotate(45deg);
        }

        .faq-icon {
            transition: transform 0.25s;
        }

        .social-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 22px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            border: 1.5px solid transparent;
            transition: all 0.2s;
        }

        .social-pill:hover {
            transform: translateY(-2px);
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        .float {
            animation: float 5s ease-in-out infinite;
        }

        .success-toast {
            position: fixed;
            bottom: 32px;
            right: 32px;
            background: #10b981;
            color: white;
            padding: 16px 24px;
            border-radius: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 8px 32px rgba(16, 185, 129, 0.3);
            transition: all 0.4s;
            transform: translateY(200px);
            opacity: 0;
            z-index: 9999;
        }

        .success-toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .error-toast {
            position: fixed;
            bottom: 32px;
            right: 32px;
            background: #ef4444;
            color: white;
            padding: 16px 24px;
            border-radius: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 8px 32px rgba(239, 68, 68, 0.3);
            transition: all 0.4s;
            transform: translateY(200px);
            opacity: 0;
            z-index: 9999;
        }

        .error-toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body class="bg-white text-gray-900">

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 w-full z-50 glass-nav">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex items-center gap-2">
                    <img src="assets/img/logo.png" alt="<?= htmlspecialchars($appName) ?>" class="h-10 w-auto">
                    <span class="text-2xl font-bold text-orange-600"><?= htmlspecialchars($appName) ?></span>
                </a>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.php" class="font-medium text-gray-600 hover:text-orange-600 transition">Home</a>
                    <a href="about.php" class="font-medium text-gray-600 hover:text-orange-600 transition">About Us</a>
                    <a href="download.php"
                        class="font-medium text-gray-600 hover:text-orange-600 transition">Download</a>
                    <a href="contact.php" class="font-bold text-orange-600">Contact</a>
                    <a href="login.php" class="font-bold text-gray-800 hover:text-orange-600 transition">Login</a>
                    <a href="signup.php"
                        class="orange-gradient text-white px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-0.5">Register</a>
                </div>
                <button id="mobileMenuBtn" class="md:hidden text-gray-600">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
        <!-- Mobile menu -->
        <div id="mobileMenu" class="hidden md:hidden bg-white border-t border-gray-100 px-4 pb-6 pt-2 space-y-2">
            <a href="index.php" class="block py-2 font-medium text-gray-700">Home</a>
            <a href="about.php" class="block py-2 font-medium text-gray-700">About Us</a>
            <a href="download.php" class="block py-2 font-medium text-gray-700">Download</a>
            <a href="contact.php" class="block py-2 font-bold text-orange-600">Contact</a>
            <a href="login.php" class="block py-2 font-medium text-gray-700">Login</a>
            <a href="signup.php"
                class="block mt-2 orange-gradient text-white text-center py-3 rounded-xl font-bold">Register</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="pt-32 pb-16 hero-bg overflow-hidden relative">
        <div
            class="absolute -top-24 -right-24 w-96 h-96 bg-orange-200 rounded-full blur-[120px] opacity-40 pointer-events-none">
        </div>
        <div
            class="absolute bottom-0 left-0 w-72 h-72 bg-yellow-100 rounded-full blur-[100px] opacity-60 pointer-events-none">
        </div>
        <div class="max-w-4xl mx-auto px-4 text-center relative">
            <div
                class="inline-flex items-center gap-2 bg-orange-100 text-orange-600 font-bold text-sm px-4 py-2 rounded-full mb-6 animate-pulse">
                <i class="fas fa-headset"></i> We're Here to Help
            </div>
            <h1 class="text-6xl md:text-7xl font-black leading-[1.1] mb-6 tracking-tight">
                Let's <span class="text-orange-600 italic">Talk.</span>
            </h1>
            <p class="text-xl text-gray-500 max-w-2xl mx-auto leading-relaxed">
                Have a question, a partnership idea, or just want to say hello?
                The <?= htmlspecialchars($appName) ?> team is always ready to help.
            </p>
        </div>
    </section>

    <!-- Contact Cards -->
    <section class="py-12 bg-gray-50">
        <div class="max-w-5xl mx-auto px-4">
            <div class="grid sm:grid-cols-3 gap-6">

                <!-- Email -->
                <a href="mailto:<?= htmlspecialchars($supportEmail) ?>"
                    class="contact-card p-8 flex flex-col items-center text-center group no-underline">
                    <div
                        class="w-16 h-16 orange-gradient rounded-2xl flex items-center justify-center text-white text-2xl mb-5 group-hover:scale-110 transition">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-1">Email Us</h3>
                    <p class="text-orange-600 font-semibold text-sm break-all"><?= htmlspecialchars($supportEmail) ?>
                    </p>
                    <p class="text-gray-400 text-xs mt-2 font-medium">Replies within 24 hours</p>
                </a>

                <!-- Phone -->
                <?php if ($supportPhone): ?>
                    <a href="tel:<?= htmlspecialchars(preg_replace('/\s/', '', $supportPhone)) ?>"
                        class="contact-card p-8 flex flex-col items-center text-center group no-underline">
                        <div
                            class="w-16 h-16 bg-blue-600 rounded-2xl flex items-center justify-center text-white text-2xl mb-5 group-hover:scale-110 transition">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <h3 class="text-lg font-black text-gray-900 mb-1">Call Us</h3>
                        <p class="text-blue-600 font-semibold text-sm"><?= htmlspecialchars($supportPhone) ?></p>
                        <p class="text-gray-400 text-xs mt-2 font-medium">Mon – Fri, 9am – 6pm</p>
                    </a>
                <?php else: ?>
                    <div class="contact-card p-8 flex flex-col items-center text-center">
                        <div
                            class="w-16 h-16 bg-blue-600 rounded-2xl flex items-center justify-center text-white text-2xl mb-5">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <h3 class="text-lg font-black text-gray-900 mb-1">Call Us</h3>
                        <p class="text-blue-600 font-semibold text-sm">See admin settings</p>
                        <p class="text-gray-400 text-xs mt-2 font-medium">Mon – Fri, 9am – 6pm</p>
                    </div>
                <?php endif; ?>

                <!-- Location -->
                <div class="contact-card p-8 flex flex-col items-center text-center">
                    <div
                        class="w-16 h-16 bg-emerald-600 rounded-2xl flex items-center justify-center text-white text-2xl mb-5 group-hover:scale-110 transition">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-1">Our Campus</h3>
                    <p class="text-emerald-600 font-semibold text-sm">
                        <?= $address ? htmlspecialchars($address) : 'Campus Location' ?></p>
                    <p class="text-gray-400 text-xs mt-2 font-medium">Visit us on campus</p>
                </div>

            </div>
        </div>
    </section>

    <!-- Form + FAQ -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 grid lg:grid-cols-2 gap-16 items-start">

            <!-- Contact Form -->
            <div class="form-card p-10 lg:p-12">
                <div class="mb-8">
                    <span class="text-orange-600 font-black uppercase tracking-widest text-xs block mb-2">Send a
                        Message</span>
                    <h2 class="text-3xl font-black text-gray-900">We'd love to hear <br>from <span
                            class="text-orange-600 italic">you.</span></h2>
                </div>

                <div id="formAlert" class="hidden mb-6 p-4 rounded-2xl text-sm font-semibold"></div>

                <form id="contactForm" class="space-y-5" novalidate>
                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="form-label">First Name</label>
                            <input type="text" id="first_name" name="first_name" class="form-field" placeholder="John"
                                required>
                        </div>
                        <div>
                            <label class="form-label">Last Name</label>
                            <input type="text" id="last_name" name="last_name" class="form-field" placeholder="Doe"
                                required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-field" placeholder="you@example.com"
                            required>
                    </div>

                    <div>
                        <label class="form-label">Phone (Optional)</label>
                        <input type="tel" id="phone" name="phone" class="form-field" placeholder="+233 XX XXX XXXX">
                    </div>

                    <div>
                        <label class="form-label">Subject</label>
                        <select id="subject" name="subject" class="form-field" required>
                            <option value="">Select a topic...</option>
                            <option value="General Inquiry">General Inquiry</option>
                            <option value="Support Request">Support Request</option>
                            <option value="Order Issue">Order Issue</option>
                            <option value="Vendor Partnership">Vendor Partnership</option>
                            <option value="Delivery Partner Inquiry">Delivery Partner Inquiry</option>
                            <option value="Billing & Payments">Billing &amp; Payments</option>
                            <option value="Feedback">Feedback</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Your Message</label>
                        <textarea id="message" name="message" rows="5" class="form-field resize-none"
                            placeholder="Tell us more about how we can help you..." required></textarea>
                    </div>

                    <button type="submit" class="btn-send" id="sendBtn">
                        <span id="sendBtnText"><i class="fas fa-paper-plane mr-2"></i>Send Message</span>
                        <span id="sendBtnSpinner" class="hidden items-center justify-center gap-3">
                            <span class="spinner"></span> Sending...
                        </span>
                    </button>
                </form>
            </div>

            <!-- FAQ -->
            <div class="pt-4">
                <span class="text-orange-600 font-black uppercase tracking-widest text-xs block mb-2">Quick
                    Answers</span>
                <h2 class="text-3xl font-black text-gray-900 mb-10">Frequently Asked <span
                        class="text-orange-600 italic">Questions</span></h2>

                <div class="space-y-0 divide-y divide-gray-100" id="faqList">
                    <?php
                    $faqs = [
                        ['How long does delivery take?', 'Most orders are delivered within 20–40 minutes depending on your location on campus and the vendor\'s preparation time. You\'ll get live status updates via the app.'],
                        ['Can I cancel or modify my order?', 'You can cancel your order within 2 minutes of placing it. Once a vendor starts preparing, cancellations are no longer possible. Contact us for edge cases.'],
                        ['How do I become a vendor partner?', 'Click "Register" on the homepage and select the Vendor role. After submitting your details, our team will review and approve your listing within 24 hours.'],
                        ['What payment methods are accepted?', 'We accept Mobile Money (MTN, Vodafone, AirtelTigo), debit/credit cards, and campus wallet credits. Cash on delivery is available at select locations.'],
                        ['How do I track my delivery?', 'Once your order is out for delivery, you\'ll see a live tracking screen in the app showing your rider\'s estimated arrival time and current status.'],
                        ['Is there a minimum order amount?', 'Yes — the minimum order amount is ' . htmlspecialchars($s['currency_symbol'] ?? '₵') . number_format($s['min_order'] ?? 10, 2) . '. This helps ensure vendors can prepare your order efficiently.'],
                        ['What is the delivery fee?', 'The standard delivery fee is ' . htmlspecialchars($s['currency_symbol'] ?? '₵') . number_format($s['delivery_fee'] ?? 5, 2) . ' per order. Free delivery may apply on orders above the threshold set by the admin.'],
                    ];
                    foreach ($faqs as $i => [$q, $a]):
                        ?>
                        <div class="faq-item py-6" data-faq="<?= $i ?>">
                            <button
                                class="faq-question w-full text-left flex items-center justify-between gap-4 focus:outline-none group"
                                onclick="toggleFaq(<?= $i ?>)">
                                <span
                                    class="text-base font-bold text-gray-900 group-hover:text-orange-600 transition"><?= htmlspecialchars($q) ?></span>
                                <span class="faq-icon text-orange-500 text-xl flex-shrink-0 font-black">+</span>
                            </button>
                            <div class="faq-answer pt-4">
                                <p class="text-gray-500 leading-relaxed text-sm"><?= htmlspecialchars($a) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($waNum): ?>
                    <!-- WhatsApp CTA -->
                    <div class="mt-10 bg-emerald-50 border border-emerald-100 rounded-3xl p-8 flex items-center gap-6">
                        <div
                            class="w-16 h-16 bg-emerald-500 rounded-2xl flex items-center justify-center text-white text-3xl flex-shrink-0 float">
                            <i class="fab fa-whatsapp"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-black text-gray-900 mb-1">Chat on WhatsApp</h4>
                            <p class="text-gray-500 text-sm mb-4">Get instant answers from our support team via WhatsApp.
                            </p>
                            <a href="<?= htmlspecialchars($waNum) ?>" target="_blank"
                                class="inline-flex items-center gap-2 bg-emerald-500 text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-emerald-600 transition">
                                <i class="fab fa-whatsapp"></i> Start Chat
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Social Links -->
                <div class="mt-8">
                    <p class="text-xs font-black uppercase tracking-widest text-gray-400 mb-4">Follow Us</p>
                    <div class="flex flex-wrap gap-3">
                        <?php if ($fbUrl && $fbUrl !== '#'): ?>
                            <a href="<?= htmlspecialchars($fbUrl) ?>" target="_blank"
                                class="social-pill bg-blue-50 text-blue-600 border-blue-100 hover:bg-blue-600 hover:text-white">
                                <i class="fab fa-facebook-f"></i> Facebook
                            </a>
                        <?php endif; ?>
                        <?php if ($twUrl && $twUrl !== '#'): ?>
                            <a href="<?= htmlspecialchars($twUrl) ?>" target="_blank"
                                class="social-pill bg-sky-50 text-sky-500 border-sky-100 hover:bg-sky-500 hover:text-white">
                                <i class="fab fa-twitter"></i> Twitter / X
                            </a>
                        <?php endif; ?>
                        <?php if ($igUrl && $igUrl !== '#'): ?>
                            <a href="<?= htmlspecialchars($igUrl) ?>" target="_blank"
                                class="social-pill bg-pink-50 text-pink-500 border-pink-100 hover:bg-pink-500 hover:text-white">
                                <i class="fab fa-instagram"></i> Instagram
                            </a>
                        <?php endif; ?>
                        <!-- Fallback if none set -->
                        <?php if ((!$fbUrl || $fbUrl === '#') && (!$twUrl || $twUrl === '#') && (!$igUrl || $igUrl === '#')): ?>
                            <p class="text-gray-400 text-sm italic">Social links will appear here once configured in
                                Settings.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- Toasts -->
    <div id="successToast" class="success-toast">
        <i class="fas fa-check-circle text-xl"></i>
        <span id="successToastMsg">Message sent successfully!</span>
    </div>
    <div id="errorToast" class="error-toast">
        <i class="fas fa-exclamation-circle text-xl"></i>
        <span id="errorToastMsg">Something went wrong. Please try again.</span>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Mobile menu
        document.getElementById('mobileMenuBtn').addEventListener('click', () => {
            document.getElementById('mobileMenu').classList.toggle('hidden');
        });

        // FAQ accordion
        function toggleFaq(index) {
            const item = document.querySelector(`[data-faq="${index}"]`);
            const isOpen = item.classList.contains('open');
            document.querySelectorAll('.faq-item').forEach(el => el.classList.remove('open'));
            if (!isOpen) item.classList.add('open');
        }

        // Toast helpers
        function showToast(id, msg) {
            const toast = document.getElementById(id);
            const msgEl = document.getElementById(id + 'Msg');
            if (msg) msgEl.textContent = msg;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 4500);
        }

        // AJAX Contact Form
        const form = document.getElementById('contactForm');
        const sendBtn = document.getElementById('sendBtn');
        const sendBtnText = document.getElementById('sendBtnText');
        const sendBtnSpinner = document.getElementById('sendBtnSpinner');

        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            // Simple validation
            const fields = ['first_name', 'last_name', 'email', 'subject', 'message'];
            let valid = true;
            fields.forEach(f => {
                const el = document.getElementById(f);
                if (!el.value.trim()) {
                    el.style.borderColor = '#ef4444';
                    el.style.background = '#fff5f5';
                    valid = false;
                } else {
                    el.style.borderColor = '';
                    el.style.background = '';
                }
            });

            const emailEl = document.getElementById('email');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value.trim())) {
                emailEl.style.borderColor = '#ef4444';
                valid = false;
            }

            if (!valid) {
                showToast('errorToast', 'Please fill in all required fields correctly.');
                return;
            }

            // Loading state
            sendBtn.disabled = true;
            sendBtnText.classList.add('hidden');
            sendBtnSpinner.classList.remove('hidden');
            sendBtnSpinner.classList.add('flex');

            const body = new FormData(form);

            try {
                const res = await fetch('process_contact.php', {
                    method: 'POST',
                    body: body
                });
                const data = await res.json();
                if (data.success) {
                    form.reset();
                    showToast('successToast', data.message || 'Your message was sent! We\'ll be in touch soon.');
                } else {
                    showToast('errorToast', data.message || 'Failed to send. Please try again.');
                }
            } catch (err) {
                showToast('errorToast', 'Network error. Please check your connection.');
            } finally {
                sendBtn.disabled = false;
                sendBtnText.classList.remove('hidden');
                sendBtnSpinner.classList.add('hidden');
                sendBtnSpinner.classList.remove('flex');
            }
        });

        // Reset field borders on input
        form.querySelectorAll('.form-field').forEach(el => {
            el.addEventListener('input', () => {
                el.style.borderColor = '';
                el.style.background = '';
            });
        });
    </script>

</body>

</html>