-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 01, 2026 at 02:04 PM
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
-- Database: `trusted_midman`
--

-- --------------------------------------------------------

--
-- Table structure for table `disputes`
--

CREATE TABLE `disputes` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `raised_by` int(11) NOT NULL,
  `reason` text NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'open',
  `resolution` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `earnings`
--

CREATE TABLE `earnings` (
  `id` int(11) NOT NULL,
  `midman_id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `released_at` timestamp NULL DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_reference` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `earnings`
--

INSERT INTO `earnings` (`id`, `midman_id`, `transaction_id`, `amount`, `status`, `released_at`, `payment_method`, `transaction_reference`, `created_at`) VALUES
(1, 6, 1, 2.50, 'paid', NULL, NULL, NULL, '2026-02-19 16:03:50'),
(2, 6, 2, 5.00, 'pending', NULL, NULL, NULL, '2026-02-19 16:15:30');

-- --------------------------------------------------------

--
-- Table structure for table `group_chats`
--

CREATE TABLE `group_chats` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `group_chats`
--

INSERT INTO `group_chats` (`id`, `transaction_id`, `created_at`, `is_active`) VALUES
(1, 3, '2026-02-19 16:39:44', 1),
(2, 4, '2026-02-19 17:49:08', 1);

-- --------------------------------------------------------

--
-- Table structure for table `group_chat_participants`
--

CREATE TABLE `group_chat_participants` (
  `id` int(11) NOT NULL,
  `group_chat_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `group_chat_participants`
--

INSERT INTO `group_chat_participants` (`id`, `group_chat_id`, `user_id`, `joined_at`) VALUES
(1, 2, 4, '2026-02-19 17:49:08'),
(2, 2, 5, '2026-02-19 17:49:08'),
(3, 2, 6, '2026-02-19 17:49:08');

-- --------------------------------------------------------

--
-- Table structure for table `midman_applications`
--

CREATE TABLE `midman_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `experience` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `midman_applications`
--

INSERT INTO `midman_applications` (`id`, `user_id`, `reason`, `experience`, `status`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(1, 4, 'asd', 'asd', 'pending', NULL, NULL, '2026-02-19 15:58:43'),
(2, 6, 'I want to help facilitate secure transactions', 'I have experience with online transactions', 'approved', 1, NULL, '2026-02-19 15:59:58');

-- --------------------------------------------------------

--
-- Table structure for table `midman_ratings`
--

CREATE TABLE `midman_ratings` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `midman_id` int(11) NOT NULL,
  `rater_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `midman_ratings`
--

INSERT INTO `midman_ratings` (`id`, `transaction_id`, `midman_id`, `rater_id`, `rating`, `review`, `created_at`) VALUES
(1, 4, 6, 5, 5, '', '2026-02-19 18:01:14');

-- --------------------------------------------------------

--
-- Table structure for table `popular_games`
--

CREATE TABLE `popular_games` (
  `id` int(11) NOT NULL,
  `game_name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `popular_games`
--

INSERT INTO `popular_games` (`id`, `game_name`, `icon`, `is_active`, `sort_order`) VALUES
(1, 'League of Legends', NULL, 1, 1),
(2, 'Valorant', NULL, 1, 2),
(3, 'Mobile Legends', NULL, 1, 3),
(4, 'PUBG Mobile', NULL, 1, 4),
(5, 'Call of Duty Mobile', NULL, 1, 5),
(6, 'Genshin Impact', NULL, 1, 6),
(7, 'Dota 2', NULL, 1, 7),
(8, 'CS:GO', NULL, 1, 8),
(9, 'Fortnite', NULL, 1, 9),
(10, 'Apex Legends', NULL, 1, 10),
(11, 'Roblox', NULL, 1, 11),
(12, 'Minecraft', NULL, 1, 12),
(13, 'FIFA Mobile', NULL, 1, 13),
(14, 'Wild Rift', NULL, 1, 14),
(15, 'Free Fire', NULL, 1, 15);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `game_name` varchar(100) DEFAULT NULL,
  `item_type` enum('account','currency','item','service') DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `account_level` int(11) DEFAULT NULL,
  `account_rank` varchar(50) DEFAULT NULL,
  `server_region` varchar(50) DEFAULT NULL,
  `characters` text DEFAULT NULL,
  `rare_items` text DEFAULT NULL,
  `skins` text DEFAULT NULL,
  `achievements` text DEFAULT NULL,
  `account_age` varchar(50) DEFAULT NULL,
  `verification_method` varchar(100) DEFAULT NULL,
  `delivery_time` varchar(50) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `featured` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `title`, `description`, `price`, `category`, `game_name`, `item_type`, `image_path`, `status`, `created_at`, `account_level`, `account_rank`, `server_region`, `characters`, `rare_items`, `skins`, `achievements`, `account_age`, `verification_method`, `delivery_time`, `views`, `featured`) VALUES
(1, 5, 'Test Product 1', 'This is a test product for the system', 100.00, 'Electronics', NULL, NULL, '', 'sold', '2026-02-19 15:36:41', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(2, 5, 'Second Test Item', 'Another product to test', 50.00, 'Books', NULL, NULL, '', 'sold', '2026-02-19 15:36:59', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(3, 5, 'Sakin', '123', 4287.00, 'gaming', 'Valorant', 'item', '', 'sold', '2026-02-19 16:38:21', NULL, '', '123', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(4, 5, '123', '123', 123123.00, 'gaming', 'Valorant', 'item', '', 'sold', '2026-02-19 17:48:46', 123, '123', '123', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(5, 5, '123', '123', 123.00, 'gaming', 'Valorant', 'currency', '', 'available', '2026-02-19 18:04:11', 123, '123', '123', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Stand-in structure for view `product_stats`
-- (See below for the actual view)
--
CREATE TABLE `product_stats` (
`game_name` varchar(100)
,`total_products` bigint(21)
,`avg_price` decimal(14,6)
,`min_price` decimal(10,2)
,`max_price` decimal(10,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `rater_id` int(11) NOT NULL,
  `rated_user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` varchar(50) DEFAULT 'text',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `updated_at`) VALUES
(1, 'service_fee_percentage', '5', 'number', '2026-02-19 18:12:56'),
(2, 'min_payout_amount', '50', 'number', '2026-02-19 18:12:56'),
(3, 'site_name', 'Trusted Midman', 'text', '2026-02-19 18:12:56'),
(4, 'admin_email', 'admin@trustedmidman.com', 'email', '2026-02-19 18:12:56'),
(5, 'max_dispute_days', '14', 'number', '2026-02-19 18:12:56'),
(6, 'enable_notifications', '1', 'boolean', '2026-02-19 18:12:56'),
(7, 'maintenance_mode', '0', 'boolean', '2026-02-19 18:12:56');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `midman_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `service_fee` decimal(10,2) DEFAULT 0.00,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_released_at` timestamp NULL DEFAULT NULL,
  `delivery_proof` varchar(255) DEFAULT NULL,
  `completion_notes` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `product_id`, `buyer_id`, `seller_id`, `midman_id`, `amount`, `service_fee`, `payment_method`, `payment_proof`, `payment_released_at`, `delivery_proof`, `completion_notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 4, 5, 6, 50.00, 2.50, NULL, NULL, NULL, NULL, NULL, 'completed', '2026-02-19 16:03:50', '2026-02-19 16:06:11'),
(2, 1, 4, 5, 6, 100.00, 5.00, NULL, NULL, NULL, NULL, NULL, 'pending', '2026-02-19 16:15:30', '2026-02-19 16:15:30'),
(3, 3, 4, 5, 6, 4287.00, 214.35, NULL, NULL, NULL, NULL, NULL, 'completed', '2026-02-19 16:38:50', '2026-02-19 16:44:13'),
(4, 4, 4, 5, 6, 123123.00, 6156.15, NULL, NULL, NULL, NULL, NULL, 'completed', '2026-02-19 17:49:08', '2026-02-19 17:50:26');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(20) DEFAULT 'buyer',
  `is_verified` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `rating` decimal(3,2) DEFAULT 0.00,
  `total_ratings` int(11) DEFAULT 0,
  `is_active` tinyint(4) DEFAULT 1,
  `midman_rating` decimal(3,2) DEFAULT 0.00,
  `total_midman_ratings` int(11) DEFAULT 0,
  `verification_document` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `join_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `role`, `is_verified`, `created_at`, `rating`, `total_ratings`, `is_active`, `midman_rating`, `total_midman_ratings`, `verification_document`, `bio`, `join_date`) VALUES
(1, 'admin', 'admin@trustedmidman.com', 'admin123', 'Administrator', NULL, 'admin', 0, '2026-02-17 13:10:30', 0.00, 0, 1, 0.00, 0, NULL, NULL, '2026-02-19 18:12:55'),
(2, '123', 'justinescalera042@gmail.com', 'polopomaedam90', 'justin escalera', '09107950639', 'buyer', 0, '2026-02-17 13:42:34', 0.00, 0, 1, 0.00, 0, NULL, NULL, '2026-02-19 18:12:55'),
(3, 'wangbo', '123@gmail.com', '123', 'gago', '123123123', 'seller', 0, '2026-02-17 13:50:19', 0.00, 0, 1, 0.00, 0, NULL, NULL, '2026-02-19 18:12:55'),
(4, 'testbuyer', 'buyer@test.com', 'password123', 'Test Buyer', '1234567890', 'buyer', 0, '2026-02-19 15:32:19', 0.00, 0, 1, 0.00, 0, NULL, NULL, '2026-02-19 18:12:55'),
(5, 'testseller', 'seller@test.com', 'password123', 'Test Seller', '0987654321', 'seller', 0, '2026-02-19 15:33:14', 0.00, 0, 1, 0.00, 0, NULL, NULL, '2026-02-19 18:12:55'),
(6, 'testmidman', 'testmidman@gmail.com', 'password123', 'Juss', '123123123123', 'midman', 1, '2026-02-19 15:59:21', 0.00, 0, 1, 5.00, 1, NULL, NULL, '2026-02-19 18:12:55');

-- --------------------------------------------------------

--
-- Table structure for table `verification_requests`
--

CREATE TABLE `verification_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `id_type` varchar(50) DEFAULT NULL,
  `id_file` varchar(255) NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure for view `product_stats`
--
DROP TABLE IF EXISTS `product_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `product_stats`  AS SELECT `products`.`game_name` AS `game_name`, count(0) AS `total_products`, avg(`products`.`price`) AS `avg_price`, min(`products`.`price`) AS `min_price`, max(`products`.`price`) AS `max_price` FROM `products` WHERE `products`.`status` = 'available' GROUP BY `products`.`game_name` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `disputes`
--
ALTER TABLE `disputes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `earnings`
--
ALTER TABLE `earnings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `group_chats`
--
ALTER TABLE `group_chats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaction_id` (`transaction_id`);

--
-- Indexes for table `group_chat_participants`
--
ALTER TABLE `group_chat_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_participant` (`group_chat_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `midman_applications`
--
ALTER TABLE `midman_applications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `midman_ratings`
--
ALTER TABLE `midman_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_rating` (`transaction_id`,`rater_id`),
  ADD KEY `midman_id` (`midman_id`),
  ADD KEY `rater_id` (`rater_id`);

--
-- Indexes for table `popular_games`
--
ALTER TABLE `popular_games`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `game_name` (`game_name`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_game` (`game_name`),
  ADD KEY `idx_products_item_type` (`item_type`),
  ADD KEY `idx_products_price` (`price`),
  ADD KEY `idx_products_status` (`status`),
  ADD KEY `idx_products_seller` (`seller_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transactions_status` (`status`),
  ADD KEY `idx_transactions_buyer` (`buyer_id`),
  ADD KEY `idx_transactions_seller` (`seller_id`),
  ADD KEY `idx_transactions_midman` (`midman_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_rating` (`rating`);

--
-- Indexes for table `verification_requests`
--
ALTER TABLE `verification_requests`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `disputes`
--
ALTER TABLE `disputes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `earnings`
--
ALTER TABLE `earnings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `group_chats`
--
ALTER TABLE `group_chats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `group_chat_participants`
--
ALTER TABLE `group_chat_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `midman_applications`
--
ALTER TABLE `midman_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `midman_ratings`
--
ALTER TABLE `midman_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `popular_games`
--
ALTER TABLE `popular_games`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `verification_requests`
--
ALTER TABLE `verification_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `group_chats`
--
ALTER TABLE `group_chats`
  ADD CONSTRAINT `group_chats_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `group_chat_participants`
--
ALTER TABLE `group_chat_participants`
  ADD CONSTRAINT `group_chat_participants_ibfk_1` FOREIGN KEY (`group_chat_id`) REFERENCES `group_chats` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `group_chat_participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `midman_ratings`
--
ALTER TABLE `midman_ratings`
  ADD CONSTRAINT `midman_ratings_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `midman_ratings_ibfk_2` FOREIGN KEY (`midman_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `midman_ratings_ibfk_3` FOREIGN KEY (`rater_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

DELIMITER $$
--
-- Events
--
CREATE DEFINER=`root`@`localhost` EVENT `clean_old_notifications` ON SCHEDULE EVERY 7 DAY STARTS '2026-02-20 02:12:56' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
    DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
