-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 20, 2025 at 12:23 PM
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
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `reset_token` char(64) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `role` enum('participant','supportworker','guardian','admin') NOT NULL,
  `is_super_admin` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `date_of_birth` date DEFAULT NULL,
  `diagnosis` text DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `email`, `password`, `first_name`, `last_name`, `reset_token`, `reset_token_expiry`, `role`, `is_super_admin`, `is_active`, `created`, `modified`, `date_of_birth`, `diagnosis`, `notes`) VALUES
(9, 'zhangluhann@gmail.com', '$2y$10$kumupJbLsD.stU7fPR9QEOTNyr4oLEko1kcU6X4SdWW7dRWBmvPBi', '', '', '97a743cb591c3ed18ac3fbeca5ec51f5acaccbfa407ea16a3c1c807efde986cd', '2025-08-13 15:35:29', 'admin', 0, 1, '2025-08-10 17:23:06', '2025-08-13 15:20:29', NULL, NULL, NULL),
(11, 'zluh0001@student.monash.edu', '$2y$10$R2w5pA1C32idn1h2zFo0COKpCxSAJvs4e8L7UdIJDeU0FPBgKjLgq', '', '', NULL, NULL, 'admin', 1, 1, '2025-08-10 17:32:29', '2025-08-11 03:33:11', NULL, NULL, NULL),
(12, 'leoy01101@gmail.com', '$2y$12$cLeWbE.BbkjjGK2j2kgPTeUCmdgjFDIde3P3hnOguUJBJxjokNJsC', '', '', '6a7f60a63ac1cbb5bfc3db128bf8fd777a130778604ba2e425efb79a795b3a9a', '2025-08-21 11:53:45', 'admin', 0, 1, '2025-08-13 12:15:13', '2025-08-21 11:38:45', NULL, NULL, NULL),
(13, 'leoy0110@gmail.com', '$2y$12$K8Lx3KLqsKneaIeiFIBAIuUP6nZken7rKeDw49tkuBgFDt31lLQQC', '', '', NULL, NULL, 'admin', 0, 1, '2025-08-13 13:16:07', '2025-08-13 13:16:07', NULL, NULL, NULL),
(20, 'zhangluhannp@gmail.com', '$2y$10$g4v5YseUop80W19kLRvECeRauLQyvfxDZjWllPnsRkRo93NC/ml7q', 'Lulu', 'Zhang', NULL, NULL, 'participant', 0, 1, '2025-08-16 16:20:11', '2025-09-11 11:27:38', '2004-02-08', 'henan', 'zhong'),
(21, 'zhangluhanns@gmail.com', '$2y$10$Yuda4mWWe0kaGDA9a3R8RebhWeIKCxvHB0YI/c6xn5Zx9lyNT3P6O', 'Lululu', 'Han', NULL, NULL, 'supportworker', 0, 1, '2025-08-16 16:20:44', '2025-09-15 19:44:15', NULL, '', ''),
(22, 'zhangluhanng@gmail.com', '$2y$10$dB7Z5XAEWABEKFgMewQc4eITkN0h6nfXqTHmty4TW2SqF9uYIFT72', '', '', NULL, NULL, 'guardian', 0, 1, '2025-08-16 16:21:48', '2025-08-16 16:21:48', NULL, NULL, NULL),
(24, 'zhangluhannp2@gmail.com', '$2y$10$kIPvU0i0I2mOMyVTqpbbzuKINZZbzyONJCc6eW7vWBn/TbkJIul5K', 'Luhan', 'Zhang', NULL, NULL, 'participant', 0, 1, '2025-08-17 04:09:17', '2025-09-11 01:05:07', '2004-08-20', 'Tiangou', 'Wow'),
(26, 'guar@guar.com', '$2y$12$IsWKk7Ksax39oUlZIs/nYeNeb/PFXioVe9WPkjDOuUwIa05RcNo72', '', '', NULL, NULL, 'guardian', 0, 1, '2025-08-19 03:22:19', '2025-08-19 03:22:19', NULL, NULL, NULL),
(27, 'martinvok14@gmail.com', '$2y$10$gXUBo87II7.LivOSlMWcu.7vrknHPV.Kms31YVKdGJ.5saGm33k3e', '', '', NULL, NULL, 'admin', 0, 1, '2025-08-31 17:09:50', '2025-08-31 17:09:50', NULL, NULL, NULL),
(28, 'support@martin.com', '$2y$10$b19.t3du6L4iJ9HA1I0cDe8kmmRcb20MM6kaLMA1Z1yqU4RF4CFxC', 'Martin', 'M', NULL, NULL, 'supportworker', 0, 1, '2025-08-31 17:10:31', '2025-09-15 19:45:04', NULL, '', ''),
(29, 'participant@martin.com', '$2y$10$.dt0OhoDUajh1zuaWIxsG.S.yaVQ/DOaBtMQ2OGPxcGtMRSK9tQCS', 'Martin', 'Par', NULL, NULL, 'participant', 0, 1, '2025-08-31 17:11:06', '2025-09-11 01:17:51', '2001-02-12', 'Mar', 'Tin'),
(30, 'guardian@martin.com', '$2y$10$ju9DOtNDmsyGun4YNjWv6OPEIJVN74FEwAPRa23y/s9PTVSnUy0kW', '', '', NULL, NULL, 'guardian', 0, 1, '2025-08-31 17:11:30', '2025-08-31 17:12:15', NULL, NULL, NULL),
(31, 'test@test2.com', '$2y$10$Mb5AcQGzfQ1hIYC3K8Ouee6ueDUWGtNNIjYQx7E1IjKsce1i8vaCu', '', '', NULL, NULL, 'admin', 0, 1, '2025-08-31 17:13:37', '2025-08-31 17:13:37', NULL, NULL, NULL),
(32, 'jane.smith@example.com', '$2y$10$Jyl7CZ2u5cPmtoyYtOWcpODkWNuI3UJwPAhTATV4zJ8o/8jJOVoBK', 'Jane', 'smith', NULL, NULL, 'supportworker', 0, 1, '2025-09-08 02:35:02', '2025-09-08 02:35:23', NULL, NULL, NULL),
(33, 'example14@gmail.com', '$2y$10$IKbZVwp7uF51oBKrWStTjOA5izAxanS7d4aK/SA6vX/HZIysM1y6W', 'Sadhkj', 'Ccccc', NULL, NULL, 'participant', 0, 1, '2025-09-08 02:37:20', '2025-09-11 11:28:05', '2001-01-01', '2001', '2001'),
(34, 'peterparker@gmail.com', '$2y$12$ERQv4jds3IzLXYyrZRRw6uIuBG4RirYx2lPzAcAhc0Icc35Op7CX2', 'Peter', 'Parker', NULL, NULL, 'participant', 0, 1, '2025-09-10 23:40:31', '2025-09-10 23:40:31', '2003-01-10', 'Spider Man', 'red'),
(35, 'leo@gmail.com', '$2y$12$brxCapY6CDDfHZp79e5WWO9whZyoNlauE1Fu0tw4yASPgvBl1KIN.', 'Licheng', 'Yang', NULL, NULL, 'participant', 0, 1, '2025-09-11 01:17:07', '2025-09-11 01:17:07', '2003-01-10', 'Leo', 'Yang'),
(36, 'example9@gmail.com', '$2y$10$YAz3OzvjkQzcAbD/YXWvh.J6UFTMHJfrElW/KLj3mNs9vBDgzdP6q', 'hhhh', 'bbbb', NULL, NULL, 'participant', 0, 1, '2025-09-14 07:09:21', '2025-09-14 07:09:21', '2005-02-08', 'sahdkjashdka', 'sadkalsjhdlkadj'),
(37, 'example16@gmail.com', '$2y$10$W33Uoxd//4uq5gKCOa4BUOmqSQoxwV9vi2GgnJlVh.gzFJtLZvabC', 'KKKK', 'NNNN', NULL, NULL, 'participant', 0, 1, '2025-09-14 07:14:21', '2025-09-14 07:14:21', '2002-02-15', 'asdjahsddjk', 'saduijakhsdkja'),
(38, 'example7@gmail.com', '$2y$10$TANrEnDK36q4sABUUDH6..tynO3Meyw7S0ysf2FKPYX9l9kZGuYWO', 'Nathan', 'jims', NULL, NULL, 'supportworker', 0, 1, '2025-09-15 17:14:22', '2025-09-15 17:14:22', NULL, '', ''),
(39, 'asdasdgasjhagdkajshgakjhdagsdkjahsgkj@asjkdhgaskjdhagdkjaasdasdaskshgdaskjhdgaskjhdagsdkjhasgdsa.com', '$2y$10$JouChpb2K7sM7HinlLMFDOhKsq4zGLZ695aZtzvQIXtFwY/9LYIIe', 'asdasdasds', 'asdasdasdasd', NULL, NULL, 'guardian', 0, 1, '2025-11-20 14:28:56', '2025-11-20 14:28:56', NULL, '', '');

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `goal_id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `finish_time` time DEFAULT NULL,
  `title` varchar(120) NOT NULL,
  `status` enum('scheduled','done','on_hold') NOT NULL DEFAULT 'done',
  `occurred_at` datetime DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `activity_date` date DEFAULT NULL,
  `is_milestone` tinyint(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT '1 = this Activity represents a milestone',
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`id`, `goal_id`, `participant_id`, `account_id`, `start_time`, `finish_time`, `title`, `status`, `occurred_at`, `description`, `location`, `activity_date`, `is_milestone`, `created`, `modified`) VALUES
(75, 42, 20, 21, NULL, NULL, 'a', 'done', '2025-11-20 17:56:50', 'a', '', NULL, 0, '2025-11-20 17:51:25', '2025-11-20 17:56:50'),
(76, 51, 29, 32, NULL, NULL, 'a', 'done', '2025-11-20 17:57:01', 'a', '', NULL, 0, '2025-11-20 17:56:59', '2025-11-20 17:57:01'),
(77, 31, 34, 21, NULL, NULL, 'a', 'done', '2025-11-20 18:17:41', 'a', '', NULL, 0, '2025-11-20 18:17:37', '2025-11-20 18:17:41'),
(78, 32, 34, 21, NULL, NULL, 'a', 'done', '2025-11-20 18:19:18', 'a', '', NULL, 0, '2025-11-20 18:19:15', '2025-11-20 18:19:18'),
(79, 54, 20, 21, NULL, NULL, 'a', 'done', '2025-11-20 18:26:29', 'a', '', NULL, 0, '2025-11-20 18:26:27', '2025-11-20 18:26:29'),
(80, 55, 34, 21, NULL, NULL, 'a', 'done', '2025-11-20 18:34:14', 'a', '', NULL, 0, '2025-11-20 18:34:12', '2025-11-20 18:34:14'),
(81, 56, 36, 21, '18:39:00', '20:39:00', 'a', 'done', '2025-11-20 18:39:44', 'a', '', NULL, 0, '2025-11-20 18:39:40', '2025-11-20 18:39:44'),
(82, 58, 29, 28, NULL, NULL, 'a', 'done', '2025-11-20 18:41:36', 'a', '', NULL, 0, '2025-11-20 18:41:32', '2025-11-20 18:41:36'),
(83, 59, 33, 28, NULL, NULL, 'a', 'done', '2025-11-20 18:43:04', 'a', '', NULL, 0, '2025-11-20 18:43:02', '2025-11-20 18:43:04');

-- --------------------------------------------------------

--
-- Table structure for table `content_blocks`
--

CREATE TABLE `content_blocks` (
  `id` int(11) NOT NULL,
  `parent` varchar(128) NOT NULL,
  `slug` varchar(128) NOT NULL,
  `label` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL,
  `type` varchar(32) NOT NULL,
  `value` text DEFAULT NULL,
  `previous_value` text DEFAULT NULL,
  `modified` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `content_blocks`
--

INSERT INTO `content_blocks` (`id`, `parent`, `slug`, `label`, `description`, `type`, `value`, `previous_value`, `modified`) VALUES
(1, 'global', 'website-title', 'Website Title', 'Shown on the home page, as well as any tabs in the users browser.', 'text', 'ugie-cake/cakephp-content-blocks-example-app', NULL, '2025-11-02 13:08:57'),
(2, 'global', 'logo', 'Logo', 'Shown in the centre of the home page, and also in the top corner of all administration pages.', 'image', NULL, NULL, '2025-11-02 13:08:57'),
(3, 'home', 'home-content', 'Home Page Content', 'The main content shown in the centre of the home page.', 'html', '<p>Example app showcasing the <code>ugie-cake/cakephp-content-blocks</code> plugin.</p>', NULL, '2025-11-02 13:08:57'),
(4, 'home', 'copyright-message', 'Copyright Message', 'Copyright information shown at the bottom of the home page.', 'text', '(c) Copyright 2023, enter copyright owner here.', NULL, '2025-11-02 13:08:57');

-- --------------------------------------------------------

--
-- Table structure for table `content_blocks_phinxlog`
--

CREATE TABLE `content_blocks_phinxlog` (
  `version` bigint(20) NOT NULL,
  `migration_name` varchar(100) DEFAULT NULL,
  `start_time` timestamp NULL DEFAULT NULL,
  `end_time` timestamp NULL DEFAULT NULL,
  `breakpoint` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `content_blocks_phinxlog`
--

INSERT INTO `content_blocks_phinxlog` (`version`, `migration_name`, `start_time`, `end_time`, `breakpoint`) VALUES
(20230402063959, 'ContentBlocksMigration', '2025-10-26 22:20:03', '2025-10-26 22:20:03', 0);

-- --------------------------------------------------------

--
-- Table structure for table `guardians_participants`
--

CREATE TABLE `guardians_participants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `relationship` varchar(32) DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `guardians_participants`
--

