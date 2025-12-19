-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2025 at 01:27 AM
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
-- Database: `manis_medical_center`
--

-- --------------------------------------------------------

--
-- Table structure for table `archived_users`
--

CREATE TABLE `archived_users` (
  `archived_id` int(11) NOT NULL,
  `original_user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `batch_id` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_pic` varchar(255) DEFAULT NULL,
  `prev_status` varchar(20) DEFAULT NULL,
  `prev_temp_expiry_date` date DEFAULT NULL,
  `join_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(100) NOT NULL,
  `role_type` enum('Medical','Non-Medical') NOT NULL DEFAULT 'Non-Medical',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `role_type`, `is_active`, `created_at`) VALUES
(1, 'Physician', 'Medical', 1, '2025-12-16 12:47:01'),
(2, 'Pharmacist', 'Medical', 1, '2025-12-16 12:47:01'),
(3, 'Oncologist', 'Medical', 1, '2025-12-16 12:47:01'),
(4, 'Anesthetist', 'Medical', 1, '2025-12-16 12:47:01'),
(5, 'Pediatrician', 'Medical', 1, '2025-12-16 12:47:01'),
(6, 'Radiologist', 'Medical', 1, '2025-12-16 12:47:01'),
(7, 'Contractor', 'Non-Medical', 1, '2025-12-16 12:47:01'),
(8, 'Cleaner', 'Non-Medical', 1, '2025-12-16 12:47:01'),
(9, 'Security Guard', 'Non-Medical', 1, '2025-12-16 12:47:01'),
(10, 'IT Support', 'Non-Medical', 1, '2025-12-16 12:47:01'),
(11, 'Maintenance Technician', 'Non-Medical', 1, '2025-12-16 12:47:01'),
(12, 'Supplier', 'Non-Medical', 1, '2025-12-16 12:47:01'),
(13, 'Intern', 'Non-Medical', 1, '2025-12-16 12:47:01');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `operating_hours` varchar(255) NOT NULL,
  `block` varchar(50) NOT NULL,
  `level` varchar(50) NOT NULL,
  `last_maintenance` date DEFAULT NULL,
  `status` enum('Vacant','In Use','Unavailable') NOT NULL DEFAULT 'Vacant',
  `photo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `room_manager_id` int(11) DEFAULT NULL,
  `room_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `name`, `operating_hours`, `block`, `level`, `last_maintenance`, `status`, `photo_path`, `created_at`, `room_manager_id`, `room_image`) VALUES
(1, 'Emergenix Alpha E9', '8:00 am – 5:00 pm', 'C', '1', '2025-04-15', 'Vacant', NULL, '2025-12-11 15:04:20', 10, 'uploads/rooms/rooms_69404c281287c8.34592847.jpg'),
(2, 'VitaX Chamber V1', 'Operating for 24/7', 'E', '4', '2025-03-10', 'Unavailable', NULL, '2025-12-11 15:04:20', 30, 'uploads/rooms/rooms_69404c9bdb3041.18559170.jpg'),
(3, 'NeuroX Theater N4', 'Operating for 24/7', 'C', '3', '2025-04-01', 'Vacant', NULL, '2025-12-11 15:04:20', 3, 'uploads/rooms/rooms_69404c4ab6d548.24944468.jpg'),
(4, 'Onco Chamber C8', 'Operating for 24/7', 'D', '2', '2025-05-06', 'Vacant', NULL, '2025-12-11 15:04:20', 31, 'uploads/rooms/rooms_69404c5e9fb208.23004491.png'),
(5, 'PulmoGen Bays D6', '9:00 am – 6:00 pm', 'E', '4', '2025-03-19', 'Unavailable', NULL, '2025-12-11 15:04:20', 41, 'uploads/rooms/rooms_69404c902a7c22.57942712.jpg'),
(6, 'OrthoPrime Lab A2', 'Operating for 24/7', 'B', '1', '2025-03-25', 'In Use', NULL, '2025-12-11 15:04:20', 6, 'uploads/rooms/rooms_6940528c0d8183.51506058.jpg'),
(7, 'Pediatrix Delta Z9', '8:00 am – 5:00 pm', 'A', '4', '2025-04-18', 'Vacant', NULL, '2025-12-11 15:04:20', 7, 'uploads/rooms/rooms_69404c32931e29.87409269.jpg'),
(8, 'ImmunityCares P3', '8:00 am – 5:00 pm', 'B', '4', '2025-04-12', 'In Use', NULL, '2025-12-11 15:04:20', 8, 'uploads/rooms/rooms_69404c3fa22507.97396954.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `room_history`
--

CREATE TABLE `room_history` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `batch_id` varchar(50) NOT NULL,
  `role` varchar(100) NOT NULL,
  `performed_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_history`
--

INSERT INTO `room_history` (`id`, `room_id`, `user_id`, `batch_id`, `role`, `performed_at`) VALUES
(72, 2, 7, '2216725', 'Pharmacist', '2025-10-06 11:12:47'),
(73, 3, 8, '2211289', 'Oncologist', '2025-10-08 13:45:09'),
(74, 4, 9, '2215593', 'Anesthetist', '2025-10-11 15:27:36'),
(75, 5, 10, '2213746', 'Pediatrician', '2025-10-14 10:14:25'),
(76, 6, 11, '2219471', 'Physician', '2025-10-17 12:39:51'),
(80, 4, 6, '2219047', 'Physician', '2025-11-01 09:05:11'),
(82, 6, 7, '2216725', 'Pharmacist', '2025-11-04 13:29:55'),
(83, 7, 8, '2211289', 'Oncologist', '2025-11-06 15:10:21'),
(84, 1, 9, '2215593', 'Anesthetist', '2025-11-08 08:45:39'),
(85, 2, 10, '2213746', 'Pediatrician', '2025-11-10 10:33:07'),
(86, 3, 11, '2219471', 'Physician', '2025-11-13 12:56:48'),
(91, 2, 6, '2219047', 'Physician', '2025-12-03 10:25:30'),
(92, 3, 7, '2216725', 'Pharmacist', '2025-12-04 11:40:12'),
(93, 4, 8, '2211289', 'Oncologist', '2025-12-05 14:15:49'),
(94, 5, 9, '2215593', 'Anesthetist', '2025-12-06 16:05:23'),
(95, 6, 10, '2213746', 'Pediatrician', '2025-12-08 08:55:05'),
(107, 1, 30, '2219047', 'Physician', '2025-12-12 01:29:06'),
(110, 5, 33, '2218371', 'Radiologist', '2025-12-16 02:03:48'),
(112, 4, 11, '2214832', 'Radiologist', '2025-12-16 02:04:39'),
(113, 2, 41, '2217526', 'Oncologist', '2025-12-16 02:26:01'),
(114, 3, 33, '2218371', 'Radiologist', '2025-12-16 02:27:48'),
(118, 7, 36, '2212368', 'Radiologist', '2025-12-16 11:44:23'),
(121, 6, 31, '2215593', 'Anesthetist', '2025-12-16 20:54:16'),
(122, 3, 44, '2217428', 'Anesthetist', '2025-12-16 20:57:27'),
(123, 6, 11, '2214832', 'Radiologist', '2025-12-16 23:32:12'),
(124, 8, 41, '2217526', 'Oncologist', '2025-12-17 01:02:59'),
(125, 2, 44, '2217428', 'Anesthetist', '2025-12-17 01:03:40'),
(126, 4, 41, '2217526', 'Oncologist', '2025-12-17 01:04:40'),
(127, 2, 3, '2216042', 'Pediatrician', '2025-12-17 03:18:15'),
(128, 8, 40, '2219471', 'Physician', '2025-12-17 03:23:43'),
(129, 3, 31, '2215593', 'Anesthetist', '2025-12-17 03:35:14'),
(130, 5, 33, '2218371', 'Radiologist', '2025-12-17 03:36:13'),
(131, 4, 41, '2217526', 'Oncologist', '2025-12-17 04:26:01'),
(132, 8, 40, '2219471', 'Physician', '2025-12-17 05:26:17'),
(154, 6, 41, '2217526', 'Oncologist', '2025-12-17 08:15:32'),
(159, 8, 33, '2218371', 'Radiologist', '2025-12-17 08:25:45'),
(160, 1, 79, '2217777', 'IT Support', '2025-12-17 08:26:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` varchar(50) NOT NULL,
  `batch_id` varchar(50) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `join_date` date DEFAULT NULL,
  `status` enum('Active','Temporary','On Leave','Archived') NOT NULL DEFAULT 'Active',
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `profile_pic` varchar(255) DEFAULT NULL,
  `palm_pic` varchar(255) DEFAULT NULL,
  `temp_expiry_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `name`, `role`, `batch_id`, `phone`, `email`, `join_date`, `status`, `is_admin`, `created_at`, `updated_at`, `profile_pic`, `palm_pic`, `temp_expiry_date`) VALUES
(3, 'danisharif', '12345', 'Danish Arif Bin Rosman', 'Pediatrician', '2216042', '012-9183745', 'danisha@manis.com', '2024-04-20', 'Active', 0, '2025-12-15 16:19:38', '2025-12-16 19:24:23', 'uploads/profile/profile_694046637e3f58.71747122.jpg', NULL, NULL),
(6, 'syarifuddin', '12345', 'Syarifuddin Hakim Bin Musa', 'Pharmacist', '2216948', '014-5637281', 'syarifh@manis.com', '2024-01-12', 'Active', 0, '2025-12-16 15:02:05', '2025-12-16 19:24:23', 'uploads/profile/profile_69404a3ca97ae9.58297433.jpg', NULL, NULL),
(7, 'ikhwanfauzi', '12345', 'Ikhwan Fauzi Bin Rahim', 'Anesthetist', '2215841', '016-8392745', 'ikhwanf@manis.com', '2022-10-11', 'Active', 0, '2025-12-15 16:19:29', '2025-12-16 19:24:23', 'uploads/profile/profile_694047448c1f48.18842447.jpg', NULL, NULL),
(8, 'shamirilham', '12345', 'Shamira Ilham Binti Zainal', 'Physician', '2219034', '010-9482635', 'shamiri@manis.com', '2023-04-21', 'Active', 0, '2025-12-15 17:50:27', '2025-12-16 19:24:23', 'uploads/profile/profile_69404a2e4cfaa0.84395006.jpg', NULL, NULL),
(9, 'latiffaris', '12345', 'Latifah Farisah Binti Hussin', 'Radiologist', '2217643', '018-6453729', 'latiff@manis.com', '2025-05-24', 'Active', 0, '2025-12-15 17:50:24', '2025-12-16 19:24:23', 'uploads/profile/profile_69404770a08900.76751426.jpg', NULL, NULL),
(10, 'haqimadnan', '12345', 'Haqim Adnan Bin Salleh', 'Pediatrician', '2215127', '012-7649832', 'haqima@manis.com', '2023-03-21', 'Active', 0, '2025-12-16 14:58:33', '2025-12-16 19:24:23', 'uploads/profile/profile_694047214d0df9.22276101.jpg', NULL, NULL),
(11, 'roslihakim', '12345', 'Rosli Hakim Bin Zamrud', 'Radiologist', '2214832', '013-7264891', 'roslih@manis.com', '2023-02-11', 'Active', 1, '2025-12-11 18:36:59', '2025-12-16 19:32:14', 'uploads/profile/profile_69404a0214b1f9.72562412.jpg', NULL, NULL),
(29, 'johanazeem', '12345', 'Johan Azeem Bin Rahmat', 'Oncologist', '2211289', '014-7921460', 'johanaz@manis.com', '2024-03-11', 'Active', 0, '2025-12-10 19:06:41', '2025-12-16 19:24:23', 'uploads/profile/profile_694047639bc821.41892619.jpg', NULL, NULL),
(30, 'aimanshahril', '12345', 'Aiman Shahril Bin Mahfudz', 'Physician', '2219047', '012-5843276', 'aimans@manis.com', '2023-04-20', 'Active', 0, '2025-12-16 15:32:46', '2025-12-16 19:24:23', 'uploads/profile/profile_69404619e4f6c6.32789492.jpg', NULL, NULL),
(31, 'sabrinasofea', '12345', 'Sabrina Sofea Binti Kamarul', 'Anesthetist', '2215593', '017-6652841', 'sabrinas@manis.com', '2023-05-31', 'Active', 0, '2025-12-15 17:50:26', '2025-12-16 19:24:23', 'uploads/profile/profile_69404644cd4764.50451930.jpg', NULL, NULL),
(33, 'nurhayati', '12345', 'Nurhayati Musfirah Binti Jamal', 'Radiologist', '2218371', '013-6825914', 'nurhayati@manis.com', '2021-07-15', 'Active', 1, '2025-12-15 18:29:02', '2025-12-16 19:35:55', 'uploads/profile/profile_69404673d174f3.94146255.jpg', NULL, NULL),
(34, 'nabilhaziq', '12345', 'Nabil Haziq Bin Idris', 'Pediatrician', '2213746', '018-9057213', 'nabilh@manis.com', '2024-08-22', 'Active', 0, '2025-12-11 10:53:20', '2025-12-16 19:24:23', 'uploads/profile/profile_694049c9a697c6.02364777.jpg', NULL, NULL),
(35, 'ridzuanfaiz', '12345', 'Ridzuan Faiz Bin Razali', 'Pharmacist', '2216930', '019-8453762', 'ridzuanf@manis.com', '2024-09-03', 'Active', 0, '2025-12-11 10:53:22', '2025-12-16 19:24:23', 'uploads/profile/profile_694049ebda0756.64902134.jpg', NULL, NULL),
(36, 'hilmidanish', '12345', 'Hilmi Danish Bin Ruslan', 'Radiologist', '2212368', '016-7285409', 'hilmid@manis.com', '2024-10-15', 'Active', 0, '2025-12-11 10:53:24', '2025-12-16 19:24:23', 'uploads/profile/profile_6940473127f6b9.80125535.jpg', NULL, NULL),
(39, 'syazwanamirul', '12345', 'Syazwan Amirul Bin Latif', 'Oncologist', '2218054', '010-9672431', 'syazmi@manis.com', '2023-08-26', 'Active', 0, '2025-12-16 14:42:19', '2025-12-16 19:24:23', 'uploads/profile/profile_69404a56c108a4.64022383.jpg', NULL, NULL),
(40, 'muhammadluqman', '12345', 'Muhammad Luqman Bin Khalid', 'Physician', '2219471', '011-4328957', 'muhammadl@manis.com', '2024-03-03', 'Active', 1, '2025-12-11 18:37:09', '2025-12-16 19:32:14', 'uploads/profile/profile_694049be3b2111.60242564.jpg', NULL, NULL),
(41, 'amirhafiz', '12345', 'Amir Hafiz Bin Faizal', 'Oncologist', '2217526', '011-7823645', 'amirhfz@manis.com', '2022-12-22', 'Active', 1, '2025-12-15 16:23:32', '2025-12-16 19:32:14', 'uploads/profile/profile_694046218ce850.43832187.jpg', NULL, NULL),
(42, 'izzatfikri', '12345', 'Izzat Fikri Bin Hassan', 'Physician', '2219183', '019-7426851', 'izzatf@manis.com', '2024-12-18', 'Active', 0, '2025-12-11 17:00:32', '2025-12-16 19:24:23', 'uploads/profile/profile_6940475745f495.67367835.jpg', NULL, NULL),
(43, 'farisikhwan', '12345', 'Faris Ikhwan Bin Saadun', 'Pharmacist', '2216725', '019-4138592', 'farisi@manis.com', '2023-10-05', 'Active', 0, '2025-12-11 18:45:02', '2025-12-16 19:24:23', 'uploads/profile/profile_6940465c2f2920.06128026.jpg', NULL, NULL),
(44, 'hafizamir', '12345', 'Hafiz Amir Bin Zulkifli', 'Anesthetist', '2217428', '017-3482590', 'hafiza@manis.com', '2024-08-12', 'Active', 1, '2025-12-16 15:02:28', '2025-12-16 19:32:14', 'uploads/profile/profile_69404702c437c4.50743310.jpg', NULL, NULL),
(73, 'Temp', '1234', 'Temp', 'Oncologist', 'Temp', 'Temp', 'Temp@manis.com', '2025-12-17', 'Temporary', 0, '2025-12-16 23:33:51', '2025-12-16 23:34:11', NULL, 'Temp.jpg', '2025-12-18'),
(79, 'aimannab', '12345', 'Aiman Nabil Bin Johan', 'IT Support', '2217777', '0165870911', 'aimannab@manis.com', '2025-12-17', 'Active', 1, '2025-12-17 00:26:13', '2025-12-17 00:26:31', 'uploads/profile/profile_6941f8a59a775.jpg', '2217777.jpg', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `archived_users`
--
ALTER TABLE `archived_users`
  ADD PRIMARY KEY (`archived_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `room_history`
--
ALTER TABLE `room_history`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `archived_users`
--
ALTER TABLE `archived_users`
  MODIFY `archived_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `room_history`
--
ALTER TABLE `room_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
