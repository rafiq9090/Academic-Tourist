-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 24, 2025 at 04:27 PM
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
-- Database: `pprojectt`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `package_id` int(10) UNSIGNED NOT NULL,
  `num_people` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `start_date` date DEFAULT NULL,
  `status` enum('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `package_id`, `num_people`, `start_date`, `status`, `created_at`) VALUES
(6, 2, 10, 10, '2025-09-23', 'cancelled', '2025-09-24 20:05:34');

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `location` varchar(150) NOT NULL,
  `duration_days` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `group_size` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `title`, `location`, `duration_days`, `group_size`, `price`, `image_path`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(3, 'Cox\'s Bazar Getaway', 'Cox\'s Bazar', 3, 2, 15000.00, 'images/package1.jpg', 'Explore the world\'s longest natural sea beach with golden sand, enjoy beach activities and local seafood delicacies.', 1, '2025-09-24 01:37:05', NULL),
(4, 'Sundarbans Adventure', 'Sundarbans', 2, 4, 12500.00, 'images/package2.jpg', 'Discover the largest mangrove forest in the world, spot Royal Bengal Tigers and experience unique wildlife.', 1, '2025-09-24 01:37:05', NULL),
(5, 'Sylhet Explorer', 'Sylhet', 3, 2, 18000.00, 'images/package3.jpg', 'Visit tea gardens, explore Jaflong\'s stone collection, and enjoy the scenic beauty of Ratargul Swamp Forest.', 1, '2025-09-24 01:37:05', NULL),
(6, 'Bandarban Highlands', 'Bandarban', 4, 3, 22000.00, 'images/destination-1.jpg', 'Trek through hills, visit indigenous communities, and witness breathtaking views from Nilgiri and Chimbuk hills.', 1, '2025-09-24 01:37:05', NULL),
(7, 'Rangamati Lakeside', 'Rangamati', 3, 4, 16500.00, 'images/destination-2.jpg', 'Experience the beauty of Kaptai Lake, visit tribal villages, and enjoy boat rides in the hill district.', 1, '2025-09-24 01:37:05', NULL),
(8, 'Dhaka Heritage Tour', 'Dhaka', 2, 2, 8500.00, 'images/destination-3.jpg', 'Explore historical sites like Lalbagh Fort, Ahsan Manzil, and experience the vibrant culture of Old Dhaka.', 1, '2025-09-24 01:37:05', NULL),
(9, 'm', 'Mymensingh', 3, 2, 41000.00, 'images/package1.jpg', 'Explore historical sites like Lalbagh Fort, Ahsan Manzil, and experience the vibrant culture of Old Dhaka.', 1, '2025-09-24 01:42:39', '2025-09-24 01:43:41'),
(10, 'pp', 'Chattogram', 7, 1, 10150.00, 'images/package1.jpg', 'Explore historical sites like Lalbagh Fort, Ahsan Manzil, and experience the vibrant culture of Old Dhaka.', 1, '2025-09-24 01:45:12', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_admin` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `phone`, `password_hash`, `date_of_birth`, `country`, `created_at`, `is_admin`) VALUES
(1, 'Prantik', 'Paul', 'prantik.paul.3240@gmail.com', '01795018150', '$2y$10$Rysf5HZD9bvt2aZ33f6JH.HJycQFRui/JPaxz4RFslqRt35MwDv/q', '2025-09-10', 'BD', '2025-09-23 12:00:47', 1),
(2, 'Prantik', 'Paul', 'pcp.3240@gmail.com', '01795018150', '$2y$10$CCQQgir8j86L944DG.RjIu5wgK3WpmlLjzPh4lpZSoV7Pw0f78YNG', '2025-09-18', 'BD', '2025-09-23 21:05:32', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_package` (`package_id`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
