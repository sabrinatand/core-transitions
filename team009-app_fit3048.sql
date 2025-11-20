-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 20, 2025 at 03:05 PM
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
(9, 'zhangluhann@gmail.com', '$2y$10$vXOnGVe.EuQt8G0y.Scx.eQYPebfdiL/VtcgO8uEZY9vdVI1IhkjC', '', '', NULL, NULL, 'admin', 0, 1, '2025-08-10 17:23:06', '2025-11-20 00:18:22', NULL, NULL, NULL),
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
(37, 'example16@gmail.com', '$2y$10$W33Uoxd//4uq5gKCOa4BUOmqSQoxwV9vi2GgnJlVh.gzFJtLZvabC', 'KKKK', 'NNNN', NULL, NULL, 'participant', 0, 0, '2025-09-14 07:14:21', '2025-11-20 23:49:56', '2002-02-15', 'asdjahsddjk', 'saduijakhsdkja'),
(38, 'example7@gmail.com', '$2y$10$TANrEnDK36q4sABUUDH6..tynO3Meyw7S0ysf2FKPYX9l9kZGuYWO', 'Nathan', 'jims', NULL, NULL, 'supportworker', 0, 1, '2025-09-15 17:14:22', '2025-09-15 17:14:22', NULL, '', ''),
(39, 'example@gmail.com', '$2y$10$5Kaonz247HN5kThTix.6OOg8MNCF5yd4fk9MK8peUM2F58g5LqHhG', 'Nathan', 'Johnson', NULL, NULL, 'guardian', 0, 1, '2025-11-19 02:35:06', '2025-11-19 02:35:06', NULL, '', ''),
(40, 'jane.smith1@example.com', '$2y$10$s60AtkoD8WIen9uLa3Vy.uCn/f34kywCtlTvWX9LgFJxG8Q9cJx0u', 'Nathan', 'Johnson', NULL, NULL, 'participant', 0, 1, '2025-11-20 16:05:52', '2025-11-20 16:05:52', '2025-11-01', 'dasda', 'asdasd'),
(41, 'examplee@gmail.com', '$2y$10$Z8apvtLE5HSrUEWr3oP8Ze40dBimdZ.sktFaiUgesWViMHmSY5FmC', 'Bob', 'Gallagher', NULL, NULL, 'participant', 0, 1, '2025-11-20 23:49:52', '2025-11-20 23:49:52', '2004-06-20', 'sqqwdfqefqef', 'qwfqfe22qef');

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
(36, 35, 34, 21, '17:11:00', '21:11:00', 'a', 'done', NULL, 'sadaiuydsuiayduiaaaaa', 'adsaduahh', '2025-11-30', 0, '2025-09-21 15:11:05', '2025-11-19 14:23:03'),
(37, 35, 34, 21, '00:14:00', '06:14:00', 'a2', 'done', NULL, 'shadjsagdjasjhdgbjha', 'adsaduah', '2025-11-20', 0, '2025-11-18 00:14:17', '2025-11-19 14:22:47'),
(38, 41, 20, 21, '00:26:00', '05:26:00', 'testttt', 'done', NULL, 'hello', 'adsaduah', '2025-11-21', 0, '2025-11-18 00:26:48', '2025-11-19 09:00:57'),
(39, 45, 20, 21, '02:23:00', '05:23:00', 'oioioioi', 'done', NULL, 'sadhuiahdua', 'adsaduah', '2025-11-07', 0, '2025-11-18 01:23:25', '2025-11-19 04:42:10'),
(40, 48, 36, 21, '05:50:00', '05:52:00', 'jjjjjj', 'done', NULL, 'sadhnakjhdkjahdkajd', 'adsaduah', '2025-11-21', 0, '2025-11-19 05:46:47', '2025-11-19 09:00:48'),
(41, 36, 34, 21, '14:31:00', '14:34:00', 'hhhh', 'scheduled', NULL, 'dsadjagdhjas', 'adsaduah', '2025-11-22', 0, '2025-11-19 14:31:28', '2025-11-19 14:31:28'),
(42, 36, 34, 21, '14:34:00', '18:32:00', 'tytyty', 'done', '2025-11-20 23:48:38', 'dasdnhuiahdiusa', 'adsaduah', '2025-11-23', 0, '2025-11-19 14:32:11', '2025-11-20 23:48:38');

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
(14, 22, 24, 'mom', '2025-09-17 02:34:33');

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
(30, 34, 21, 'Sadasuihduiajhdsi', 'asdmajikhdjsakhdka', NULL, 'planned', 'medium', 0, '2025-09-21', '2025-09-21 12:12:08', '2025-09-21 12:12:08', 0),
(31, 34, 21, 'Sadasuihduiajhdsiweweqe', 'asdmajikhdjsakhdka', NULL, 'planned', 'medium', 0, '2025-09-21', '2025-09-21 12:15:41', '2025-09-21 12:15:41', 0),
(32, 34, 21, 'Sadhajhsdjahdksa', 'sadakopdjakljdklahfuisgfyugfyia', NULL, 'in_progress', 'medium', 0, '2025-09-28', '2025-09-21 12:26:12', '2025-09-21 12:26:12', 0),
(35, 34, 21, 'Jdshfjhajkk', 'sadaiojdoiajd', NULL, 'completed', 'medium', 0, '2025-09-21', '2025-09-21 13:05:18', '2025-11-19 14:23:08', 1),
(36, 34, 21, 'Tttt1', 'sadjiahgdihsagidgha', NULL, 'in_progress', 'medium', 0, '2025-09-21', '2025-09-21 13:06:24', '2025-09-21 14:36:52', 1),
(41, 20, 21, 'G1', 'asdasiodjoa', NULL, 'in_progress', 'medium', 1, '2025-09-22', '2025-09-22 00:54:42', '2025-11-18 00:29:36', 1),
(42, 20, 21, 'G2', 'sdaikhjsdjia', NULL, 'planned', 'medium', 0, '2025-09-22', '2025-09-22 00:54:53', '2025-11-19 11:43:57', 0),
(43, 20, 21, 'G3', 'fdsjfioksjfd', NULL, 'in_progress', 'medium', 0, '2025-09-24', '2025-09-22 00:55:06', '2025-09-22 00:55:06', 0),
(44, 20, 21, 'G4', 'dasdkkajdka', NULL, 'on_hold', 'medium', 0, '2025-09-22', '2025-09-22 00:55:22', '2025-09-22 00:55:22', 0),
(45, 20, 21, 'G5', 'hsajhdjahksdjkalj', NULL, 'completed', 'hard', 0, '2025-09-30', '2025-09-22 00:55:40', '2025-11-19 03:33:03', 0),
(46, 36, 21, 'T1', 'dsadoajdopp', NULL, 'planned', 'medium', 1, '2025-09-23', '2025-09-22 01:00:53', '2025-11-18 00:20:51', 0),
(47, 35, 9, 'Hello', 'asdhakjhdjkashdjkashdkjsa', NULL, 'planned', 'easy', 0, '2025-11-20', '2025-11-18 00:22:37', '2025-11-18 00:22:37', 0),
(48, 36, 9, 'Hello', 'asdjhagdjhagdjha', NULL, 'in_progress', 'medium', 0, '2025-11-22', '2025-11-19 05:46:19', '2025-11-19 09:00:48', 1);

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
(4, 'dgsgdsfsdf', 'sddfdsfsdfsdf', 'sdfSDFSDFDSf', 'news/1760789663-sddfdsfsdfsdf.jpg', 'dgsgdsfsdf', 'news', '2025-10-18 23:14:23', '2025-10-19 18:47:46');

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
(25, 36, 21, '2025-11-19', '2025-11-23', '2025-11-19 05:44:53', '2025-11-19 05:44:53'),
(26, 36, 32, '2025-11-08', '2025-11-29', '2025-11-20 23:50:15', '2025-11-20 23:50:15');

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `content_blocks`
--
ALTER TABLE `content_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `guardians_participants`
--
ALTER TABLE `guardians_participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `ndis_goals`
--
ALTER TABLE `ndis_goals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `news_events`
--
ALTER TABLE `news_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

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
-- Constraints for table `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD CONSTRAINT `fk_pu_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pu_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
