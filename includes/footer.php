<!-- Footer -->
<?php
if (function_exists('getSettings')) {
    $_footerSettings = getSettings();
} else {
    // Fallback if footer is loaded without functions.php
    $settingsFile = __DIR__ . '/../config/settings.json';
    $_footerSettings = file_exists($settingsFile) ? (json_decode(file_get_contents($settingsFile), true) ?? []) : [];
}
$_twUrl = !empty($_footerSettings['twitter_url']) ? $_footerSettings['twitter_url'] : '#';
$_igUrl = !empty($_footerSettings['instagram_url']) ? $_footerSettings['instagram_url'] : '#';
$_fbUrl = !empty($_footerSettings['facebook_url']) ? $_footerSettings['facebook_url'] : '#';
$_waNum = !empty($_footerSettings['whatsapp_number']) ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $_footerSettings['whatsapp_number']) : '#';
$_footerName = $_footerSettings['app_name'] ?? 'CampusDine';
?>
<footer class="bg-gray-900 pt-24 pb-12 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid md:grid-cols-4 gap-16 mb-20">
            <div>
                <div class="flex items-center gap-3 mb-8">
                    <img src="assets/img/logo.png" alt="Campus Dine" class="h-10 w-auto brightness-0 invert">
                    <span class="text-2xl font-black tracking-tight"><?= htmlspecialchars($_footerName) ?></span>
                </div>
                <p class="text-gray-400 leading-relaxed mb-8">Revolutionizing the university dining experience with
                    student-first logistics and premium local flavors.</p>
                <div class="flex gap-5">
                    <a href="<?= htmlspecialchars($_twUrl) ?>" target="<?= $_twUrl !== '#' ? '_blank' : '_self' ?>"
                        class="w-12 h-12 bg-white/5 rounded-2xl flex items-center justify-center hover:bg-orange-600 transition duration-300">
                        <i class="fab fa-twitter text-xl"></i>
                    </a>
                    <a href="<?= htmlspecialchars($_igUrl) ?>" target="<?= $_igUrl !== '#' ? '_blank' : '_self' ?>"
                        class="w-12 h-12 bg-white/5 rounded-2xl flex items-center justify-center hover:bg-orange-600 transition duration-300">
                        <i class="fab fa-instagram text-xl"></i>
                    </a>
                    <a href="<?= htmlspecialchars($_fbUrl) ?>" target="<?= $_fbUrl !== '#' ? '_blank' : '_self' ?>"
                        class="w-12 h-12 bg-white/5 rounded-2xl flex items-center justify-center hover:bg-orange-600 transition duration-300">
                        <i class="fab fa-facebook-f text-xl"></i>
                    </a>
                    <?php if ($_waNum !== '#'): ?>
                        <a href="<?= htmlspecialchars($_waNum) ?>" target="_blank"
                            class="w-12 h-12 bg-white/5 rounded-2xl flex items-center justify-center hover:bg-green-600 transition duration-300">
                            <i class="fab fa-whatsapp text-xl"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h5 class="text-lg font-black mb-8 uppercase tracking-widest text-orange-500">Company</h5>
                <ul class="space-y-4 text-gray-400 font-medium">
                    <li><a href="about.php" class="hover:text-white transition">Story & Mission</a></li>
                    <li><a href="contact.php" class="hover:text-white transition">Get in Touch</a></li>
                    <li><a href="download.php" class="hover:text-white transition">Download App</a></li>
                    <li><a href="privacy.php" class="hover:text-white transition">Privacy Policy</a></li>
                </ul>
            </div>
            <div>
                <h5 class="text-lg font-black mb-8 uppercase tracking-widest text-orange-500">Join Us</h5>
                <ul class="space-y-4 text-gray-400 font-medium">
                    <li><a href="signup.php?role=student" class="hover:text-white transition">As a Student</a></li>
                    <li><a href="signup.php?role=vendor" class="hover:text-white transition">As a Vendor</a></li>
                    <li><a href="signup.php?role=delivery" class="hover:text-white transition">As a Delivery
                            Partner</a></li>
                </ul>
            </div>
            <div>
                <h5 class="text-lg font-black mb-8 uppercase tracking-widest text-orange-500">Stay Updated</h5>
                <p class="text-gray-400 mb-6 text-sm italic">Join our student newsletter for exclusive campus
                    offers.</p>

                <!-- Newsletter Form -->
                <form id="newsletterForm" class="flex gap-3" onsubmit="return handleNewsletterSubmit(event)">
                    <input type="email" id="newsletterEmail" name="email" placeholder="Campus Email" required
                        class="flex-1 bg-white/5 border border-white/10 rounded-2xl px-5 py-3 outline-none focus:ring-2 focus:ring-orange-600 transition"
                        pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$" title="Please enter a valid email address">
                    <button type="submit" id="newsletterBtn"
                        class="bg-orange-600 text-white w-12 h-12 rounded-2xl flex items-center justify-center shadow-lg hover:bg-orange-700 transition disabled:opacity-50">
                        <i class="fas fa-paper-plane" id="newsletterIcon"></i>
                    </button>
                </form>

                <!-- Message Display -->
                <div id="newsletterMessage" class="mt-3 text-sm hidden"></div>
            </div>
        </div>
        <div class="pt-12 border-t border-white/5 flex flex-col md:flex-row justify-between items-center gap-6">
            <p class="text-gray-500 text-sm font-bold uppercase tracking-widest">&copy; <?php echo date('Y'); ?> Campus
                Dine Platform.
                All rights reserved.</p>
            <div class="flex gap-8 text-xs font-black uppercase tracking-widest text-gray-500">
                <a href="terms.php" class="hover:text-white transition">Terms of Service</a>
                <a href="#" class="hover:text-white transition">Cookies</a>
            </div>
        </div>
    </div>

    <script>
        function handleNewsletterSubmit(e) {
            e.preventDefault();

            const emailInput = document.getElementById('newsletterEmail');
            const submitBtn = document.getElementById('newsletterBtn');
            const icon = document.getElementById('newsletterIcon');
            const spinner = document.getElementById('newsletterSpinner');
            const messageDiv = document.getElementById('newsletterMessage');

            // Validate email
            const email = emailInput.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!emailRegex.test(email)) {
                showMessage('Please enter a valid email address', 'error');
                return false;
            }

            // Show loading state
            submitBtn.disabled = true;
            icon.classList.add('opacity-50');
            messageDiv.classList.add('hidden');

            // Send AJAX request
            fetch('process_newsletter.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'email=' + encodeURIComponent(email)
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage(data.message, 'success');
                        emailInput.value = '';
                    } else {
                        showMessage(data.message, 'error');
                    }
                })
                .catch(error => {
                    showMessage('An error occurred. Please try again.', 'error');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    icon.classList.remove('opacity-50');
                });

            return false;
        }

        function showMessage(message, type) {
            const messageDiv = document.getElementById('newsletterMessage');
            messageDiv.textContent = message;
            messageDiv.className = 'mt-3 text-sm ' + (type === 'success' ? 'newsletter-success' : 'newsletter-error');
            messageDiv.classList.remove('hidden');

            // Hide after 5 seconds
            setTimeout(() => {
                messageDiv.classList.add('hidden');
            }, 5000);
        }
    </script>
    <style>
        .newsletter-success {
            color: #22c55e;
        }

        .newsletter-error {
            color: #ef4444;
        }
    </style>
</footer>