INSERT INTO `guardians_participants` (`id`, `account_id`, `participant_id`, `relationship`, `created`) VALUES
(7, 26, 35, '', '2025-09-11 01:30:43'),
(9, 26, 20, 'dad', '2025-09-11 11:01:08'),
(10, 22, 29, 'aaa', '2025-09-14 06:18:24'),
(11, 22, 36, 'sadkjjk', '2025-09-14 08:51:01'),
(12, 22, 37, 'aaa', '2025-09-16 15:11:29'),
(13, 22, 34, 'aaa', '2025-09-16 19:49:17'),
(14, 22, 24, 'mom', '2025-09-17 02:34:33'),
(15, 30, 20, 'Dad', '2025-11-20 15:28:47'),
(16, 30, 29, 'Dad', '2025-11-20 15:28:51');

-- --------------------------------------------------------

--
-- Table structure for table `ndis_goals`
--

CREATE TABLE `ndis_goals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `created_by_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `edit_log` mediumtext DEFAULT NULL,
  `status` enum('planned','in_progress','completed','on_hold') NOT NULL DEFAULT 'planned',
  `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'medium',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `target_date` date DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `show_on_dashboard` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ndis_goals`
--

INSERT INTO `ndis_goals` (`id`, `participant_id`, `created_by_id`, `title`, `description`, `edit_log`, `status`, `difficulty`, `is_archived`, `target_date`, `created`, `modified`, `show_on_dashboard`) VALUES
(31, 34, 21, 'Sadasuihduiajhdsiweweqe', 'asdmajikhdjsakhdka', NULL, 'completed', 'medium', 0, '2025-09-21', '2025-09-21 12:15:41', '2025-11-20 18:17:52', 0),
(32, 34, 21, 'Sadhajhsdjahdksa', 'sadakopdjakljdklahfuisgfyugfyia', NULL, 'completed', 'medium', 0, '2025-09-28', '2025-09-21 12:26:12', '2025-11-20 18:25:32', 0),
(42, 20, 21, 'G2H', 'sdaikhjsdjia', NULL, 'completed', 'medium', 0, '2025-09-22', '2025-09-22 00:54:53', '2025-11-20 18:10:37', 0),
(43, 20, 21, 'G3', 'fdsjfioksjfd', NULL, 'completed', 'medium', 0, '2025-09-24', '2025-09-22 00:55:06', '2025-11-20 17:00:14', 0),
(51, 29, 27, 'Asdasdas', ',mk', NULL, 'completed', 'easy', 0, NULL, '2025-11-20 09:33:18', '2025-11-20 17:57:18', 0),
(53, 29, 27, 'Asdasds', 'asdasdas', NULL, 'completed', 'easy', 0, NULL, '2025-11-20 15:38:23', '2025-11-20 16:55:44', 1),
(54, 20, 27, 'A', '', NULL, 'completed', 'easy', 0, NULL, '2025-11-20 18:26:20', '2025-11-20 18:26:31', 0),
(55, 34, 27, 'A', '', NULL, 'completed', 'easy', 0, NULL, '2025-11-20 18:34:04', '2025-11-20 18:34:18', 0),
(56, 36, 27, 'A', 'a', NULL, 'completed', 'easy', 0, NULL, '2025-11-20 18:39:33', '2025-11-20 18:39:46', 0),
(57, 35, 27, 'A', 'a', NULL, 'planned', 'easy', 0, NULL, '2025-11-20 18:41:06', '2025-11-20 18:41:06', 0),
(58, 29, 27, 'A', 'a', NULL, 'completed', 'easy', 0, NULL, '2025-11-20 18:41:22', '2025-11-20 18:41:41', 0),
(59, 33, 27, 'A', 'a', NULL, 'completed', 'easy', 0, NULL, '2025-11-20 18:42:57', '2025-11-20 18:43:07', 0);

