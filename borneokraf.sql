-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 05:53 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `borneokraf`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `audit_id` int(11) NOT NULL,
  `admin_user_id` int(11) NOT NULL,
  `action_type` enum('product_price_changed','product_stock_changed','order_status_changed','product_created','product_updated','product_deleted','category_changed') NOT NULL,
  `entity_type` varchar(30) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cart_status` enum('active','converted','abandoned') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(80) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Pua Kumbu', 'Traditional Sarawak woven textiles.', '2026-12-11 06:47:28'),
(2, 'Beadwork', 'Handmade bead accessories.', '2026-12-11 06:47:28'),
(3, 'Wood Carving', 'Handcrafted wooden decorations.', '2026-12-11 06:47:28'),
(4, 'Pottery', 'Handmade pottery and ceramics.', '2026-12-11 06:47:28');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `delivery_name` varchar(100) NOT NULL,
  `delivery_contact` varchar(13) NOT NULL,
  `delivery_address` varchar(200) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `delivery_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` enum('pending_payment','confirmed','processing','completed','cancelled','failed') NOT NULL DEFAULT 'pending_payment',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name_snapshot` varchar(100) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `description` varchar(1000) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image_path` varchar(255) DEFAULT NULL,
  `availability` enum('available','unavailable') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `stock`, `image_path`, `availability`, `created_at`, `updated_at`) VALUES
(1, 1, 'Pua Kumbu Table Runner', 'Traditional Sarawak-inspired woven table runner with beautiful patterns.', 189.90, 12, 'uploads/products/pua-kumbu-runner.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(2, 1, 'Pua Kumbu Cushion Cover', 'Decorative cushion cover featuring traditional Pua Kumbu-inspired designs.', 89.00, 20, 'uploads/products/pua-kumbu-cushion.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(3, 1, 'Pua Kumbu Wall Hanging', 'Handcrafted textile wall decoration inspired by traditional Iban patterns.', 250.00, 5, 'uploads/products/pua-kumbu-wall.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(4, 1, 'Pua Kumbu Coin Pouch', 'Small handmade fabric pouch suitable for storing coins and small accessories.', 35.00, 30, 'uploads/products/pua-kumbu-pouch.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(5, 1, 'Pua Kumbu Notebook Sleeve', 'Protective notebook sleeve featuring traditional-inspired textile patterns.', 65.00, 8, 'uploads/products/pua-kumbu-sleeve.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(6, 2, 'Traditional Beaded Necklace', 'Handmade decorative necklace featuring colourful traditional beadwork.', 75.00, 15, 'uploads/products/beaded-necklace.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(7, 2, 'Beaded Bracelet', 'Lightweight handmade bracelet decorated with colourful beads.', 25.00, 40, 'uploads/products/beaded-bracelet.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(8, 2, 'Beaded Earrings', 'Beautiful handcrafted earrings featuring detailed bead patterns.', 32.00, 18, 'uploads/products/beaded-earrings.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(9, 2, 'Beaded Keychain', 'Small handcrafted bead keychain suitable as a souvenir or gift.', 18.00, 50, 'uploads/products/beaded-keychain.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(10, 2, 'Beaded Phone Strap', 'Decorative phone strap made with colourful handmade beads.', 28.00, 22, 'uploads/products/beaded-phone-strap.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(11, 3, 'Sarawak Motif Wooden Plaque', 'Decorative wooden plaque featuring traditional Sarawak-inspired carvings.', 120.00, 7, 'uploads/products/wooden-plaque.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(12, 3, 'Hand-Carved Wooden Bowl', 'Small decorative wooden bowl with a smooth handcrafted finish.', 95.00, 10, 'uploads/products/wooden-bowl.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(13, 3, 'Wooden Orangutan Figurine', 'Decorative wooden figurine inspired by Sarawak wildlife.', 55.00, 14, 'uploads/products/orangutan-figurine.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(14, 3, 'Wooden Key Holder', 'Handcrafted wooden wall key holder with a simple decorative design.', 48.00, 0, 'uploads/products/wooden-key-holder.jpg', 'unavailable', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(15, 3, 'Carved Wooden Coaster Set', 'Set of four wooden coasters decorated with carved patterns.', 42.00, 25, 'uploads/products/wooden-coasters.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(16, 4, 'Handmade Ceramic Mug', 'Handmade ceramic mug suitable for everyday drinks.', 45.00, 16, 'uploads/products/ceramic-mug.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(17, 4, 'Traditional Pattern Pottery Vase', 'Decorative pottery vase featuring traditional-inspired patterns.', 135.00, 6, 'uploads/products/pottery-vase.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(18, 4, 'Mini Ceramic Bowl', 'Small handmade ceramic bowl suitable for serving or decoration.', 30.00, 24, 'uploads/products/mini-ceramic-bowl.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(19, 4, 'Clay Incense Holder', 'Handmade clay incense holder with a simple decorative finish.', 22.00, 11, 'uploads/products/clay-incense-holder.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07'),
(20, 4, 'Decorative Pottery Plate', 'Decorative ceramic plate featuring local craft-inspired patterns.', 80.00, 9, 'uploads/products/pottery-plate.jpg', 'available', '2026-12-11 06:54:07', '2026-12-11 06:54:07');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(30) NOT NULL,
  `description` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES
(1, 'Customer', 'Can browse products, manage cart and place orders.'),
(2, 'Admin', 'Can manage the entire website, users, products and reports.'),
(3, 'Staff', 'Can manage products, stock and customer orders.');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `transaction_reference` varchar(50) NOT NULL,
  `payment_method` enum('demo_card','online_banking','cash_on_delivery') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_status` enum('pending','successful','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `contact_number` varchar(13) NOT NULL,
  `delivery_address` varchar(200) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `account_status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `full_name`, `email`, `contact_number`, `delivery_address`, `password_hash`, `account_status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Aminah Binti Ali', 'aminah@gmail.com', '0128765432', 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan, Sarawak', '$2y$10$AIAn9.evGuNzA0lvy/kE5.9kU3PeqGqFynkoxtsyjsSjTk55ezpsa', 'active', '2026-12-11 07:05:02', '2026-12-17 16:42:29'),
