-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 31, 2025 at 09:14 AM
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
-- Database: `team009-app_fit3048`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(180) NOT NULL,
  `password` varchar(255) NOT NULL,
  `reset_token` char(64) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `role` enum('participant','supportworker','guardian','admin') NOT NULL,
  `is_super_admin` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `email`, `password`, `reset_token`, `reset_token_expiry`, `role`, `is_super_admin`, `is_active`, `created`, `modified`) VALUES
(9, 'zhangluhann@gmail.com', '$2y$10$kumupJbLsD.stU7fPR9QEOTNyr4oLEko1kcU6X4SdWW7dRWBmvPBi', '97a743cb591c3ed18ac3fbeca5ec51f5acaccbfa407ea16a3c1c807efde986cd', '2025-08-13 15:35:29', 'admin', 0, 1, '2025-08-10 17:23:06', '2025-08-13 15:20:29'),
(10, 'test@gmail.com', '$2y$10$5cirs0xgo7hbgIV5L2zfcO9UPZIAB7ZXbNGlGRvrq2f/JQP9rces.', NULL, NULL, 'participant', 0, 1, '2025-08-10 17:24:49', '2025-08-10 17:24:49'),
(11, 'zluh0001@student.monash.edu', '$2y$10$R2w5pA1C32idn1h2zFo0COKpCxSAJvs4e8L7UdIJDeU0FPBgKjLgq', NULL, NULL, 'admin', 1, 1, '2025-08-10 17:32:29', '2025-08-11 03:33:11'),
(12, 'leoy01101@gmail.com', '$2y$12$cLeWbE.BbkjjGK2j2kgPTeUCmdgjFDIde3P3hnOguUJBJxjokNJsC', '6a7f60a63ac1cbb5bfc3db128bf8fd777a130778604ba2e425efb79a795b3a9a', '2025-08-21 11:53:45', 'admin', 0, 1, '2025-08-13 12:15:13', '2025-08-21 11:38:45'),
(13, 'leoy0110@gmail.com', '$2y$12$K8Lx3KLqsKneaIeiFIBAIuUP6nZken7rKeDw49tkuBgFDt31lLQQC', NULL, NULL, 'admin', 0, 1, '2025-08-13 13:16:07', '2025-08-13 13:16:07'),
(20, 'zhangluhannp@gmail.com', '$2y$10$g4v5YseUop80W19kLRvECeRauLQyvfxDZjWllPnsRkRo93NC/ml7q', NULL, NULL, 'participant', 0, 1, '2025-08-16 16:20:11', '2025-08-16 16:20:11'),
(21, 'zhangluhanns@gmail.com', '$2y$10$Yuda4mWWe0kaGDA9a3R8RebhWeIKCxvHB0YI/c6xn5Zx9lyNT3P6O', NULL, NULL, 'supportworker', 0, 1, '2025-08-16 16:20:44', '2025-08-16 16:20:44'),
(22, 'zhangluhanng@gmail.com', '$2y$10$dB7Z5XAEWABEKFgMewQc4eITkN0h6nfXqTHmty4TW2SqF9uYIFT72', NULL, NULL, 'guardian', 0, 1, '2025-08-16 16:21:48', '2025-08-16 16:21:48'),
(23, 'example2@gmail.com', '$2y$10$ici91lkliO0eGy6T93IT7ugw0MLA/XgdEt9fNawoUZvLzkuaQ6/YS', NULL, NULL, 'participant', 0, 1, '2025-08-17 04:00:32', '2025-08-17 04:00:32'),
(24, 'zhangluhannp2@gmail.com', '$2y$10$kIPvU0i0I2mOMyVTqpbbzuKINZZbzyONJCc6eW7vWBn/TbkJIul5K', NULL, NULL, 'participant', 0, 1, '2025-08-17 04:09:17', '2025-08-17 04:09:17'),
(25, 'par@par.com', '$2y$12$OLZvKK/9vppEMqF9W3xfJeZx4Eudkh90jUVw6M33Pd0Qr.et2mlo.', NULL, NULL, 'participant', 0, 1, '2025-08-18 14:55:02', '2025-08-18 14:55:02'),
(26, 'guar@guar.com', '$2y$12$IsWKk7Ksax39oUlZIs/nYeNeb/PFXioVe9WPkjDOuUwIa05RcNo72', NULL, NULL, 'guardian', 0, 1, '2025-08-19 03:22:19', '2025-08-19 03:22:19'),
(27, 'martinvok14@gmail.com', '$2y$10$gXUBo87II7.LivOSlMWcu.7vrknHPV.Kms31YVKdGJ.5saGm33k3e', NULL, NULL, 'admin', 0, 1, '2025-08-31 17:09:50', '2025-08-31 17:09:50'),
(28, 'support@martin.com', '$2y$10$b19.t3du6L4iJ9HA1I0cDe8kmmRcb20MM6kaLMA1Z1yqU4RF4CFxC', NULL, NULL, 'supportworker', 0, 1, '2025-08-31 17:10:31', '2025-08-31 17:12:52'),
(29, 'participant@martin.com', '$2y$10$.dt0OhoDUajh1zuaWIxsG.S.yaVQ/DOaBtMQ2OGPxcGtMRSK9tQCS', NULL, NULL, 'participant', 0, 1, '2025-08-31 17:11:06', '2025-08-31 17:12:35'),
(30, 'guardian@martin.com', '$2y$10$ju9DOtNDmsyGun4YNjWv6OPEIJVN74FEwAPRa23y/s9PTVSnUy0kW', NULL, NULL, 'guardian', 0, 1, '2025-08-31 17:11:30', '2025-08-31 17:12:15'),
(31, 'test@test2.com', '$2y$10$Mb5AcQGzfQ1hIYC3K8Ouee6ueDUWGtNNIjYQx7E1IjKsce1i8vaCu', NULL, NULL, 'admin', 0, 1, '2025-08-31 17:13:37', '2025-08-31 17:13:37');

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `goal_id` bigint(20) UNSIGNED NOT NULL,
  `milestone_id` bigint(20) UNSIGNED DEFAULT NULL,
  `support_worker_id` bigint(20) UNSIGNED DEFAULT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(120) NOT NULL,
  `status` enum('scheduled','in_progress','done','cancelled') NOT NULL DEFAULT 'done',
  `occurred_at` datetime DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `activity_date` date NOT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`id`, `goal_id`, `milestone_id`, `support_worker_id`, `participant_id`, `title`, `status`, `occurred_at`, `description`, `location`, `activity_date`, `created`, `modified`) VALUES
