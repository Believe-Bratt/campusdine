-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 27, 2026 at 06:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `campusdine`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'Admin Login', 'Admin logged in: admin@campusdine.com', '::1', '2026-03-24 14:16:19'),
(2, 1, 'Send Notification', 'Topic: students, Title: Suprise', '::1', '2026-03-24 14:18:01'),
(3, 4, 'Vendor Login', 'Vendor logged in: akos@gmail.com', '::1', '2026-03-24 14:31:07'),
(4, 1, 'Admin Logout', 'Admin logged out: Admin User', '::1', '2026-03-24 14:38:16'),
(5, 4, 'Vendor Logout', 'Vendor logged out: Aunty Akos', '::1', '2026-03-24 14:54:03'),
(6, 3, 'Vendor Login', 'Vendor logged in: evoppong36@gmail.com', '::1', '2026-03-24 22:56:52'),
(7, 3, 'Order Status Change', 'Changed order #3 to preparing', '::1', '2026-03-24 22:57:16'),
(8, 3, 'Order Status Change', 'Changed order #3 to ready', '::1', '2026-03-24 22:57:38'),
(9, 3, 'Assign Delivery Partner', 'Assigned delivery partner \'Kwame\' to order #3', '::1', '2026-03-24 22:57:57'),
(10, 1, 'Admin Login', 'Admin logged in: admin@campusdine.com', '::1', '2026-03-26 14:10:14'),
(11, 1, 'Update App Download Settings', 'Updated app download settings', '::1', '2026-03-26 16:44:55'),
(12, 1, 'Update App Download Settings', 'Updated app download settings', '::1', '2026-03-26 16:59:40'),
(13, 1, 'Update App Download Settings', 'Updated app download settings', '::1', '2026-03-26 17:01:03'),
(14, 1, 'Admin Login', 'Admin logged in: admin@campusdine.com', '::1', '2026-03-26 18:10:25'),
(15, 1, 'Update App Download Settings', 'Updated app download settings', '::1', '2026-03-26 18:10:57'),
(16, 1, 'Update App Download Settings', 'Updated app download settings', '::1', '2026-03-26 18:13:33'),
(17, 1, 'Admin Logout', 'Admin logged out: Admin User', '::1', '2026-03-26 18:13:49'),
(18, 1, 'Admin Login', 'Admin logged in: admin@campusdine.com', '::1', '2026-03-26 22:31:32'),
(19, 1, 'Admin Logout', 'Admin logged out: Admin User', '::1', '2026-03-26 22:32:19'),
(20, 3, 'Vendor Login', 'Vendor logged in: evoppong36@gmail.com', '::1', '2026-03-26 22:33:01'),
(21, 3, 'Vendor Login', 'Vendor logged in: evoppong36@gmail.com', '::1', '2026-03-26 22:45:01'),
(22, 1, 'Admin Login', 'Admin logged in: admin@campusdine.com', '::1', '2026-03-27 08:08:42'),
(23, 1, 'Admin Login', 'Admin logged in: admin@campusdine.com', '::1', '2026-03-27 08:23:07'),
(24, 1, 'Update Newsletter', 'Updated newsletter ID: 5', '::1', '2026-03-27 08:23:31'),
(25, 1, 'Update Newsletter', 'Updated newsletter ID: 4', '::1', '2026-03-27 08:23:42'),
(26, 1, 'Admin Logout', 'Admin logged out: Admin User', '::1', '2026-03-27 08:42:41'),
(27, 3, 'Vendor Login', 'Vendor logged in: evoppong36@gmail.com', '::1', '2026-03-27 09:41:27');

-- --------------------------------------------------------

--
-- Table structure for table `app_downloads`
--

CREATE TABLE `app_downloads` (
  `id` int(11) NOT NULL,
  `version` varchar(20) NOT NULL DEFAULT '1.0.0',
  `apk_file` varchar(255) DEFAULT NULL,
  `preview_image` varchar(255) DEFAULT NULL,
  `app_name` varchar(100) NOT NULL DEFAULT 'CampusDine',
  `tagline` varchar(255) NOT NULL DEFAULT 'Your Campus Food Delivery Platform',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `app_downloads`
--

INSERT INTO `app_downloads` (`id`, `version`, `apk_file`, `preview_image`, `app_name`, `tagline`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, '1.0.0', 'assets/apk/campusdine_1.0.0_69c5774b054c6.apk.gz', 'assets/img/app/app_preview_69c565fc22f67.png', 'CampusDine', 'Your Campus Food Delivery Platform', '', 1, '2026-03-26 16:17:49', '2026-03-26 18:13:33');

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `vendor_id`, `name`, `image`, `status`, `created_at`) VALUES
(1, 1, 'Meal', NULL, 1, '2026-01-27 19:06:45'),
(2, 1, 'Breakfast', NULL, 1, '2026-01-27 19:07:01');