(2, 1, 'Daniel Anak James', 'daniel@gmail.com', '0134567890', 'Kampung Buntal, 93050 Kuching, Sarawak', '$2y$10$pGUd9ewuf1bib5YZXS3OFOAR.xa.jcfL3wWvmeoHmA7U7n8hdAQsm', 'active', '2026-12-11 07:06:18', '2026-12-17 16:42:30'),
(3, 1, 'Sarah Binti Abdullah', 'sarah@gmail.com', '0145678901', 'Jalan Datuk Ajibah Abol, 93400 Kuching, Sarawak', '$2y$10$Py81CsNNy3kRjtMwzhA5/e9WADUvXaFS1q31yc1qwQObaK5V9k1e2', 'active', '2026-12-11 07:06:18', '2026-12-17 16:42:30'),
(4, 2, 'BorneoKraf Administrator', 'admin@borneokraf.com', '0167890123', 'Universiti Malaysia Sarawak, 94300 Kota Samarahan, Sarawak', '$2y$10$U4OL0p2sfDD2r3f0X5zvR.VMkIEwflCqcQub990AaGjA/e/t.PPai', 'active', '2026-12-11 07:06:18', '2026-12-17 16:14:19'),
(5, 3, 'Michael Anak Robert', 'michael@gmail.com', '0178901234', 'Jalan Matang, 93050 Kuching, Sarawak', '$2y$10$nx62wlCpvdbvetWNb4jqOOJjdKH0T69AoGaL86CLlMg67cb2sCltK', 'active', '2026-12-11 07:06:18', '2026-12-17 16:42:30'),
(6, 1, 'Felicia', 'felicia@gmail.com', '0111111111', 'sarawak 98000', '$2y$10$.9DJ5bijs5V0rrOr4DpywutU2Bnp/OCiZzboHSOzehOSymV3Hxb3m', 'active', '2026-12-17 16:24:47', '2026-12-17 16:24:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `idx_audit_admin_date` (`admin_user_id`,`created_at`),
  ADD KEY `idx_audit_entity` (`entity_type`,`entity_id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `idx_carts_user_status` (`user_id`,`cart_status`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD UNIQUE KEY `uq_cart_product` (`cart_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_orders_status_date` (`order_status`,`created_at`),
  ADD KEY `idx_orders_user_date` (`user_id`,`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `uq_product_category_name` (`category_id`,`product_name`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD UNIQUE KEY `transaction_reference` (`transaction_reference`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_transactions_status_date` (`payment_status`,`transaction_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `audit_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