(1, 2, 1, 2, 2, '', 'done', '2025-08-07 12:00:00', 'dsaiugdaujhgdhsuagdahj', 'sajkdgbhasjbdsjadgbahjbdja', '2025-08-07', '2025-08-16 16:27:11', '2025-08-24 18:34:04'),
(2, 6, 1, 2, 2, 'swimming', 'scheduled', NULL, 'swim', 'pool', '2025-08-27', '2025-08-24 20:33:04', '2025-08-24 20:33:04'),
(3, 2, 1, 2, 3, 'test', 'scheduled', NULL, 'test', 'test', '2025-08-28', '2025-08-24 20:42:18', '2025-08-24 20:42:18');

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `account_id`, `first_name`, `last_name`, `created`, `modified`) VALUES
(2, 27, 'Martin Admin', 'Vo', '2025-08-31 17:09:50', '2025-08-31 17:09:50'),
(3, 31, 'Test', 'Test', '2025-08-31 17:13:37', '2025-08-31 17:13:37');

-- --------------------------------------------------------

--
-- Table structure for table `badges`
--

CREATE TABLE `badges` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `icon_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `guardians`
--

CREATE TABLE `guardians` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `relationship_with_participant` varchar(80) DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `guardians`
--

INSERT INTO `guardians` (`id`, `account_id`, `name`, `relationship_with_participant`, `created`, `modified`) VALUES
(1, 22, 'BBB', 'AAA', '2025-08-16 16:21:48', '2025-08-16 16:21:48'),
(2, 26, 'Guar', 'Guar', '2025-08-19 03:22:19', '2025-08-19 03:22:19'),
(3, 30, 'Martin Guardian', NULL, '2025-08-31 17:11:30', '2025-08-31 17:12:15');

-- --------------------------------------------------------

--
-- Table structure for table `guardians_participants`
--

CREATE TABLE `guardians_participants` (
  `guardian_id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `relationship` varchar(32) DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `guardians_participants`
--

INSERT INTO `guardians_participants` (`guardian_id`, `participant_id`, `relationship`, `created`) VALUES
(1, 2, 'GP', '2025-08-19 03:53:52'),
(1, 4, 'dad', '2025-08-17 17:26:55'),
(1, 5, 'dad', '2025-08-19 03:04:58'),
(2, 5, 'GP', '2025-08-19 03:22:47');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `receiver_id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `text` text NOT NULL,
  `attachment_url` varchar(255) DEFAULT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `milestones`
--

CREATE TABLE `milestones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `goal_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
  `due_date` date DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `milestones`
--

INSERT INTO `milestones` (`id`, `goal_id`, `title`, `description`, `is_completed`, `due_date`, `created`, `modified`) VALUES
(1, 2, 'MMMMMMM', 'sadhbajkhdsjakhda', 0, '2025-08-30', '2025-08-16 16:26:17', '2025-08-16 16:26:17');

-- --------------------------------------------------------

--
-- Table structure for table `ndis_goals`
--

CREATE TABLE `ndis_goals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `edit_log` mediumtext DEFAULT NULL,
  `status` enum('planned','in_progress','completed','on_hold') NOT NULL DEFAULT 'planned',
  `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'medium',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `target_date` date DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ndis_goals`
