<?php
require_once 'includes/functions.php';
enforceMaintenanceMode();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Campus Dine</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .orange-gradient {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-900">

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

    <!-- Hero Section -->
    <section class="py-20 bg-white border-b border-gray-100">
        <div class="max-w-4xl mx-auto px-4 text-center">
            <h1 class="text-5xl font-extrabold mb-6">Our <span class="text-orange-600">Mission</span></h1>
            <p class="text-xl text-gray-600 leading-relaxed">
                Campus Dine was founded with a simple goal: to make campus life easier and more delicious.
                We bridge the gap between students, local vendors, and campus dining halls,
                ensuring that fresh food is always just a few clicks away.
            </p>
        </div>
    </section>

    <!-- Content Sections -->
    <section class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-2 gap-16 items-center mb-20">
                <div>
                    <h2 class="text-3xl font-bold mb-6">How It All Started</h2>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Started by a degree student of Heritage Christian University, Campus Dine understood the
                        struggle of balancing
                        late-night study sessions with the need for quality food.
                        He saw a lack of reliable, fast delivery services that truly catered to the unique environment
                        of a university campus.
                    </p>
                    <p class="text-gray-600 leading-relaxed">
                        Today, we serve thousands of students daily, supporting local small businesses and creating job
                        opportunities for student delivery partners.
                    </p>
                </div>
                <div class="rounded-3xl overflow-hidden shadow-2xl">
                    <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&q=80&w=1000"
                        alt="Team working" class="w-full h-auto">
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-12">
                <div
                    class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-xl transition duration-300">
                    <div
                        class="w-16 h-16 bg-orange-100 text-orange-600 rounded-2xl flex items-center justify-center mb-6 text-2xl">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Integrity First</h3>
                    <p class="text-gray-600">We believe in transparent pricing and fair treatment of all our partners
                        and customers.</p>
                </div>
                <div
                    class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-xl transition duration-300">
                    <div
                        class="w-16 h-16 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mb-6 text-2xl">
                        <i class="fas fa-rocket"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Innovation</h3>
                    <p class="text-gray-600">Constantly improving our technology to make your ordering experience
                        seamless and faster.</p>
                </div>
                <div
                    class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100 hover:shadow-xl transition duration-300">
                    <div
                        class="w-16 h-16 bg-green-100 text-green-600 rounded-2xl flex items-center justify-center mb-6 text-2xl">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Community</h3>
                    <p class="text-gray-600">Every order supports a student and a local vendor, strengthening our campus
                        ecosystem.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 bg-gray-900 text-white overflow-hidden relative">
        <div class="max-w-4xl mx-auto px-4 text-center relative z-10">
            <h2 class="text-4xl font-bold mb-8">Ready to Join the Movement?</h2>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="signup.php"
                    class="orange-gradient text-white px-8 py-4 rounded-full font-bold text-lg shadow-xl transition transform hover:scale-105">Get
                    Started as a Student</a>
                <a href="signup.php?role=vendor"
                    class="bg-white text-gray-900 px-8 py-4 rounded-full font-bold text-lg transition transform hover:scale-105">Become
                    a Vendor</a>
            </div>
        </div>
        <div class="absolute top-0 right-0 w-64 h-64 bg-orange-600 opacity-10 rounded-full -mr-32 -mt-32 blur-3xl">
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

</body>

</html>