-- --------------------------------------------------------

--
-- Table structure for table `news_events`
--

CREATE TABLE `news_events` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(160) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `body` mediumtext NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `image_alt` varchar(160) DEFAULT NULL,
  `kind` enum('news','event') NOT NULL DEFAULT 'news',
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news_events`
--

INSERT INTO `news_events` (`id`, `title`, `slug`, `body`, `image_path`, `image_alt`, `kind`, `created`, `modified`) VALUES
(1, 'News 1', 'news_1', 'Test News', 'news/1760780980-news_1.jpg', 'News 1', 'news', '2025-10-18 20:49:40', '2025-10-19 18:47:46'),
(2, 'zxcdxzczxczx', 'zxcdxzczxczx', 'sadasdasd', 'news/1760869226-zxcdxzczxczx.png', '', 'news', '2025-10-18 22:42:21', '2025-10-19 21:20:26'),
(4, 'dgsgdsfsdf', 'sddfdsfsdfsdf', 'sdfSDFSDFDSf', 'news/1760789663-sddfdsfsdfsdf.jpg', 'dgsgdsfsdf', 'news', '2025-10-18 23:14:23', '2025-10-19 18:47:46'),
(5, 'as', 'as', 'a', NULL, '', 'news', '2025-11-20 19:09:58', '2025-11-20 19:09:58'),
(6, '3', 'asdasdasasaad-asd-asdsaas', 'asdasda', NULL, 'a', 'news', '2025-11-20 19:18:02', '2025-11-20 19:18:02');

-- --------------------------------------------------------

--
-- Table structure for table `participant_support_workers`
--

CREATE TABLE `participant_support_workers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `participant_support_workers`
--