--

INSERT INTO `ndis_goals` (`id`, `participant_id`, `title`, `description`, `edit_log`, `status`, `difficulty`, `is_archived`, `target_date`, `created`, `modified`) VALUES
(2, 2, 'ccc', 'aaaaa1', 'Edited by Admin [zhangluhann@gmail.com] on 2025-08-25 00:11.', 'in_progress', 'medium', 0, '2025-09-17', '2025-08-16 16:25:30', '2025-08-25 00:11:29'),
(4, 3, 'saghdgahjs', 'sahdajkhsdkja', NULL, 'planned', 'medium', 0, '2025-08-31', '2025-08-17 04:06:33', '2025-08-17 04:06:33'),
(5, 3, 'hello', 'saddjuahduiahd', NULL, 'on_hold', 'hard', 0, '2025-08-24', '2025-08-17 05:56:16', '2025-08-17 05:56:16'),
(6, 2, 'goal1', 'a3wrwafaw', NULL, 'completed', 'hard', 0, '2025-10-10', '2025-08-17 07:58:13', '2025-08-17 09:48:51'),
(7, 2, 'goal1', 'adwawdawd', NULL, 'in_progress', 'medium', 0, '2025-10-10', '2025-08-17 09:49:43', '2025-08-17 09:49:43');

-- --------------------------------------------------------

--
-- Table structure for table `participants`
--

CREATE TABLE `participants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `diagnosis` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `participants`
--

INSERT INTO `participants` (`id`, `account_id`, `first_name`, `last_name`, `date_of_birth`, `diagnosis`, `notes`, `created`, `modified`) VALUES
(2, 20, 'participants', 'shdkjah', '2003-07-18', 'hjaskjdahjsddad', 'ksjdkasjhdajshdjakdjghj', '2025-08-16 16:20:11', '2025-08-16 16:20:11'),
(3, 23, 'dasjhkdhajk', 'aaaaaa', '2001-11-16', 'sajhdjakshdakjhdsjka', 'sdbjahdjkashsdajkdhsakj', '2025-08-17 04:00:32', '2025-08-17 04:00:32'),
(4, 24, 'cccc', 'cccc', '1999-06-17', 'asdjakdshbakj', 'bbbbbbbbbbbbbbbbbbbbbbbbb', '2025-08-17 04:09:17', '2025-08-17 04:09:17'),
(5, 25, 'Par', 'Par', '2003-10-10', 'AAA', '', '2025-08-18 14:55:02', '2025-08-18 14:55:02'),
(6, 29, 'Martin Participant', 'test', '1999-10-20', '', '', '2025-08-31 17:11:06', '2025-08-31 17:12:35');

-- --------------------------------------------------------

--
-- Table structure for table `participant_rewards`
--

CREATE TABLE `participant_rewards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reward_id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `date_awarded` date NOT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `participant_support_workers`
--

CREATE TABLE `participant_support_workers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `support_worker_id` bigint(20) UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `participant_support_workers`
--

INSERT INTO `participant_support_workers` (`id`, `participant_id`, `support_worker_id`, `start_date`, `end_date`, `created`, `modified`) VALUES
(1, 2, 2, '2025-08-17', '2025-08-31', '2025-08-17 04:25:25', '2025-08-17 04:25:25');

-- --------------------------------------------------------

--
-- Table structure for table `photos`
--

CREATE TABLE `photos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `activity_id` bigint(20) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `photos`
--

INSERT INTO `photos` (`id`, `activity_id`, `file_path`, `caption`, `account_id`, `uploaded_at`, `is_visible`, `created`, `modified`) VALUES
(1, 1, 'jkshajkhdasddkajhsdjkashd', 'PPPPPP', 10, '2025-08-16 16:52:51', 1, '2025-08-16 16:54:42', '2025-08-16 16:54:42');

-- --------------------------------------------------------

--
-- Table structure for table `progress_updates`
--

CREATE TABLE `progress_updates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `milestone_id` bigint(20) UNSIGNED DEFAULT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `goal_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `notes` text NOT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `progress_updates`
--

INSERT INTO `progress_updates` (`id`, `milestone_id`, `participant_id`, `goal_id`, `account_id`, `notes`, `created`, `modified`) VALUES
(1, 1, 2, 2, 10, 'jkkjdhajksdhakjsdh', '2025-08-16 16:52:30', '2025-08-16 16:52:30');

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `type` varchar(80) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `milestone_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_workers`
--

