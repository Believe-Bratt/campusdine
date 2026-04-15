<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Campus Dine</title>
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

        .success-message {
            font-size: 0.75rem;
            color: #22c55e;
            margin-top: 0.25rem;
            display: none;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen flex flex-col">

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
                    <a href="login.php" class="font-bold text-gray-800 hover:text-orange-600 transition">Login</a>
                    <a href="signup.php"
                        class="orange-gradient text-white px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-0.5">Register</a>
                </div>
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
                <h2 class="text-2xl font-bold text-gray-800">Reset Password</h2>
                <p class="text-gray-500">Enter your email to receive a password reset link.</p>
            </div>

            <div class="bg-white rounded-[2rem] shadow-xl border border-gray-100 p-8 md:p-10">
                <!-- Success Message -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="bg-green-50 text-green-700 p-4 rounded-xl mb-6 text-sm font-medium border border-green-100 text-center">
                        <?php if ($_GET['success'] === 'sent'): ?>
                            Password reset link sent! Check your email.
                        <?php elseif ($_GET['success'] === 'reset'): ?>
                            Password has been reset successfully! <a href="login.php" class="underline font-bold">Login now</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Error Message -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="bg-red-50 text-red-700 p-4 rounded-xl mb-6 text-sm font-medium border border-red-100 text-center">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Request Reset Form -->
                <?php if (!isset($_GET['token'])): ?>
                    <form id="forgotPasswordForm" action="process_forgot_password.php" method="POST">
                        <input type="hidden" name="action" value="request">
                        
                        <div class="mb-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Email Address</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                    <i class="fas fa-envelope"></i>
                                </span>
                                <input type="email" name="email" id="email" required placeholder="name@example.com"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-12 pr-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition">
                                <div class="error-message" id="emailError">Please enter a valid email address</div>
                            </div>
                        </div>

                        <button type="submit" id="submitBtn"
                            class="w-full orange-gradient text-white font-bold py-4 rounded-xl shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-1 mb-6 disabled:opacity-70 disabled:cursor-not-allowed">
                            Send Reset Link
                        </button>

                        <div class="text-center">
                            <p class="text-sm text-gray-500">Remember your password? <a href="login.php"
                                    class="text-orange-600 font-bold hover:underline">Login here</a></p>
                        </div>
                    </form>
                <?php else: ?>
                    <!-- Reset Password Form -->
                    <form id="resetPasswordForm" action="process_forgot_password.php" method="POST">
                        <input type="hidden" name="action" value="reset">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                        
                        <div class="mb-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">New Password</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" name="password" id="password" required placeholder="••••••••" minlength="8"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-12 pr-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition">
                                <div class="error-message" id="passwordError">Password must be at least 8 characters with letters and numbers</div>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Confirm Password</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" name="confirm_password" id="confirm_password" required placeholder="••••••••"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-12 pr-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition">
                                <div class="error-message" id="confirmPasswordError">Passwords do not match</div>
                            </div>
                        </div>

                        <button type="submit" id="submitBtn"
                            class="w-full orange-gradient text-white font-bold py-4 rounded-xl shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-1 mb-6 disabled:opacity-70 disabled:cursor-not-allowed">
                            Reset Password
                        </button>

                        <div class="text-center">
                            <p class="text-sm text-gray-500">Need a new reset link? <a href="forgot_password.php"
                                    class="text-orange-600 font-bold hover:underline">Request again</a></p>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <p class="mt-8 text-center text-gray-400 text-sm mb-12">&copy; 2024 Campus Dine Platform.</p>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        $(document).ready(function() {
            // Forgot Password Form
            $('#forgotPasswordForm').on('submit', function(e) {
                e.preventDefault();
                
                const isEmailValid = validateEmail();
                
                if (isEmailValid) {
                    const submitBtn = $('#submitBtn');
                    submitBtn.html('<span class="loading-spinner"></span> Sending...');
                    submitBtn.prop('disabled', true);
                    this.submit();
                }
            });

            // Reset Password Form
            $('#resetPasswordForm').on('submit', function(e) {
                e.preventDefault();
                
                const isPasswordValid = validatePassword();
                const isConfirmValid = validateConfirmPassword();
                
                if (isPasswordValid && isConfirmValid) {
                    const submitBtn = $('#submitBtn');
                    submitBtn.html('<span class="loading-spinner"></span> Resetting...');
                    submitBtn.prop('disabled', true);
                    this.submit();
                }
            });

            // Real-time validation
            $('#email').on('blur', function() {
                validateEmail();
            });

            $('#password').on('blur', function() {
                validatePassword();
            });

            $('#confirm_password').on('blur', function() {
                validateConfirmPassword();
            });

            // Password strength for reset form
            $('#password').on('input', function() {
                validatePassword();
            });

            function validateEmail() {
                const email = $('#email').val().trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                const isValid = emailRegex.test(email);
                toggleFieldStatus('email', 'emailError', isValid);
                return isValid;
            }

            function validatePassword() {
                const password = $('#password').val();
                const isValid = password.length >= 8 && /[a-zA-Z]/.test(password) && /[0-9]/.test(password);
                toggleFieldStatus('password', 'passwordError', isValid);
                return isValid;
            }

            function validateConfirmPassword() {
                const password = $('#password').val();
                const confirmPassword = $('#confirm_password').val();
                const isValid = confirmPassword.length > 0 && password === confirmPassword;
                toggleFieldStatus('confirm_password', 'confirmPasswordError', isValid);
                return isValid;
            }

            function toggleFieldStatus(fieldId, errorId, isValid) {
                const field = $('#' + fieldId);
                const error = $('#' + errorId);
                
                if (field.length === 0) return true;
                
                if (isValid) {
                    field.removeClass('input-error').addClass('input-valid');
                    error.hide();
                } else {
                    field.removeClass('input-valid').addClass('input-error');
                    error.show();
                }
                return isValid;
            }
        });
    </script>
</body>

</html>
