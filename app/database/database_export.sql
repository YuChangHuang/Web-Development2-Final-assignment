-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: mysql:3306
-- Generation Time: 2026-01-18 22:47:37
-- Server version: 12.0.2-MariaDB-ubu2404
-- PHP Version: 8.3.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ride_lab`
--
CREATE DATABASE IF NOT EXISTS `ride_lab` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ride_lab`;

-- --------------------------------------------------------

--
-- Table structure for table `bikes`
--

CREATE TABLE `bikes` (
  `id` int(11) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `model` varchar(100) NOT NULL,
  `year` int(11) DEFAULT NULL,
  `frame_size` varchar(20) DEFAULT NULL,
  `stack_mm` int(11) DEFAULT NULL,
  `reach_mm` int(11) DEFAULT NULL,
  `head_tube_angle` decimal(4,1) DEFAULT NULL,
  `seat_tube_angle` decimal(4,1) DEFAULT NULL,
  `chainstay_length_mm` int(11) DEFAULT NULL,
  `wheelbase_mm` int(11) DEFAULT NULL,
  `front_center_mm` int(11) DEFAULT NULL,
  `bb_drop_mm` int(11) DEFAULT NULL,
  `trail_mm` decimal(5,1) DEFAULT NULL,
  `fork_offset_mm` int(11) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bikes`
--

INSERT INTO `bikes` (`id`, `brand`, `model`, `year`, `frame_size`, `stack_mm`, `reach_mm`, `head_tube_angle`, `seat_tube_angle`, `chainstay_length_mm`, `wheelbase_mm`, `front_center_mm`, `bb_drop_mm`, `trail_mm`, `fork_offset_mm`, `image_url`, `created_at`) VALUES
(1, 'Trek', 'Domane SL 7', 2025, '56', 598, 384, 71.2, 73.0, 420, 1005, 585, 70, 60.0, 50, 'https://images.bike24.com/i/mb/93/f5/34/197216026754-trek-domane-sl-7-black-1863475.jpg', '2026-01-15 17:23:26'),
(2, 'Specialized', 'Tarmac SL8', 2025, '56', 565, 395, 73.0, 73.5, 410, 995, 585, 68, 58.0, 47, 'https://2wielerspecialist.nl/cdn/shop/files/94925-12_TARMAC-SL8-PRO-UDI2-CARB-METWHTSIL_HERO.jpg?v=1723110454&width=1445', '2026-01-15 17:23:26'),
(3, 'Cannondale', 'SuperSix EVO', 2025, '56', 570, 390, 72.5, 73.2, 408, 998, 590, 69, 59.0, 48, 'https://velodroom.nl/wp-content/uploads/2025/01/artPic_public_L_3845342.jpg', '2026-01-15 17:23:26'),
(4, 'Giant', 'TCR Advanced Pro', 2025, 'M', 560, 388, 73.0, 73.5, 405, 992, 587, 68, 58.0, 47, 'https://www.meulenreek.nl/wp-content/uploads/2024/08/artPic_public_L_3636588.jpg', '2026-01-15 17:23:26'),
(5, 'Canyon', 'Aeroad CF SLX', 2025, 'M', 555, 395, 72.8, 73.0, 410, 995, 585, 67, 57.0, 47, 'https://d2yn9m4p3q9iyv.cloudfront.net/canyon/2025/aeroad-cf-slx-7-di2-r4/thumbs/1000/67ed8.webp', '2026-01-15 17:23:26'),
(6, 'Pinarello', 'Dogma F', 2025, '53', 575, 385, 72.3, 73.0, 410, 1000, 590, 70, 60.0, 50, 'https://thecyclehub.com/wp-content/uploads/PInarello-Dogma-F.jpg', '2026-01-15 17:23:26'),
(7, 'Cervelo', 'R5', 2025, '56', 565, 392, 73.0, 73.5, 408, 995, 587, 68, 58.0, 47, 'https://bike-room.com/cdn/shop/files/1750710825166-Screenshot_2025-06-23_223052.png?v=1750710831', '2026-01-15 17:23:26'),
(8, 'Scott', 'Addict RC', 2025, 'M', 562, 390, 72.8, 73.2, 407, 993, 586, 69, 59.0, 48, 'https://rabbitcycling.nl/wp-content/uploads/2025/10/artPic_public_L_4182270.jpg', '2026-01-15 17:23:26'),
(9, 'BMC', 'Teammachine SLR', 2025, '56', 568, 393, 72.5, 73.0, 409, 997, 588, 69, 59.0, 48, 'https://bmc-switzerland.com/cdn/shop/files/bmc-2026-teammachine-slr-four-road-bike-black-1_fc1b72d8-cea7-45f0-9ff1-76174589271f.jpg?v=1761662243', '2026-01-15 17:23:26'),
(10, 'Orbea', 'Orca Aero', 2025, 'M', 560, 391, 72.7, 73.3, 406, 991, 585, 68, 58.0, 47, 'https://vansprint.nl/media/d8/38/ea/1742048640/Orbea-Orca-Aero-M20i-Replica-2025-Rennrad-Carbon-Di2-Lotto-Dstny.webp?ts=1742054794', '2026-01-15 17:23:26'),
(11, 'Bianchi', 'Oltre XR4', 2025, '55', 572, 387, 72.4, 73.1, 411, 999, 588, 70, 60.0, 50, 'https://www.vanderlindealmere.nl/wp-content/uploads/2020/01/VDL_Blog_Header_Bianchi-Oltre-xr4-cv-disc-DI2.jpg', '2026-01-15 17:23:26'),
(12, 'Colnago', 'V4Rs', 2025, '52', 580, 382, 72.0, 72.8, 412, 1002, 590, 71, 61.0, 51, 'https://cdn.bluenotion.nl/b2dfc95c6d8edb568fe8bd8b23fb42af9832d6b3cb765b8359a4d7e55a141178.jpg', '2026-01-15 17:23:26');

-- --------------------------------------------------------

--
-- Table structure for table `body_measurements`
--

CREATE TABLE `body_measurements` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `height_cm` decimal(5,2) NOT NULL,
  `inseam_cm` decimal(5,2) NOT NULL,
  `arm_span_cm` decimal(5,2) NOT NULL,
  `shoulder_width_cm` decimal(5,2) NOT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `body_measurements`
--

INSERT INTO `body_measurements` (`id`, `user_id`, `height_cm`, `inseam_cm`, `arm_span_cm`, `shoulder_width_cm`, `weight_kg`, `created_at`, `updated_at`) VALUES
(1, 1, 188.00, 82.00, 175.00, 42.00, 65.00, '2026-01-15 17:23:26', '2026-01-18 21:39:47');

-- --------------------------------------------------------

--
-- Table structure for table `my_bikes`
--

CREATE TABLE `my_bikes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `bike_id` int(11) DEFAULT NULL,
  `nickname` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `my_bikes`
--

INSERT INTO `my_bikes` (`id`, `user_id`, `bike_id`, `nickname`, `notes`, `image_url`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 'My Giant TCR Pro', 'Great for long rides', '/uploads/bikes/bike_696d508700ed07.03865308.jpeg', '2026-01-15 17:23:26', '2026-01-18 21:28:39'),
(4, 1, 11, 'My Bianchi', NULL, NULL, '2026-01-18 21:30:11', '2026-01-18 21:30:11');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `created_at`) VALUES
(1, 'demo_user', 'demo@ridelab.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-01-15 17:23:26');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bikes`
--
ALTER TABLE `bikes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `body_measurements`
--
ALTER TABLE `body_measurements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `my_bikes`
--
ALTER TABLE `my_bikes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `bike_id` (`bike_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bikes`
--
ALTER TABLE `bikes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `body_measurements`
--
ALTER TABLE `body_measurements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `my_bikes`
--
ALTER TABLE `my_bikes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `body_measurements`
--
ALTER TABLE `body_measurements`
  ADD CONSTRAINT `body_measurements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `my_bikes`
--
ALTER TABLE `my_bikes`
  ADD CONSTRAINT `my_bikes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `my_bikes_ibfk_2` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`id`) ON DELETE SET NULL;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
