<?php
require_once 'includes/functions.php';
enforceMaintenanceMode();
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Dine | Fresh Food Delivered to Your Doorstep</title>
    <meta name="description"
        content="The ultimate food delivery app for students on campus. Fast, reliable, and delicious.">
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .glass-nav {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }

        .hero-gradient {
            background: linear-gradient(135deg, #fffcf9 0%, #ffffff 100%);
        }

        .premium-shadow {
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.1);
        }

        .orange-gradient {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .floating {
            animation: floating 3s ease-in-out infinite;
        }

        @keyframes floating {
            0% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-15px);
            }

            100% {
                transform: translateY(0px);
            }
        }
    </style>
</head>

<body class="text-gray-900 bg-white">

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 w-full z-50 glass-nav border-b border-gray-100">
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
    <section class="pt-32 pb-24 hero-gradient overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row items-center gap-12">
            <div class="lg:w-1/2 mb-12 lg:mb-0">
                <div
                    class="inline-flex items-center py-2 px-4 rounded-full bg-orange-100 text-orange-600 font-bold text-sm mb-8 animate-pulse">
                    <i class="fas fa-motorcycle mr-2"></i> Fast & Fresh Delivery
                </div>
                <h1 class="text-6xl md:text-8xl font-black leading-[1.1] mb-8 tracking-tight">
                    Premium Meals <br> <span class="text-orange-600 italic">Delivered</span> <br> To Campus.
                </h1>
                <p class="text-2xl text-gray-500 mb-12 max-w-xl leading-relaxed">
                    Elevate your campus experience with food from top-rated local venues, delivered with student-first
                    speed.
                </p>
                <div class="flex flex-wrap gap-5">
                    <a href="signup.php"
                        class="orange-gradient text-white px-10 py-5 rounded-3xl font-bold text-xl premium-shadow hover:scale-105 transition transform duration-300">Start
                        Your Order</a>
                    <a href="download.php"
                        class="bg-white border border-gray-100 text-gray-800 px-10 py-5 rounded-3xl font-bold text-xl hover:bg-gray-50 transition transform hover:scale-105 flex items-center gap-3 premium-shadow">
                        <i class="fab fa-apple text-2xl"></i> App Store
                    </a>
                </div>
                <div class="mt-16 flex items-center gap-6">
                    <div class="flex -space-x-4">
                        <img src="https://i.pravatar.cc/100?u=12"
                            class="h-14 w-14 rounded-full border-4 border-white object-cover">
                        <img src="https://i.pravatar.cc/100?u=22"
                            class="h-14 w-14 rounded-full border-4 border-white object-cover">
                        <img src="https://i.pravatar.cc/100?u=32"
                            class="h-14 w-14 rounded-full border-4 border-white object-cover">
                    </div>
                    <div>
                        <div class="flex text-yellow-500 text-sm mb-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i
                                class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="text-sm font-medium text-gray-500"><span class="text-gray-900 font-bold">4.9/5</span>
                            from over <span class="font-bold">2k students</span></p>
                    </div>
                </div>
            </div>
            <div class="lg:w-1/2 relative">
                <div class="relative z-10 floating">
                    <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&q=80&w=2070"
                        alt="Gourmet Food" class="rounded-[4rem] shadow-2xl border-[16px] border-white max-w-full">
                    <!-- Overlapping Stat -->
                    <div
                        class="absolute -bottom-10 -left-10 glass-card p-6 rounded-[2rem] premium-shadow hidden md:block">
                        <div class="flex items-center gap-4">
                            <div
                                class="w-12 h-12 bg-green-500 rounded-2xl flex items-center justify-center text-white text-xl">
                                <i class="fas fa-check"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-400 font-bold uppercase tracking-wider">Orders Delivered</p>
                                <p class="text-2xl font-black text-gray-800">15.4k+</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div
                    class="absolute -top-20 -right-20 w-80 h-80 bg-orange-200 rounded-full blur-[100px] opacity-40 -z-10 animate-pulse">
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="py-32 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-24">
                <h2 class="text-5xl font-black mb-6 uppercase tracking-tight">Simple. <span
                        class="text-orange-600">Smart.</span> Speed.</h2>
                <div class="w-24 h-2 orange-gradient mx-auto rounded-full mb-8"></div>
                <p class="text-gray-500 max-w-2xl mx-auto text-xl italic">Premium campus dining experience, distilled
                    into three easy steps.</p>
            </div>
            <div class="grid md:grid-cols-3 gap-16">
                <!-- Step 1 -->
                <div class="group text-center">
                    <div
                        class="relative w-full aspect-square mb-10 overflow-hidden rounded-[3rem] premium-shadow group-hover:-translate-y-4 transition duration-500">
                        <img src="https://images.unsplash.com/photo-1512428559087-560fa5ceab42?auto=format&fit=crop&q=80&w=1000"
                            class="w-full h-full object-cover">
                        <div
                            class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-500">
                            <span class="text-white text-4xl font-black uppercase">Start</span>
                        </div>
                    </div>
                    <div
                        class="inline-block w-14 h-14 orange-gradient text-white rounded-[1.5rem] font-black text-2xl flex items-center justify-center mb-8 shadow-lg shadow-orange-200">
                        1</div>
                    <h3 class="text-3xl font-black mb-5 tracking-tight group-hover:text-orange-600 transition">Seamless
                        Account</h3>
                    <p class="text-gray-400 text-lg leading-relaxed px-4">Register with your campus email and unlock the
                        full menu of your university.</p>
                </div>
                <!-- Step 2 -->
                <div class="group text-center">
                    <div
                        class="relative w-full aspect-square mb-10 overflow-hidden rounded-[3rem] premium-shadow group-hover:-translate-y-4 transition duration-500">
                        <img src="https://images.unsplash.com/photo-1551650975-87deedd944c3?auto=format&fit=crop&q=80&w=1000"
                            class="w-full h-full object-cover">
                        <div
                            class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-500">
                            <span class="text-white text-4xl font-black uppercase">App Link</span>
                        </div>
                    </div>
                    <div
                        class="inline-block w-14 h-14 orange-gradient text-white rounded-[1.5rem] font-black text-2xl flex items-center justify-center mb-8 shadow-lg shadow-orange-200">
                        2</div>
                    <h3 class="text-3xl font-black mb-5 tracking-tight group-hover:text-orange-600 transition">Get the
                        App</h3>
                    <p class="text-gray-400 text-lg leading-relaxed px-4">Our high-performance mobile app brings the
                        campus food court to your pocket.</p>
                </div>
                <!-- Step 3 -->
                <div class="group text-center">
                    <div
                        class="relative w-full aspect-square mb-10 overflow-hidden rounded-[3rem] premium-shadow group-hover:-translate-y-4 transition duration-500">
                        <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&q=80&w=1000"
                            class="w-full h-full object-cover">
                        <div
                            class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-500">
                            <span class="text-white text-4xl font-black uppercase">Order</span>
                        </div>
                    </div>
                    <div
                        class="inline-block w-14 h-14 orange-gradient text-white rounded-[1.5rem] font-black text-2xl flex items-center justify-center mb-8 shadow-lg shadow-orange-200">
                        3</div>
                    <h3 class="text-3xl font-black mb-5 tracking-tight group-hover:text-orange-600 transition">Instant
                        Joy</h3>
                    <p class="text-gray-400 text-lg leading-relaxed px-4">Order your hot meal and track it as it
                        traverses campus to your exact location.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section id="features" class="py-32 bg-gray-50 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row items-center gap-24">
                <div class="lg:w-1/2 relative group">
                    <img src="https://images.unsplash.com/photo-1526367790999-0150786686a2?auto=format&fit=crop&q=80&w=2071"
                        alt="App Quality"
                        class="rounded-[3rem] shadow-2xl relative z-10 w-full group-hover:scale-[1.02] transition duration-700">
                    <div
                        class="absolute -top-10 -left-10 w-40 h-40 bg-blue-600 rounded-full blur-[80px] opacity-20 group-hover:opacity-40 transition animate-pulse">
                    </div>
                    <div
                        class="absolute inset-0 border-[2px] border-orange-600 rounded-[3rem] translate-x-8 translate-y-8 -z-10 group-hover:translate-x-12 group-hover:translate-y-12 transition duration-700">
                    </div>
                </div>
                <div class="lg:w-1/2">
                    <span
                        class="text-orange-600 font-black uppercase tracking-widest text-sm mb-6 inline-block italic">Built
                        for Students</span>
                    <h2 class="text-5xl font-black mb-10 leading-tight">Superior Dine, <br><span
                            class="text-orange-600">Superior</span> Results.</h2>

                    <div class="space-y-12">
                        <div class="flex gap-8 group">
                            <div
                                class="flex-shrink-0 w-20 h-20 bg-white shadow-xl text-orange-600 rounded-[1.8rem] flex items-center justify-center text-3xl transition group-hover:bg-orange-600 group-hover:text-white group-hover:-rotate-12 duration-300">
                                <i class="fas fa-bolt"></i>
                            </div>
                            <div>
                                <h4 class="text-2xl font-black mb-3">Hyper-Fast Logistics</h4>
                                <p class="text-gray-400 text-lg leading-relaxed">Our proprietary campus routing
                                    algorithm ensures your food is hot when it hits your hand.</p>
                            </div>
                        </div>

                        <div class="flex gap-8 group">
                            <div
                                class="flex-shrink-0 w-20 h-20 bg-white shadow-xl text-blue-600 rounded-[1.8rem] flex items-center justify-center text-3xl transition group-hover:bg-blue-600 group-hover:text-white group-hover:rotate-12 duration-300">
                                <i class="fas fa-university"></i>
                            </div>
                            <div>
                                <h4 class="text-2xl font-black mb-3">Campus Integrated</h4>
                                <p class="text-gray-400 text-lg leading-relaxed">Deep integration with all university
                                    eateries, from major cafeterias to small coffee stalls.</p>
                            </div>
                        </div>

                        <div class="flex gap-8 group">
                            <div
                                class="flex-shrink-0 w-20 h-20 bg-white shadow-xl text-green-600 rounded-[1.8rem] flex items-center justify-center text-3xl transition group-hover:bg-green-600 group-hover:text-white group-hover:-rotate-12 duration-300">
                                <i class="fas fa-fingerprint"></i>
                            </div>
                            <div>
                                <h4 class="text-2xl font-black mb-3">Secure Transactions</h4>
                                <p class="text-gray-400 text-lg leading-relaxed">Encrypted payments and real-time
                                    verification keep your campus budget safe and secure.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Onboarding Part Sections -->
    <section id="onboarding" class="py-32 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-2 gap-12 text-white">
                <!-- Vendor -->
                <div
                    class="relative overflow-hidden group rounded-[4rem] p-16 bg-gray-900 transition duration-700 hover:scale-[1.03] premium-shadow">
                    <div class="relative z-10">
                        <span
                            class="text-orange-600 font-black uppercase text-sm mb-5 block italic tracking-widest">Partner
                            Opportunity</span>
                        <h3 class="text-5xl font-black mb-8 leading-tight">Expand Your <br>Culinary Reach.</h3>
                        <p class="text-gray-500 mb-12 max-w-sm text-xl italic">Convert every campus student into a
                            regular customer. Professional dashboard included.</p>
                        <a href="signup.php?role=vendor"
                            class="inline-flex items-center gap-4 orange-gradient text-white px-10 py-5 rounded-3xl font-bold text-xl hover:scale-105 transition">Start
                            Selling <i class="fas fa-arrow-right text-sm"></i></a>
                    </div>
                    <div class="absolute inset-0 bg-cover bg-center opacity-30 group-hover:scale-110 transition duration-1000"
                        style="background-image: url('https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&q=80&w=1000');">
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black to-transparent"></div>
                </div>

                <!-- Delivery -->
                <div
                    class="relative overflow-hidden group rounded-[4rem] p-16 bg-orange-600 transition duration-700 hover:scale-[1.03] premium-shadow">
                    <div class="relative z-10">
                        <span class="text-white font-black uppercase text-sm mb-5 block italic tracking-widest">Fleet
                            Opportunity</span>
                        <h3 class="text-5xl font-black mb-8 leading-tight text-white">Earn on the <br>Go.</h3>
                        <p class="text-orange-100 mb-12 max-w-sm text-xl italic">Flexible hours, high earnings, and a
                            great way to meet your campus network.</p>
                        <a href="signup.php?role=delivery"
                            class="inline-flex items-center gap-4 bg-white text-orange-600 px-10 py-5 rounded-3xl font-bold text-xl hover:scale-105 transition">Start
                            Riding <i class="fas fa-arrow-right text-sm"></i></a>
                    </div>
                    <div class="absolute inset-0 bg-cover bg-center opacity-30 group-hover:scale-110 transition duration-1000"
                        style="background-image: url('https://images.unsplash.com/photo-1582213706041-33758b293d48?auto=format&fit=crop&q=80&w=1000');">
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-t from-orange-800 to-transparent"></div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

</body>

</html>