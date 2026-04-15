<?php
require_once 'includes/functions.php';
enforceMaintenanceMode();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service | Campus Dine</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-900 min-h-screen flex flex-col">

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

    <main class="flex-grow py-20 px-4">
        <div class="max-w-4xl mx-auto bg-white rounded-[2rem] shadow-sm border border-gray-100 p-8 md:p-16">
            <h1 class="text-4xl font-extrabold mb-10 text-center">Terms of <span class="text-orange-600">Service</span>
            </h1>

            <div class="prose prose-orange max-w-none text-gray-600 space-y-8">
                <section>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">1. Acceptance of Terms</h2>
                    <p>By accessing or using the Campus Dine platform, you agree to be bound by these Terms of Service.
                        If you do not agree to these terms, please do not use our services.</p>
                </section>

                <section>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">2. User Conduct</h2>
                    <p>You agree to use our platform only for lawful purposes and in accordance with these Terms. You
                        are responsible for maintaining the confidentiality of your account credentials.</p>
                </section>

                <section>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">3. Orders and Payments</h2>
                    <p>All orders placed through Campus Dine are subject to availability and acceptance by the vendor.
                        Prices are inclusive of applicable taxes but exclusive of delivery fees unless otherwise stated.
                    </p>
                </section>

                <section>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">4. Delivery and Pickup</h2>
                    <p>Delivery times provided are estimates only. We endeavor to ensure timely delivery but are not
                        liable for delays caused by factors outside our control, such as traffic or weather conditions.
                    </p>
                </section>

                <section>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">5. Limitation of Liability</h2>
                    <p>Campus Dine is not responsible for any indirect, incidental, or consequential damages arising
                        from your use of the platform or the quality of food provided by our vendors.</p>
                </section>

                <section class="pt-10 border-t border-gray-100">
                    <p class="text-sm">Last updated: May 2024. For any questions regarding these terms, please <a
                            href="contact.php" class="text-orange-600 font-bold hover:underline">contact us</a>.</p>
                </section>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

</body>

</html>