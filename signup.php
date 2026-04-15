<?php
session_start();
$signupSuccess = isset($_GET['signup']) && $_GET['signup'] === 'success';
$signupErrors = $_SESSION['signup_errors'] ?? [];
unset($_SESSION['signup_errors']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Campus Dine | Register Your Account</title>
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

        .role-card.active {
            border-color: #ea580c;
            background-color: #fffaf5;
        }

        .role-card.active .check-icon {
            display: block;
        }

        .password-strength {
            height: 4px;
            transition: all 0.3s ease;
        }

        .password-strength.weak {
            background-color: #ef4444;
        }

        .password-strength.medium {
            background-color: #f59e0b;
        }

        .password-strength.strong {
            background-color: #22c55e;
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

    <main class="flex-grow flex items-center justify-center py-12 px-4">
        <div class="max-w-2xl w-full">
            <div class="bg-white rounded-[2rem] shadow-xl overflow-hidden border border-gray-100">
                <div class="p-8 md:p-12">
                    <h2 class="text-3xl font-extrabold text-center mb-2">Create Account</h2>
                    <p class="text-gray-500 text-center mb-10">Choose your role and fill in the details below.</p>

                    <?php
                    // Display success message if redirected from successful signup
                    if ($signupSuccess) {
                        echo '<div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6">';
                        echo '<p class="text-sm text-green-600 text-center"><i class="fas fa-check-circle mr-2"></i>Account created successfully! Please login to continue.</p>';
                        echo '</div>';
                    }

                    // Display server-side errors
                    if (!empty($signupErrors)) {
                        echo '<div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6">';
                        echo '<ul class="list-disc list-inside text-sm text-red-600">';
                        foreach ($signupErrors as $error) {
                            echo '<li>' . htmlspecialchars($error) . '</li>';
                        }
                        echo '</ul>';
                        echo '</div>';
                    }
                    ?>

                    <form id="signupForm" action="process_signup.php" method="POST" enctype="multipart/form-data">
                        <!-- Role Selection -->
                        <div class="grid grid-cols-3 gap-4 mb-10">
                            <label
                                class="role-card relative border-2 border-gray-100 rounded-2xl p-4 text-center cursor-pointer transition active"
                                data-role="student">
                                <input type="radio" name="role" value="student" class="hidden" checked>
                                <div class="text-3xl mb-2 text-orange-600">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <p class="font-bold text-sm">Student</p>
                                <div class="check-icon hidden absolute top-2 right-2 text-orange-600">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </label>

                            <label
                                class="role-card relative border-2 border-gray-100 rounded-2xl p-4 text-center cursor-pointer transition"
                                data-role="vendor">
                                <input type="radio" name="role" value="vendor" class="hidden">
                                <div class="text-3xl mb-2 text-orange-600">
                                    <i class="fas fa-store"></i>
                                </div>
                                <p class="font-bold text-sm">Vendor</p>
                                <div class="check-icon hidden absolute top-2 right-2 text-orange-600">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </label>

                            <label
                                class="role-card relative border-2 border-gray-100 rounded-2xl p-4 text-center cursor-pointer transition"
                                data-role="delivery">
                                <input type="radio" name="role" value="delivery" class="hidden">
                                <div class="text-3xl mb-2 text-orange-600">
                                    <i class="fas fa-bicycle"></i>
                                </div>
                                <p class="font-bold text-sm">Delivery</p>
                                <div class="check-icon hidden absolute top-2 right-2 text-orange-600">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </label>
                        </div>

                        <!-- Common Fields -->
                        <div class="grid md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Full Name</label>
                                <input type="text" name="name" id="name" required
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                    placeholder="Enter your full name" minlength="2" maxlength="100">
                                <div class="error-message" id="nameError">Please enter a valid name (at least 2
                                    characters)</div>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Phone Number</label>
                                <input type="tel" name="phone" id="phone" required
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                    placeholder="e.g., +233501234567" pattern="[\+]?[0-9]{10,15}">
                                <div class="error-message" id="phoneError">Please enter a valid phone number</div>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Email Address</label>
                            <input type="email" name="email" id="email" required
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                placeholder="your.email@campus.edu">
                            <div class="error-message" id="emailError">Please enter a valid email address</div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Password</label>
                            <input type="password" name="password" id="password" required minlength="8"
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                placeholder="Minimum 8 characters">
                            <div class="password-strength w-full bg-gray-200 rounded-full mt-2 mb-1">
                                <div id="strengthBar" class="password-strength h-full rounded-full" style="width: 0%">
                                </div>
                            </div>
                            <div class="flex justify-between text-xs text-gray-500">
                                <span>Password strength:</span>
                                <span id="strengthText">Enter password</span>
                            </div>
                            <div class="error-message" id="passwordError">Password must be at least 8 characters with
                                letters and numbers</div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" required
                                class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                placeholder="Re-enter your password">
                            <div class="error-message" id="confirmPasswordError">Passwords do not match</div>
                        </div>

                        <!-- Vendor Specific -->
                        <div id="vendorFields" class="hidden space-y-6 mb-6 pt-6 border-t border-gray-100">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Business Name</label>
                                <input type="text" name="store_name" id="store_name"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                    placeholder="Enter your business name" minlength="2">
                                <div class="error-message" id="storeNameError">Please enter a valid business name (at
                                    least 2 characters)</div>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Business Location (Campus
                                    Area)</label>
                                <input type="text" name="address" id="address"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition"
                                    placeholder="e.g., Central Campus, Library Road">
                                <div class="error-message" id="addressError">Please enter your business location</div>
                            </div>
                        </div>

                        <!-- Delivery Specific -->
                        <div id="deliveryFields" class="hidden space-y-6 mb-6 pt-6 border-t border-gray-100">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">ID Verification (Upload School
                                    ID)</label>
                                <input type="file" name="id_verification" id="id_verification" accept="image/*,.pdf"
                                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-orange-500 outline-none transition file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100">
                                <div class="text-xs text-gray-500 mt-1">Accepted formats: JPG, PNG, PDF (max 5MB)</div>
                                <div class="error-message" id="idVerificationError">Please upload a valid ID document
                                </div>
                            </div>
                        </div>

                        <button type="submit" id="submitBtn"
                            class="w-full orange-gradient text-white font-bold py-4 rounded-xl shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-1 mb-6 disabled:opacity-70 disabled:cursor-not-allowed">Create
                            Account</button>

                        <p class="text-xs text-center text-gray-500">By signing up, you agree to our <a href="terms.php"
                                class="underline">Terms of Service</a> and <a href="privacy.php"
                                class="underline">Privacy
                                Policy</a>.</p>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        $(document).ready(function () {
            // Role card selection
            $('.role-card').click(function () {
                $('.role-card').removeClass('active');
                $(this).addClass('active');
                $(this).find('input').prop('checked', true);

                const role = $(this).data('role');
                if (role === 'vendor') {
                    $('#vendorFields').removeClass('hidden');
                    $('#deliveryFields').addClass('hidden');
                } else if (role === 'delivery') {
                    $('#vendorFields').addClass('hidden');
                    $('#deliveryFields').removeClass('hidden');
                } else {
                    $('#vendorFields').addClass('hidden');
                    $('#deliveryFields').addClass('hidden');
                }
            });

            // Password strength checker
            $('#password').on('input', function () {
                const password = $(this).val();
                const strengthBar = $('#strengthBar');
                const strengthText = $('#strengthText');

                let strength = 0;
                if (password.length >= 8) strength++;
                if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
                if (password.match(/[0-9]/)) strength++;
                if (password.match(/[^a-zA-Z0-9]/)) strength++;

                switch (strength) {
                    case 0:
                        strengthBar.css('width', '0%').removeClass('weak medium strong');
                        strengthText.text('Enter password');
                        break;
                    case 1:
                        strengthBar.css('width', '25%').removeClass('medium strong').addClass('weak');
                        strengthText.text('Weak').css('color', '#ef4444');
                        break;
                    case 2:
                        strengthBar.css('width', '50%').removeClass('weak strong').addClass('medium');
                        strengthText.text('Medium').css('color', '#f59e0b');
                        break;
                    case 3:
                        strengthBar.css('width', '75%').removeClass('weak medium').addClass('strong');
                        strengthText.text('Strong').css('color', '#22c55e');
                        break;
                    case 4:
                        strengthBar.css('width', '100%').removeClass('weak medium').addClass('strong');
                        strengthText.text('Very Strong').css('color', '#22c55e');
                        break;
                }
            });

            // Real-time validation on blur
            $('#name').on('blur', function () {
                validateName();
            });

            $('#email').on('blur', function () {
                validateEmail();
            });

            $('#phone').on('blur', function () {
                validatePhone();
            });

            $('#password').on('blur', function () {
                validatePassword();
            });

            $('#confirm_password').on('blur', function () {
                validateConfirmPassword();
            });

            $('#store_name').on('blur', function () {
                validateStoreName();
            });

            $('#address').on('blur', function () {
                validateAddress();
            });

            // Form submission
            $('#signupForm').on('submit', function (e) {
                e.preventDefault();

                // Validate all fields
                const isNameValid = validateName();
                const isEmailValid = validateEmail();
                const isPhoneValid = validatePhone();
                const isPasswordValid = validatePassword();
                const isConfirmValid = validateConfirmPassword();

                let isRoleValid = true;
                const role = $('input[name="role"]:checked').val();

                if (role === 'vendor') {
                    isRoleValid = validateStoreName() && validateAddress();
                } else if (role === 'delivery') {
                    isRoleValid = validateIdVerification();
                }

                if (isNameValid && isEmailValid && isPhoneValid && isPasswordValid && isConfirmValid && isRoleValid) {
                    // Show loading state
                    const submitBtn = $('#submitBtn');
                    submitBtn.html('Creating Account...');
                    submitBtn.prop('disabled', true);

                    // Submit form
                    this.submit();
                }
            });

            // Validation functions
            function validateName() {
                const name = $('#name').val().trim();
                const isValid = name.length >= 2 && /^[a-zA-Z\s'-]+$/.test(name);
                toggleFieldStatus('name', 'nameError', isValid);
                return isValid;
            }

            function validateEmail() {
                const email = $('#email').val().trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                const isValid = emailRegex.test(email);
                toggleFieldStatus('email', 'emailError', isValid);

                // Check email availability via AJAX
                if (isValid) {
                    $.ajax({
                        url: 'check_availability.php',
                        type: 'POST',
                        data: { email: email, type: 'email' },
                        success: function (response) {
                            if (response.available === false) {
                                $('#email').addClass('input-error').removeClass('input-valid');
                                $('#emailError').text('This email is already registered').show();
                            }
                        }
                    });
                }
                return isValid;
            }

            function validatePhone() {
                const phone = $('#phone').val().trim();
                const phoneRegex = /^[\+]?[0-9]{10,15}$/;
                const isValid = phoneRegex.test(phone.replace(/\s/g, ''));
                toggleFieldStatus('phone', 'phoneError', isValid);
                return isValid;
            }

            function validatePassword() {
                const password = $('#password').val();
                // At least 8 chars, must have letter and number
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

            function validateStoreName() {
                const storeName = $('#store_name').val().trim();
                const isValid = storeName.length >= 2;
                toggleFieldStatus('store_name', 'storeNameError', isValid);
                return isValid;
            }

            function validateAddress() {
                const address = $('#address').val().trim();
                const isValid = address.length > 0;
                toggleFieldStatus('address', 'addressError', isValid);
                return isValid;
            }

            function validateIdVerification() {
                const fileInput = $('#id_verification');
                const isValid = fileInput[0].files.length > 0;
                if (!isValid) {
                    fileInput.addClass('input-error');
                    $('#idVerificationError').show();
                } else {
                    fileInput.removeClass('input-error');
                    $('#idVerificationError').hide();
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

            // Check URL for pre-selected role
            const urlParams = new URLSearchParams(window.location.search);
            const roleParam = urlParams.get('role');
            if (roleParam) {
                $(`.role-card[data-role="${roleParam}"]`).click();
            }
        });
    </script>
</body>

</html>