-- --------------------------------------------------------

--
-- Table structure for table `deliveries`
--

CREATE TABLE `deliveries` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `delivery_partner_id` int(11) NOT NULL,
  `pickup_time` datetime DEFAULT NULL,
  `delivery_time` datetime DEFAULT NULL,
  `status` enum('assigned','picked_up','delivered','cancelled') NOT NULL DEFAULT 'assigned',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `points_awarded` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deliveries`
--

INSERT INTO `deliveries` (`id`, `order_id`, `delivery_partner_id`, `pickup_time`, `delivery_time`, `status`, `created_at`, `points_awarded`) VALUES
(1, 1, 7, '2026-03-20 15:53:11', '2026-03-20 15:54:11', 'delivered', '2026-03-20 14:12:34', 0),
(2, 2, 7, '2026-03-20 22:05:38', '2026-03-20 22:06:06', 'delivered', '2026-03-20 22:01:26', 0),
(3, 3, 7, '2026-03-24 23:01:51', '2026-03-24 23:05:15', 'delivered', '2026-03-24 22:57:57', 1);

-- --------------------------------------------------------

--
-- Table structure for table `delivery_points`
--

CREATE TABLE `delivery_points` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_points`
--

INSERT INTO `delivery_points` (`id`, `user_id`, `order_id`, `points`, `created_at`) VALUES
(1, 7, 3, 10, '2026-03-24 23:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `newsletters`
--

CREATE TABLE `newsletters` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsletters`
--

INSERT INTO `newsletters` (`id`, `title`, `content`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 'New Update', 'new update is available. Try to update your app', 'assets/img/newsletters/news_6978e31707bc2.png', 'active', '2026-01-27 16:08:55', '2026-01-27 19:21:21'),
(2, 'Welcome to Campus Dine 🍽️ — Food Made Easy on Campus', 'Hi there 👋,\r\n\r\nWelcome to Campus Dine 🎉\r\nYour new go-to app for food and provisions right here on campus.\r\n\r\nWith Campus Dine, you can:\r\n🍔 Discover nearby campus vendors\r\n🛒 Order meals and provisions easily\r\n🛵 Get fast campus delivery\r\n🔔 Receive real-time order updates\r\n\r\nNo stress. No long walks. Just good food.\r\n\r\nStart exploring vendors today and enjoy campus life the easy way.\r\n\r\nHungry already? 😄\r\nCampus Dine Team', 'assets/img/newsletters/news_6979192dcd5b6.png', 'active', '2026-01-27 19:59:41', '2026-01-27 19:59:41'),
(3, '🚴‍♂️ Earn on Campus — Become a Campus Dine Delivery Partner', 'Hey 👋,\r\n\r\nLooking for a flexible way to earn money on campus?\r\nCampus Dine is now onboarding student delivery partners 🛵💸\r\n\r\nWhy join?\r\n✅ Earn per delivery\r\n✅ Flexible hours — go online anytime\r\n✅ Short campus distances\r\n✅ No long-term commitment\r\n\r\nAll you need is:\r\n• A bicycle, motorbike, or just your feet 🚶\r\n• A smartphone\r\n• Willingness to deliver within campus\r\n\r\nWhether you’re free between lectures or on weekends, this is an easy way to make extra cash.\r\n\r\n👉 Open the Campus Dine app and apply as a Delivery Partner today.\r\n\r\nEarn smart. Stay on campus. Move at your own pace.\r\n\r\nCheers,\r\nCampus Dine Team', 'assets/img/newsletters/news_69791d20f3653.png', 'active', '2026-01-27 20:16:33', '2026-01-27 20:16:33'),
(4, 'Newsletter Subscription - believebrat@gmail.com', 'Email: believebrat@gmail.com (Registered User: Believe Brat)', NULL, 'inactive', '2026-03-26 18:28:39', '2026-03-27 08:23:42'),
(5, 'Newsletter Subscription - believebrat@gmail.com', 'Email: believebrat@gmail.com (Registered User: Believe Brat)', NULL, 'inactive', '2026-03-26 18:41:21', '2026-03-27 08:23:31');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `type` enum('order','system','promo') NOT NULL DEFAULT 'system',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `type`, `created_at`) VALUES
(1, 2, 'Happy new day', 'Enjoy your day', 1, 'system', '2026-01-27 18:26:41'),
(2, 3, 'Happy new day', 'Enjoy your day', 1, 'system', '2026-01-27 18:26:41'),
(3, 1, 'Happy new day', 'Enjoy your day', 0, 'system', '2026-01-27 18:26:41'),
(4, 2, 'Order Placed', 'Your order #1 has been placed successfully.', 1, 'order', '2026-03-20 13:11:05'),
(5, 2, 'Order Placed', 'Your order #2 has been placed successfully.', 1, 'order', '2026-03-20 21:42:44'),
(6, 2, 'Suprise', 'Hello student, Refere a student to win a coupone', 1, 'system', '2026-03-24 14:18:01'),
(7, 2, 'Order #3 - Confirmed', 'Your order #3 has been placed successfully!', 1, 'order', '2026-03-24 22:35:46'),
(8, 3, 'Order #3 - New_order', 'You have a new order #3!', 1, 'order', '2026-03-24 22:35:48'),
(9, 2, 'Order Being Prepared', 'Your order #3 is now being prepared!', 1, 'order', '2026-03-24 22:57:16'),
(10, 2, 'Order Ready for Pickup', 'Your order #3 is ready! A delivery partner will pick it up soon.', 1, 'order', '2026-03-24 22:57:38'),
(11, 7, 'New Delivery Assignment', 'You have been assigned to deliver order #3!', 0, 'order', '2026-03-24 22:57:57'),
(12, 2, 'Rider Assigned', 'A rider has been assigned to pick up your order #3!', 1, 'order', '2026-03-24 22:57:59'),
(13, 2, 'Delivery Update - Order #3', 'Delivery picked_up for order #3', 1, '', '2026-03-24 23:01:51'),
(14, 2, 'Delivery Update - Order #3', 'Delivery delivered for order #3', 1, '', '2026-03-24 23:04:57'),
(15, 2, 'Order #3 - Delivered', 'Your order has been delivered! Enjoy your meal!', 1, 'order', '2026-03-24 23:05:15');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `delivery_partner_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `delivery_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `commission_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','preparing','ready','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `payment_method` enum('cash','online') NOT NULL DEFAULT 'cash',
  `payment_status` enum('pending','completed','failed') NOT NULL DEFAULT 'pending',
  `delivery_address` text NOT NULL,
  `delivery_lat` decimal(10,8) DEFAULT NULL,
  `delivery_lng` decimal(11,8) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `vendor_id`, `delivery_partner_id`, `total_amount`, `delivery_fee`, `commission_amount`, `status`, `payment_method`, `payment_status`, `delivery_address`, `delivery_lat`, `delivery_lng`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 7, 30.50, 5.00, 0.00, 'delivered', 'cash', 'pending', 'Default Address', NULL, NULL, '', '2026-03-20 13:11:05', '2026-03-20 15:54:11'),
