-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 03:21 PM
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
-- Database: `phishguard_demo`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` bigint(20) NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `username_typed` varchar(100) DEFAULT NULL,
  `user_id` varchar(9) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `details` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `event_type`, `username_typed`, `user_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(1, 'REGISTERED', 'demo_user1', '9990-0002', '192.0.2.1', 'Demo browser', 'Account created', '2026-12-01 09:10:00'),
(2, 'LOGIN_FAILED', 'demo_user1', NULL, '192.0.2.10', 'Demo browser', 'Wrong password', '2026-12-02 10:00:00'),
(3, 'LOGIN_LOCKED', 'demo_user1', NULL, '192.0.2.10', 'Demo browser', 'Locked for 18 seconds', '2026-12-02 10:01:00'),
(4, 'CSRF_REJECTED', 'demo_ana', '9990-0004', '192.0.2.12', 'Demo browser', 'Token mismatch', '2026-12-02 10:05:00'),
(5, 'PASSWORD_CHANGED', 'demo_pedro', '9990-0005', '192.0.2.13', 'Demo browser', 'Change Password gate', '2026-12-02 10:40:00');

-- --------------------------------------------------------

--
-- Table structure for table `auth_answers`
--

CREATE TABLE `auth_answers` (
  `id_number` varchar(9) NOT NULL,
  `question_id` tinyint(4) NOT NULL,
  `answer_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `auth_answers`
--

INSERT INTO `auth_answers` (`id_number`, `question_id`, `answer_hash`) VALUES
('9990-0001', 3, '56b46630575a573398cdc74f0b32f5656a79af03aa7532aca840e82dfc54cb56'),
('9990-0002', 6, '61ede78a2f7c9703ecff1e00f3ee84c76e3aabc6e6a229347f2284e36226ebcc'),
('9990-0003', 8, '55a7d75c414935a9164cc0c7c58bb16c1edac007c7028492c3214d45e047c1a4'),
('9990-0004', 3, '4b4e84dc2219d5bcea8ae45be899f0101ed1f87f672c8394393743c46a67e6b9'),
('9990-0005', 6, '39f65cd313240aa7cbdc7ccea1d7ed0067f0810805b7414f2c54997cc6735aee');

-- --------------------------------------------------------

--
-- Table structure for table `ip_blocks`
--

CREATE TABLE `ip_blocks` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `blocked_until` datetime NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ip_blocks`
--

INSERT INTO `ip_blocks` (`id`, `ip_address`, `blocked_until`, `created_at`) VALUES
(1, '192.0.2.10', '2026-12-02 10:10:00', '2026-12-02 10:00:00'),
(2, '192.0.2.11', '2026-12-02 11:10:00', '2026-12-02 11:00:00'),
(3, '198.51.100.20', '2026-12-03 09:00:00', '2026-12-03 08:50:00'),
(4, '198.51.100.21', '2026-12-03 09:30:00', '2026-12-03 09:20:00'),
(5, '203.0.113.30', '2026-12-03 10:00:00', '2026-12-03 09:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `login_state`
--

CREATE TABLE `login_state` (
  `username_key` varchar(100) NOT NULL,
  `fail_count` int(11) NOT NULL DEFAULT 0,
  `lock_until` datetime DEFAULT NULL,
  `alert_tier` tinyint(4) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_state`
--

INSERT INTO `login_state` (`username_key`, `fail_count`, `lock_until`, `alert_tier`, `updated_at`) VALUES
('demo_ana', 1, NULL, 0, '2026-12-02 10:05:00'),
('demo_user1', 3, '2026-12-02 11:00:18', 1, '2026-12-02 10:59:00'),
('demo_user2', 0, NULL, 0, '2026-12-01 09:20:00'),
('unknown_user_a', 5, '2026-12-02 12:00:36', 2, '2026-12-02 11:59:00'),
('unknown_user_b', 2, NULL, 0, '2026-12-02 13:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `otps`
--

CREATE TABLE `otps` (
  `id` int(11) NOT NULL,
  `id_number` varchar(9) NOT NULL,
  `purpose` enum('register','login','reset') NOT NULL,
  `code_hash` char(64) NOT NULL,
  `attempts` tinyint(4) NOT NULL DEFAULT 0,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `cancelled` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `otps`
--

INSERT INTO `otps` (`id`, `id_number`, `purpose`, `code_hash`, `attempts`, `used`, `cancelled`, `expires_at`, `created_at`) VALUES
(1, '9990-0001', 'login', 'a760778893536067f90a98e55a383fa87a2316375c2890b503a6362e10b1970c', 0, 1, 0, '2026-12-01 09:05:00', '2026-12-01 09:00:00'),
(2, '9990-0002', 'register', '94c602b513c79ee13491adf79eb99be53d16146fc8f86afe514f5e621de5021d', 1, 1, 0, '2026-12-01 09:15:00', '2026-12-01 09:10:00'),
(3, '9990-0003', 'register', 'c0df78f93cb8acadfa270ae9af2a8806f2d72cdd024e705684d5bdac5b9348b4', 0, 0, 0, '2026-12-01 09:25:00', '2026-12-01 09:20:00'),
(4, '9990-0004', 'register', 'd947f7a7f2d1907ea29f796b781ade2ab3efb883fbcdb10dff71b8eecf50f421', 3, 0, 1, '2026-12-02 10:05:00', '2026-12-02 10:00:00'),
(5, '9990-0005', 'reset', '85628501c80cf8e65b1f829b6a57b27b68dd3941c1105790c963f13f4420a02d', 0, 0, 0, '2026-12-02 10:35:00', '2026-12-02 10:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `password_history`
--

CREATE TABLE `password_history` (
  `id` int(11) NOT NULL,
  `id_number` varchar(9) NOT NULL,
  `hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_history`
--

INSERT INTO `password_history` (`id`, `id_number`, `hash`, `created_at`) VALUES
(1, '9990-0001', '$2y$10$FAKEOLDHASH0000000000000000000000000000000000000000001', '2026-12-01 09:00:00'),
(2, '9990-0002', '$2y$10$FAKEOLDHASH0000000000000000000000000000000000000000002', '2026-12-01 09:10:00'),
(3, '9990-0003', '$2y$10$FAKEOLDHASH0000000000000000000000000000000000000000003', '2026-12-01 09:20:00'),
(4, '9990-0004', '$2y$10$FAKEOLDHASH0000000000000000000000000000000000000000004', '2026-12-02 10:00:00'),
(5, '9990-0005', '$2y$10$FAKEOLDHASH0000000000000000000000000000000000000000005', '2026-12-02 10:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `scans`
--

CREATE TABLE `scans` (
  `id` bigint(20) NOT NULL,
  `id_number` varchar(9) NOT NULL,
  `scan_type` enum('link','image') NOT NULL,
  `target` varchar(500) NOT NULL,
  `result` enum('safe','review','threat') NOT NULL,
  `score` tinyint(3) UNSIGNED NOT NULL,
  `reasons` varchar(1000) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `scans`
--

INSERT INTO `scans` (`id`, `id_number`, `scan_type`, `target`, `result`, `score`, `reasons`, `created_at`) VALUES
(1, '9990-0002', 'link', 'https://example.com/login', 'safe', 5, 'No warning signs', '2026-12-01 10:00:00'),
(2, '9990-0002', 'link', 'http://bit.ly/3xClaim', 'threat', 92, 'Shortened link; urgent wording', '2026-12-01 10:05:00'),
(3, '9990-0003', 'image', 'demo-screenshot-1.png', 'review', 55, 'Mismatched sender name', '2026-12-01 11:00:00'),
(4, '9990-0004', 'link', 'https://verify-account.cc', 'threat', 88, 'Suspicious domain; .cc TLD', '2026-12-02 10:20:00'),
(5, '9990-0005', 'image', 'demo-screenshot-2.png', 'safe', 10, 'No warning signs', '2026-12-02 10:45:00');

-- --------------------------------------------------------

--
-- Table structure for table `security_flags`
--

CREATE TABLE `security_flags` (
  `id` int(11) NOT NULL,
  `pattern` varchar(40) NOT NULL,
  `target` varchar(100) NOT NULL,
  `flag_date` date NOT NULL,
  `details` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `security_flags`
--

INSERT INTO `security_flags` (`id`, `pattern`, `target`, `flag_date`, `details`, `created_at`) VALUES
(1, 'BRUTE_FORCE', 'demo_user1', '2026-12-02', 'Repeated failed logins', '2026-12-02 10:30:00'),
(2, 'IP_BLOCKED', '192.0.2.10', '2026-12-02', 'IP blocked after 10 failures', '2026-12-02 10:00:00'),
(3, 'BRUTE_FORCE', 'unknown_user_a', '2026-12-02', 'Lockout tier 2 reached', '2026-12-02 12:00:00'),
(4, 'SUSPICIOUS_SCAN', '198.51.100.20', '2026-12-03', 'Many scans in short time', '2026-12-03 08:55:00'),
(5, 'RESET_ABUSE', 'demo_pedro', '2026-12-02', 'Multiple reset requests', '2026-12-02 10:31:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_number` varchar(9) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `family_name` varchar(50) NOT NULL,
  `name_ext` varchar(10) DEFAULT NULL,
  `birthdate` date NOT NULL,
  `age` tinyint(3) UNSIGNED NOT NULL,
  `purok` varchar(50) NOT NULL,
  `barangay` varchar(50) NOT NULL,
  `city` varchar(50) NOT NULL,
  `province` varchar(50) NOT NULL,
  `country` varchar(50) NOT NULL,
  `zip` char(4) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone_enc` text NOT NULL,
  `account_type` varchar(30) NOT NULL,
  `scam_channel` varchar(30) NOT NULL,
  `purpose` varchar(200) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `consent_at` datetime NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_number`, `first_name`, `middle_name`, `family_name`, `name_ext`, `birthdate`, `age`, `purok`, `barangay`, `city`, `province`, `country`, `zip`, `email`, `username`, `password_hash`, `phone_enc`, `account_type`, `scam_channel`, `purpose`, `role`, `is_verified`, `consent_at`, `created_at`) VALUES
('9990-0001', 'Juan', 'Santos', 'Dela Cruz', NULL, '2000-05-10', 26, 'Purok 1', 'Sample Barangay', 'Sample City', 'Sample Province', 'Philippines', '1000', 'admin.demo@example.com', 'demo_admin', '$2y$10$FAKEHASHFORDEMOONLY0000000000000000000000000000000000', 'FAKE-ENC-PHONE-0001', 'Student', 'SMS', 'Demo account 1', 'admin', 1, '2026-12-01 09:00:00', '2026-12-01 09:00:00'),
('9990-0002', 'Maria', 'Lopez', 'Reyes', NULL, '2001-08-21', 25, 'Purok 2', 'Sample Barangay', 'Sample City', 'Sample Province', 'Philippines', '1000', 'user1.demo@example.com', 'demo_user1', '$2y$10$FAKEHASHFORDEMOONLY0000000000000000000000000000000000001', 'FAKE-ENC-PHONE-0002', 'Student', 'Email', 'Demo account 2', 'user', 1, '2026-12-01 09:10:00', '2026-12-01 09:10:00'),
('9990-0003', 'Jose', 'Garcia', 'Ramos', 'Jr.', '1999-02-14', 27, 'Purok 3', 'Sample Barangay', 'Sample City', 'Sample Province', 'Philippines', '1000', 'user2.demo@example.com', 'demo_user2', '$2y$10$FAKEHASHFORDEMOONLY0000000000000000000000000000000000002', 'FAKE-ENC-PHONE-0003', 'Employee', 'Social media', 'Demo account 3', 'user', 1, '2026-12-01 09:20:00', '2026-12-01 09:20:00'),
('9990-0004', 'Ana', 'Cruz', 'Mendoza', NULL, '2002-11-03', 24, 'Purok 4', 'Sample Barangay', 'Sample City', 'Sample Province', 'Philippines', '1000', 'ana.demo@example.com', 'demo_ana', '$2y$10$FAKEHASHFORDEMOONLY0000000000000000000000000000000000003', 'FAKE-ENC-PHONE-0004', 'Student', 'Call', 'Demo account 4', 'user', 0, '2026-12-02 10:00:00', '2026-12-02 10:00:00'),
('9990-0005', 'Pedro', 'Torres', 'Villanueva', NULL, '1998-07-30', 28, 'Purok 5', 'Sample Barangay', 'Sample City', 'Sample Province', 'Philippines', '1000', 'pedro.demo@example.com', 'demo_pedro', '$2y$10$FAKEHASHFORDEMOONLY0000000000000000000000000000000000004', 'FAKE-ENC-PHONE-0005', 'Freelancer', 'Email', 'Demo account 5', 'user', 1, '2026-12-02 10:30:00', '2026-12-02 10:30:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_type` (`event_type`,`created_at`),
  ADD KEY `ip_address` (`ip_address`,`created_at`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `auth_answers`
--
ALTER TABLE `auth_answers`
  ADD PRIMARY KEY (`id_number`,`question_id`);

--
-- Indexes for table `ip_blocks`
--
ALTER TABLE `ip_blocks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ip_address` (`ip_address`,`blocked_until`);

--
-- Indexes for table `login_state`
--
ALTER TABLE `login_state`
  ADD PRIMARY KEY (`username_key`);

--
-- Indexes for table `otps`
--
ALTER TABLE `otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_number` (`id_number`,`purpose`,`created_at`);

--
-- Indexes for table `password_history`
--
ALTER TABLE `password_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_number` (`id_number`,`id`);

--
-- Indexes for table `scans`
--
ALTER TABLE `scans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_number` (`id_number`,`created_at`),
  ADD KEY `id_number_2` (`id_number`,`scan_type`),
  ADD KEY `id_number_3` (`id_number`,`result`);

--
-- Indexes for table `security_flags`
--
ALTER TABLE `security_flags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_flag` (`pattern`,`target`,`flag_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_number`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ip_blocks`
--
ALTER TABLE `ip_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `otps`
--
ALTER TABLE `otps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `password_history`
--
ALTER TABLE `password_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `scans`
--
ALTER TABLE `scans`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `security_flags`
--
ALTER TABLE `security_flags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `auth_answers`
--
ALTER TABLE `auth_answers`
  ADD CONSTRAINT `auth_answers_ibfk_1` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE;

--
-- Constraints for table `password_history`
--
ALTER TABLE `password_history`
  ADD CONSTRAINT `password_history_ibfk_1` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