INSERT INTO `participant_support_workers` (`id`, `participant_id`, `account_id`, `start_date`, `end_date`, `created`, `modified`) VALUES
(19, 33, 28, '2025-09-17', '2025-09-30', '2025-09-17 05:15:44', '2025-09-17 05:15:44'),
(20, 29, 32, '2025-09-17', '2025-09-30', '2025-09-17 05:18:11', '2025-09-17 05:18:11'),
(22, 34, 21, '2025-09-21', '2025-09-30', '2025-09-21 05:34:30', '2025-09-21 05:34:30'),
(24, 20, 21, '2025-09-21', '2025-09-30', '2025-09-21 11:16:32', '2025-09-21 11:16:32'),
(25, 36, 28, '2025-11-20', NULL, '2025-11-20 06:12:28', '2025-11-20 06:12:28'),
(26, 29, 28, '2025-11-20', NULL, '2025-11-20 06:12:37', '2025-11-20 06:12:37'),
(27, 20, 28, '2025-11-20', NULL, '2025-11-20 06:13:10', '2025-11-20 06:13:10'),
(28, 37, 32, '2025-11-20', NULL, '2025-11-20 10:30:05', '2025-11-20 10:30:05'),
(30, 36, 21, '2025-11-20', NULL, '2025-11-20 11:09:25', '2025-11-20 11:09:25');

