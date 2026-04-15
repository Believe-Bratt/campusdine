<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Campus Dine Management</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .orange-gradient {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }

        .error-message {
            font-size: 0.75rem;
            color: #ef4444;
            margin-top: 0.25rem;
            display: none;
        }

        .input-error {
            border-color: #ef4444 !important;
        }

        .input-valid {
            border-color: #22c55e !important;
        }



        .captcha-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .captcha-code {
            font-family: monospace;
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 5px;
            padding: 8px 16px;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
            border-radius: 8px;
            user-select: none;
        }
    </style>
</head>

<body class="bg-mesh text-gray-900 min-h-screen flex flex-col">

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 w-full z-50 bg-white/70 backdrop-blur-xl border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex items-center gap-2">
                    <img src="assets/img/logo.png" alt="Campus Dine" class="h-10 w-auto">
                    <span class="text-2xl font-bold text-orange-600">Campus<span
                            class="text-gray-800">Dine</span></span>
                </a>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.php" class="font-medium text-gray-600 hover:text-orange-600 transition">Home</a>
                    <a href="about.php" class="font-medium text-gray-600 hover:text-orange-600 transition">About Us</a>
                    <a href="download.php"
                        class="font-medium text-gray-600 hover:text-orange-600 transition">Download</a>
                    <a href="contact.php" class="font-medium text-gray-600 hover:text-orange-600 transition">Contact</a>
                    <a href="login.php" class="font-bold text-gray-800 hover:text-orange-600 transition">Login</a>
                    <a href="signup.php"
                        class="orange-gradient text-white px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-0.5">Register</a>
                </div>
                <!-- Mobile button -->
                <button class="md:hidden text-gray-600">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </nav>

    <main class="flex-grow flex items-center justify-center py-20 px-4">

        <div class="max-w-md w-full">
            <!-- Logo -->
            <div class="text-center mb-10">
                <a href="index.php" class="inline-flex items-center gap-2 mb-4">
                    <img src="assets/img/logo.png" alt="Campus Dine" class="h-12 w-auto">
                    <span class="text-3xl font-bold text-orange-600">Campus<span
                            class="text-gray-800">Dine</span></span>
                </a>
                <h2 class="text-2xl font-bold text-gray-800">Management Login</h2>
                <p class="text-gray-500">Access your dashboard to manage orders and more.</p>
            </div>

            <div class="bg-white rounded-[2rem] shadow-xl border border-gray-100 p-8 md:p-10">
                <?php
                $role = htmlspecialchars($_GET['role'] ?? 'account');
                $roleLabel = $role === 'vendor' ? 'Vendor' : ($role === 'delivery' ? 'Delivery Partner' : 'Account');
                ?>
                <?php if (isset($_GET['pending']) && $_GET['pending'] == '1'): ?>
                    <div
                        class="bg-amber-50 text-amber-800 p-5 rounded-2xl mb-6 text-sm border border-amber-200 text-center">
                        <div class="text-2xl mb-2">⏳</div>
                        <p class="font-black text-base mb-1"><?= $roleLabel ?> Application Received!</p>
                        <p class="text-amber-700">Your account is <strong>pending admin approval</strong>. You'll be able to
                            log in once an administrator reviews and approves your application. Check your email for
                            updates.</p>
                    </div>
                <?php elseif (isset($_GET['signup']) && $_GET['signup'] === 'success'): ?>
                    <div
                        class="bg-green-50 text-green-700 p-4 rounded-xl mb-6 text-sm font-medium border border-green-100 text-center">
                        ✅ Registration successful! Please login.
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div
                        class="bg-red-50 text-red-700 p-4 rounded-xl mb-6 text-sm font-medium border border-red-100 text-center">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <form id="loginForm" action="process_login.php" method="POST">
                    <div class="mb-6">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Email Address</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" name="email" id="email" required placeholder="name@example.com"
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-12 pr-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                autocomplete="email">
                            <div class="error-message" id="emailError">Please enter a valid email address</div>
                        </div>
                    </div>

                    <div class="mb-6">
                        <div class="flex justify-between items-center mb-2">
                            <label class="text-sm font-bold text-gray-700">Password</label>
                            <a href="forgot_password.php"
                                class="text-xs font-bold text-orange-600 hover:underline">Forgot
                                Password?</a>
                        </div>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" name="password" id="password" required placeholder="••••••••"
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-12 pr-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                autocomplete="current-password">
                            <div class="error-message" id="passwordError">Password is required</div>
                        </div>
                    </div>

                    <!-- CAPTCHA - Show after 3 failed attempts -->
                    <div id="captchaField" class="mb-6" style="display: none;">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Security Verification</label>
                        <div class="captcha-container">
                            <div class="captcha-code" id="captchaCode">------</div>
                            <button type="button" id="refreshCaptcha" class="text-orange-600 hover:text-orange-700">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                        <input type="text" name="captcha" id="captcha" placeholder="Enter the code above"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                            autocomplete="off">
                        <div class="error-message" id="captchaError">Please enter the security code</div>
                    </div>

                    <button type="submit" id="submitBtn"
                        class="w-full orange-gradient text-white font-bold py-4 rounded-xl shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-1 mb-6 disabled:opacity-70 disabled:cursor-not-allowed">Login
                        to Dashboard</button>

                    <div class="text-center">
                        <p class="text-sm text-gray-500">Want to join us? <a href="signup.php"
                                class="text-orange-600 font-bold hover:underline">Register here</a></p>
                    </div>
                </form>
            </div>

            <p class="mt-8 text-center text-gray-400 text-sm mb-12">&copy; 2024 Campus Dine. Dedicated for Admins &
                Vendors.</p>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        $(document).ready(function () {
            // Generate random captcha code
            function generateCaptcha() {
                const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                let code = '';
                for (let i = 0; i < 6; i++) {
                    code += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                $('#captchaCode').text(code);
                return code;
            }

            let currentCaptcha = generateCaptcha();

            // Refresh captcha
            $('#refreshCaptcha').click(function () {
                currentCaptcha = generateCaptcha();
            });

            // Track failed attempts
            let failedAttempts = parseInt(localStorage.getItem('loginAttempts') || '0');
            let lockedUntil = localStorage.getItem('loginLockedUntil');

            // Check if still locked
            if (lockedUntil && new Date(lockedUntil) > new Date()) {
                const remainingTime = Math.ceil((new Date(lockedUntil) - new Date()) / 1000);
                disableLogin(remainingTime);
            } else {
                // Clear lock if expired
                localStorage.removeItem('loginLockedUntil');
                if (failedAttempts >= 3) {
                    $('#captchaField').show();
                }
            }

            function disableLogin(seconds) {
                const submitBtn = $('#submitBtn');
                submitBtn.prop('disabled', true);

                const countdown = setInterval(function () {
                    if (seconds <= 0) {
                        clearInterval(countdown);
                        submitBtn.prop('disabled', false);
                        submitBtn.text('Login to Dashboard');
                        localStorage.removeItem('loginLockedUntil');
                        $('#captchaField').show();
                    } else {
                        submitBtn.text(`Try again in ${seconds}s`);
                        seconds--;
                    }
                }, 1000);
            }

            // Real-time validation on blur
            $('#email').on('blur', function () {
                validateEmail();
            });

            $('#password').on('blur', function () {
                validatePassword();
            });

            $('#captcha').on('blur', function () {
                validateCaptcha();
            });

            // Form submission
            $('#loginForm').on('submit', function (e) {
                e.preventDefault();

                const isEmailValid = validateEmail();
                const isPasswordValid = validatePassword();

                let isCaptchaValid = true;
                if ($('#captchaField').is(':visible')) {
                    isCaptchaValid = validateCaptcha();
                }

                if (isEmailValid && isPasswordValid && isCaptchaValid) {
                    // Show loading state
                    const submitBtn = $('#submitBtn');
                    submitBtn.html('Logging in...');
                    submitBtn.prop('disabled', true);

                    // Submit form
                    $.ajax({
                        url: 'check_login_attempts.php',
                        type: 'POST',
                        data: { check: true },
                        success: function (response) {
                            if (response.locked) {
                                submitBtn.prop('disabled', false);
                                const errorDiv = $('<div class="bg-red-50 text-red-700 p-4 rounded-xl mb-6 text-sm font-medium border border-red-100 text-center">Too many failed attempts. Please try again later.</div>');
                                $('#loginForm').before(errorDiv);
                                disableLogin(response.lockedUntil);
                            } else {
                                // Continue with form submission
                                $('#loginForm')[0].submit();
                            }
                        },
                        error: function () {
                            // If check fails, proceed with submission anyway
                            $('#loginForm')[0].submit();
                        }
                    });
                }
            });

            // Validation functions
            function validateEmail() {
                const email = $('#email').val().trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                const isValid = emailRegex.test(email);
                toggleFieldStatus('email', 'emailError', isValid);
                return isValid;
            }

            function validatePassword() {
                const password = $('#password').val();
                const isValid = password.length > 0;
                toggleFieldStatus('password', 'passwordError', isValid);
                return isValid;
            }

            function validateCaptcha() {
                const captcha = $('#captcha').val().trim().toUpperCase();
                const isValid = captcha === currentCaptcha;

                const field = $('#captcha');
                const error = $('#captchaError');

                if (isValid) {
                    field.removeClass('input-error').addClass('input-valid');
                    error.hide();
                } else {
                    field.removeClass('input-valid').addClass('input-error');
                    error.show();
                }
                return isValid;
            }

            function toggleFieldStatus(fieldId, errorId, isValid) {
                const field = $('#' + fieldId);
                const error = $('#' + errorId);

                if (isValid) {
                    field.removeClass('input-error').addClass('input-valid');
                    error.hide();
                } else {
                    field.removeClass('input-valid').addClass('input-error');
                    error.show();
                }
            }
        });
    </script>

</body>

</html>