CREATE TABLE `support_workers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `support_workers`
--

INSERT INTO `support_workers` (`id`, `account_id`, `first_name`, `last_name`, `created`, `modified`) VALUES
(2, 21, 'sadhjak', 'sadkjhajk', '2025-08-16 16:20:44', '2025-08-16 16:20:44'),
(3, 28, 'Martin Support', 'test', '2025-08-31 17:10:31', '2025-08-31 17:12:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_accounts_reset_token` (`reset_token`);

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_act_goal` (`goal_id`),
  ADD KEY `idx_act_participant` (`participant_id`),
  ADD KEY `fk_act_milestone` (`milestone_id`),
  ADD KEY `fk_act_sw` (`support_worker_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_id` (`account_id`);

--
-- Indexes for table `badges`
--
ALTER TABLE `badges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `guardians`
--
ALTER TABLE `guardians`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_id` (`account_id`);

--
-- Indexes for table `guardians_participants`
--
ALTER TABLE `guardians_participants`
  ADD PRIMARY KEY (`guardian_id`,`participant_id`),
  ADD KEY `idx_gp_guardian` (`guardian_id`),
  ADD KEY `idx_gp_participant` (`participant_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_msg_sender` (`sender_id`),
  ADD KEY `idx_msg_receiver` (`receiver_id`),
  ADD KEY `idx_msg_participant` (`participant_id`);

--
-- Indexes for table `milestones`
--
ALTER TABLE `milestones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ms_goal` (`goal_id`);

--
-- Indexes for table `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_goals_participant` (`participant_id`),
  ADD KEY `idx_goals_pid_archived` (`participant_id`,`is_archived`);

--
-- Indexes for table `participants`
--
ALTER TABLE `participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_id` (`account_id`);

--
-- Indexes for table `participant_rewards`
--
ALTER TABLE `participant_rewards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_participant_reward` (`reward_id`,`participant_id`),
  ADD KEY `fk_pr_participant` (`participant_id`);

--
-- Indexes for table `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_psw` (`participant_id`,`support_worker_id`,`start_date`),
  ADD KEY `fk_psw_support_worker` (`support_worker_id`);

--
-- Indexes for table `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_photos_activity` (`activity_id`),
  ADD KEY `idx_photos_account` (`account_id`);

--
-- Indexes for table `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pu_participant` (`participant_id`),
  ADD KEY `fk_pu_milestone` (`milestone_id`),
  ADD KEY `fk_pu_goal` (`goal_id`),
  ADD KEY `fk_pu_account` (`account_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rewards_milestone` (`milestone_id`);

--
-- Indexes for table `support_workers`
--
ALTER TABLE `support_workers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_id` (`account_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `badges`
--
ALTER TABLE `badges`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `guardians`
--
ALTER TABLE `guardians`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `milestones`
--
ALTER TABLE `milestones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ndis_goals`
--
ALTER TABLE `ndis_goals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `participants`
--
ALTER TABLE `participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `participant_rewards`
--
ALTER TABLE `participant_rewards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `photos`
--
ALTER TABLE `photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `progress_updates`
--
ALTER TABLE `progress_updates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_workers`
--
ALTER TABLE `support_workers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `fk_act_goal` FOREIGN KEY (`goal_id`) REFERENCES `ndis_goals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_milestone` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_sw` FOREIGN KEY (`support_worker_id`) REFERENCES `support_workers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `admins`
--
ALTER TABLE `admins`
  ADD CONSTRAINT `fk_admins_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `guardians`
--
ALTER TABLE `guardians`
  ADD CONSTRAINT `fk_guardians_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `guardians_participants`
--
ALTER TABLE `guardians_participants`
  ADD CONSTRAINT `fk_gp_guardian` FOREIGN KEY (`guardian_id`) REFERENCES `guardians` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gp_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `milestones`
--
ALTER TABLE `milestones`
  ADD CONSTRAINT `fk_ms_goal` FOREIGN KEY (`goal_id`) REFERENCES `ndis_goals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD CONSTRAINT `fk_goals_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `participants`
--
ALTER TABLE `participants`
  ADD CONSTRAINT `fk_participants_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `participant_rewards`
--
ALTER TABLE `participant_rewards`
  ADD CONSTRAINT `fk_pr_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pr_reward` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  ADD CONSTRAINT `fk_psw_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_psw_support_worker` FOREIGN KEY (`support_worker_id`) REFERENCES `support_workers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `photos`
--
ALTER TABLE `photos`
  ADD CONSTRAINT `fk_photos_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_photos_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD CONSTRAINT `fk_pu_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pu_goal` FOREIGN KEY (`goal_id`) REFERENCES `ndis_goals` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pu_milestone` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pu_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rewards`
--
ALTER TABLE `rewards`
  ADD CONSTRAINT `fk_rewards_milestone` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `support_workers`
--
ALTER TABLE `support_workers`
  ADD CONSTRAINT `fk_sw_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