(2, 2, 1, 7, 81.50, 5.00, 0.00, 'delivered', 'cash', 'pending', 'Default Address', NULL, NULL, '', '2026-03-20 21:42:44', '2026-03-20 22:06:05'),
(3, 2, 1, 7, 55.00, 5.00, 0.00, 'delivered', 'cash', 'pending', 'Default Address', NULL, NULL, '', '2026-03-24 22:35:46', '2026-03-24 23:04:57');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `total`) VALUES
(1, 1, 1, 1, 25.50, 25.50),
(2, 2, 1, 3, 25.50, 76.50),
(3, 3, 2, 2, 25.00, 50.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `vendor_id`, `category_id`, `name`, `description`, `price`, `image`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Jollof Rice Special', 'Delicious  Jollof Rice with Chicken and Plantain', 25.50, 'assets/img/products/prod_1774044914.jpg', 1, '2026-01-27 18:58:46', '2026-03-20 22:15:14'),
(2, 1, 1, 'Banku and Okro', 'special treats', 25.00, 'assets/img/products/prod_1774044836.jpg', 1, '2026-02-06 19:23:23', '2026-03-20 22:13:56'),
(3, 2, NULL, 'Sobolo', 'special sobolo', 10.00, 'assets/img/products/prod_1774362982.jpg', 1, '2026-03-24 14:36:22', '2026-03-24 14:36:22');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `delivery_partner_id` int(11) DEFAULT NULL,
  `order_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','vendor','delivery','admin') NOT NULL DEFAULT 'student',
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `image` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `fcm_token` text DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expire` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `role`, `status`, `image`, `address`, `latitude`, `longitude`, `fcm_token`, `reset_token`, `reset_token_expire`, `created_at`, `updated_at`) VALUES
(1, 'Admin User', 'admin@campusdine.com', '1234567890', '$2y$10$y/Boxx.S.gYFFheqjqgQKupJubjr1.7vmXPFpL/fImpUEKneSaSMe', 'admin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2023-01-01 00:00:00', '2026-03-01 19:10:06'),
(2, 'Believe Brat', 'believebrat@gmail.com', '0558092525', '$2y$10$y/Boxx.S.gYFFheqjqgQKupJubjr1.7vmXPFpL/fImpUEKneSaSMe', 'student', 'active', NULL, NULL, NULL, NULL, NULL, 'f39e4271d954d906d4ae33645b8d94198d933da6184430f58d57a11521382d85', '2026-03-27 10:39:29', '2026-01-27 18:05:34', '2026-03-27 09:39:29'),
(3, 'Evans Oppong Adu', 'evoppong36@gmail.com', '0558092526', '$2y$10$yNXAUG6GfGzJLuwyr4/9QezNG2Z.gl1OGfsT5/wEAC5ioZs07IwpO', 'vendor', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-27 18:06:10', '2026-01-27 18:06:10'),
(4, 'Aunty Akos', 'akos@gmail.com', '0554361245', '$2y$10$aFby.iXttHrBcLFEjMv2u.QOUxC8XDKRhuPYhyYpyiKfIj/5U6pnK', 'vendor', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-02-06 15:33:26', '2026-02-06 15:33:26'),
(7, 'Kwame', 'kwame@gmail.com', '0558092527', '$2y$10$JmBSg4uzKiKKCVNWCg7QH.I74g9CNKy1t7XrCwD/lJ9R6v1Poo3q6', 'delivery', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-01 19:11:39', '2026-03-01 19:11:39');

-- --------------------------------------------------------

--
-- Table structure for table `vendors`
--

CREATE TABLE `vendors` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `store_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `address` text NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 0,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','approved','suspended') NOT NULL DEFAULT 'pending',
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 10.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors`
--

INSERT INTO `vendors` (`id`, `user_id`, `store_name`, `description`, `address`, `latitude`, `longitude`, `is_open`, `min_order_amount`, `rating`, `status`, `commission_rate`, `created_at`, `updated_at`) VALUES
(1, 3, 'Promptopacs', 'Best in local Dish', 'Heritage entrance, Green pub', 5.71575000, 0.29822490, 1, 0.00, 4.00, 'approved', 10.00, '2026-01-27 18:58:45', '2026-03-27 09:43:27'),
(2, 4, 'Aunty Akos\'s Store', NULL, 'Update Address', NULL, NULL, 1, 0.00, 0.00, 'approved', 10.00, '2026-02-06 15:33:26', '2026-03-24 14:32:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `app_downloads`
--
ALTER TABLE `app_downloads`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cart_id` (`cart_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vendor_id` (`vendor_id`);

--
-- Indexes for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `delivery_partner_id` (`delivery_partner_id`);

--
-- Indexes for table `delivery_points`
--
ALTER TABLE `delivery_points`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_order` (`order_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vendor_id` (`vendor_id`);

--
-- Indexes for table `newsletters`
--
ALTER TABLE `newsletters`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `delivery_partner_id` (`delivery_partner_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `app_downloads`
--
ALTER TABLE `app_downloads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `delivery_points`
--
ALTER TABLE `delivery_points`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `newsletters`
--
ALTER TABLE `newsletters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `deliveries_ibfk_2` FOREIGN KEY (`delivery_partner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`delivery_partner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vendors`
--
ALTER TABLE `vendors`
  ADD CONSTRAINT `vendors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