-- --------------------------------------------------------

--
-- Table structure for table `phinxlog`
--

CREATE TABLE `phinxlog` (
  `version` bigint(20) NOT NULL,
  `migration_name` varchar(100) DEFAULT NULL,
  `start_time` timestamp NULL DEFAULT NULL,
  `end_time` timestamp NULL DEFAULT NULL,
  `breakpoint` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `photos`
--

CREATE TABLE `photos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `progress_updates`
--

CREATE TABLE `progress_updates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `start_time` time DEFAULT NULL,
  `finish_time` time DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `support_provided` text DEFAULT NULL,
  `overall_wellbeing` text DEFAULT NULL,
  `progress_toward_goals` text DEFAULT NULL,
  `concerns` text DEFAULT NULL,
  `action_taken` text DEFAULT NULL,
  `next_steps` text DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `activity_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `progress_updates`
--

INSERT INTO `progress_updates` (`id`, `participant_id`, `account_id`, `start_time`, `finish_time`, `title`, `support_provided`, `overall_wellbeing`, `progress_toward_goals`, `concerns`, `action_taken`, `next_steps`, `created`, `modified`, `activity_id`) VALUES
(12, 34, 21, '17:11:00', '21:11:00', 'hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', '2025-11-18 00:47:18', '2025-11-18 00:47:18', 36),
(14, 34, 21, '00:14:00', '06:14:00', 'hello hello hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', 'hello hello hello', '2025-11-18 01:16:55', '2025-11-18 01:16:55', 37);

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
  ADD UNIQUE KEY `idx_activity_times` (`start_time`,`finish_time`),
  ADD KEY `idx_act_goal` (`goal_id`),
  ADD KEY `idx_act_participant` (`participant_id`),
  ADD KEY `fk_act_account` (`account_id`);

--
-- Indexes for table `content_blocks`
--
ALTER TABLE `content_blocks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `content_blocks_phinxlog`
--
ALTER TABLE `content_blocks_phinxlog`
  ADD PRIMARY KEY (`version`);

--
-- Indexes for table `guardians_participants`
--
ALTER TABLE `guardians_participants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_gp_participant` (`participant_id`),
  ADD KEY `fk_gp_account` (`account_id`);

--
-- Indexes for table `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_goals_participant` (`participant_id`),
  ADD KEY `idx_goals_pid_archived` (`participant_id`,`is_archived`);

--
-- Indexes for table `news_events`
--
ALTER TABLE `news_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_news_events_slug` (`slug`);

--
-- Indexes for table `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_psw_account` (`participant_id`,`account_id`,`start_date`),
  ADD KEY `fk_psw_account` (`account_id`);

--
-- Indexes for table `phinxlog`
--
ALTER TABLE `phinxlog`
  ADD PRIMARY KEY (`version`);

--
-- Indexes for table `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_photos_participant` (`participant_id`);

--
-- Indexes for table `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pu_participant` (`participant_id`),
  ADD KEY `fk_pu_account` (`account_id`),
  ADD KEY `idx_activity_id` (`activity_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `content_blocks`
--
ALTER TABLE `content_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `guardians_participants`
--
ALTER TABLE `guardians_participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `ndis_goals`
--
ALTER TABLE `ndis_goals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `news_events`
--
ALTER TABLE `news_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `photos`
--
ALTER TABLE `photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `progress_updates`
--
ALTER TABLE `progress_updates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `fk_act_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_goal` FOREIGN KEY (`goal_id`) REFERENCES `ndis_goals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `guardians_participants`
--
ALTER TABLE `guardians_participants`
  ADD CONSTRAINT `fk_gp_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gp_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD CONSTRAINT `fk_goals_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  ADD CONSTRAINT `fk_psw_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_psw_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `photos`
--
ALTER TABLE `photos`
  ADD CONSTRAINT `fk_photos_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD CONSTRAINT `fk_pu_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pu_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
