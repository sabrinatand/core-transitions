-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- 主机： 127.0.0.1
-- 生成日期： 2025-10-18 14:12:01
-- 服务器版本： 10.4.32-MariaDB
-- PHP 版本： 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `team009-app_fit3048`
--

-- --------------------------------------------------------

--
-- 表的结构 `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(180) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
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
-- 转存表中的数据 `accounts`
--

INSERT INTO `accounts` (`id`, `email`, `password`, `first_name`, `last_name`, `reset_token`, `reset_token_expiry`, `role`, `is_super_admin`, `is_active`, `created`, `modified`, `date_of_birth`, `diagnosis`, `notes`) VALUES
(9, 'zhangluhann@gmail.com', '$2y$10$kumupJbLsD.stU7fPR9QEOTNyr4oLEko1kcU6X4SdWW7dRWBmvPBi', NULL, NULL, '2d1c29b227bf0fb9d69a6825c61f27ed5a5a1c9f647c9004e1d5a495b9fbeaba', '2025-10-09 01:48:50', 'admin', 0, 1, '2025-08-10 17:23:06', '2025-10-09 01:33:50', NULL, NULL, NULL),
(11, 'zluh0001@student.monash.edu', '$2y$10$R2w5pA1C32idn1h2zFo0COKpCxSAJvs4e8L7UdIJDeU0FPBgKjLgq', NULL, NULL, NULL, NULL, 'admin', 1, 1, '2025-08-10 17:32:29', '2025-08-11 03:33:11', NULL, NULL, NULL),
(12, 'leoy01101@gmail.com', '$2y$12$cLeWbE.BbkjjGK2j2kgPTeUCmdgjFDIde3P3hnOguUJBJxjokNJsC', NULL, NULL, '6a7f60a63ac1cbb5bfc3db128bf8fd777a130778604ba2e425efb79a795b3a9a', '2025-08-21 11:53:45', 'admin', 0, 1, '2025-08-13 12:15:13', '2025-08-21 11:38:45', NULL, NULL, NULL),
(13, 'leoy0110@gmail.com', '$2y$12$K8Lx3KLqsKneaIeiFIBAIuUP6nZken7rKeDw49tkuBgFDt31lLQQC', NULL, NULL, NULL, NULL, 'admin', 0, 1, '2025-08-13 13:16:07', '2025-08-13 13:16:07', NULL, NULL, NULL),
(20, 'zhangluhannp@gmail.com', '$2y$10$g4v5YseUop80W19kLRvECeRauLQyvfxDZjWllPnsRkRo93NC/ml7q', 'Lulu', 'Zhang', NULL, NULL, 'participant', 0, 1, '2025-08-16 16:20:11', '2025-09-11 11:27:38', '2004-02-08', 'henan', 'zhong'),
(21, 'zhangluhanns@gmail.com', '$2y$10$Yuda4mWWe0kaGDA9a3R8RebhWeIKCxvHB0YI/c6xn5Zx9lyNT3P6O', 'Lululu', 'Han', NULL, NULL, 'supportworker', 0, 1, '2025-08-16 16:20:44', '2025-09-15 19:44:15', NULL, '', ''),
(22, 'zhangluhanng@gmail.com', '$2y$10$dB7Z5XAEWABEKFgMewQc4eITkN0h6nfXqTHmty4TW2SqF9uYIFT72', NULL, NULL, NULL, NULL, 'guardian', 0, 1, '2025-08-16 16:21:48', '2025-08-16 16:21:48', NULL, NULL, NULL),
(24, 'zhangluhannp2@gmail.com', '$2y$10$kIPvU0i0I2mOMyVTqpbbzuKINZZbzyONJCc6eW7vWBn/TbkJIul5K', 'Luhan', 'Zhang', NULL, NULL, 'participant', 0, 1, '2025-08-17 04:09:17', '2025-09-11 01:05:07', '2004-08-20', 'Tiangou', 'Wow'),
(26, 'guar@guar.com', '$2y$12$IsWKk7Ksax39oUlZIs/nYeNeb/PFXioVe9WPkjDOuUwIa05RcNo72', NULL, NULL, NULL, NULL, 'guardian', 0, 1, '2025-08-19 03:22:19', '2025-08-19 03:22:19', NULL, NULL, NULL),
(27, 'martinvok14@gmail.com', '$2y$10$gXUBo87II7.LivOSlMWcu.7vrknHPV.Kms31YVKdGJ.5saGm33k3e', NULL, NULL, NULL, NULL, 'admin', 0, 1, '2025-08-31 17:09:50', '2025-08-31 17:09:50', NULL, NULL, NULL),
(28, 'support@martin.com', '$2y$10$b19.t3du6L4iJ9HA1I0cDe8kmmRcb20MM6kaLMA1Z1yqU4RF4CFxC', 'Martin', 'M', NULL, NULL, 'supportworker', 0, 1, '2025-08-31 17:10:31', '2025-09-15 19:45:04', NULL, '', ''),
(29, 'participant@martin.com', '$2y$10$.dt0OhoDUajh1zuaWIxsG.S.yaVQ/DOaBtMQ2OGPxcGtMRSK9tQCS', 'Martin', 'Par', NULL, NULL, 'participant', 0, 1, '2025-08-31 17:11:06', '2025-09-11 01:17:51', '2001-02-12', 'Mar', 'Tin'),
(30, 'guardian@martin.com', '$2y$10$ju9DOtNDmsyGun4YNjWv6OPEIJVN74FEwAPRa23y/s9PTVSnUy0kW', NULL, NULL, NULL, NULL, 'guardian', 0, 1, '2025-08-31 17:11:30', '2025-08-31 17:12:15', NULL, NULL, NULL),
(31, 'test@test2.com', '$2y$10$Mb5AcQGzfQ1hIYC3K8Ouee6ueDUWGtNNIjYQx7E1IjKsce1i8vaCu', NULL, NULL, NULL, NULL, 'admin', 0, 1, '2025-08-31 17:13:37', '2025-08-31 17:13:37', NULL, NULL, NULL),
(32, 'jane.smith@example.com', '$2y$10$Jyl7CZ2u5cPmtoyYtOWcpODkWNuI3UJwPAhTATV4zJ8o/8jJOVoBK', 'Janee', 'Smith', NULL, NULL, 'supportworker', 0, 1, '2025-09-08 02:35:02', '2025-10-03 06:07:48', NULL, '', ''),
(33, 'example14@gmail.com', '$2y$10$IKbZVwp7uF51oBKrWStTjOA5izAxanS7d4aK/SA6vX/HZIysM1y6W', 'Sadhkj', 'Ccccc', NULL, NULL, 'participant', 0, 1, '2025-09-08 02:37:20', '2025-09-11 11:28:05', '2001-01-01', '2001', '2001'),
(34, 'peterparker@gmail.com', '$2y$12$ERQv4jds3IzLXYyrZRRw6uIuBG4RirYx2lPzAcAhc0Icc35Op7CX2', 'Peter', 'Parker', NULL, NULL, 'participant', 0, 1, '2025-09-10 23:40:31', '2025-09-10 23:40:31', '2003-01-10', 'Spider Man', 'red'),
(35, 'leo@gmail.com', '$2y$12$brxCapY6CDDfHZp79e5WWO9whZyoNlauE1Fu0tw4yASPgvBl1KIN.', 'Licheng', 'Yang', NULL, NULL, 'participant', 0, 1, '2025-09-11 01:17:07', '2025-09-11 01:17:07', '2003-01-10', 'Leo', 'Yang'),
(36, 'example9@gmail.com', '$2y$10$YAz3OzvjkQzcAbD/YXWvh.J6UFTMHJfrElW/KLj3mNs9vBDgzdP6q', 'hhhh', 'bbbb', NULL, NULL, 'participant', 0, 1, '2025-09-14 07:09:21', '2025-09-14 07:09:21', '2005-02-08', 'sahdkjashdka', 'sadkalsjhdlkadj'),
(37, 'example16@gmail.com', '$2y$10$W33Uoxd//4uq5gKCOa4BUOmqSQoxwV9vi2GgnJlVh.gzFJtLZvabC', 'KKKK', 'NNNN', NULL, NULL, 'participant', 0, 1, '2025-09-14 07:14:21', '2025-09-14 07:14:21', '2002-02-15', 'asdjahsddjk', 'saduijakhsdkja'),
(38, 'example7@gmail.com', '$2y$10$TANrEnDK36q4sABUUDH6..tynO3Meyw7S0ysf2FKPYX9l9kZGuYWO', 'Nathan', 'jims', NULL, NULL, 'supportworker', 0, 1, '2025-09-15 17:14:22', '2025-09-15 17:14:22', NULL, '', '');

-- --------------------------------------------------------

--
-- 表的结构 `activities`
--

CREATE TABLE `activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `goal_id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `finish_time` time DEFAULT NULL,
  `title` varchar(120) NOT NULL,
  `status` enum('scheduled','in_progress','done','cancelled','on_hold') NOT NULL DEFAULT 'done',
  `occurred_at` datetime DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `activity_date` date NOT NULL,
  `is_milestone` tinyint(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT '1 = this Activity represents a milestone',
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 转存表中的数据 `activities`
--

INSERT INTO `activities` (`id`, `goal_id`, `participant_id`, `account_id`, `start_time`, `finish_time`, `title`, `status`, `occurred_at`, `description`, `location`, `activity_date`, `is_milestone`, `created`, `modified`) VALUES
(36, 35, 34, 21, '17:11:01', '21:11:03', 'a', 'done', NULL, 'sadaiuydsuiayduia', 'adsaduah', '2025-09-21', 0, '2025-09-21 15:11:05', '2025-09-21 15:11:05'),
(37, 41, 20, 21, '00:23:54', '23:23:56', 'add activity d', 'done', NULL, 'dhshdjahsjddhajhdsakj', 'bbbbbbbbbbbbbb', '2025-10-31', 0, '2025-09-22 20:23:58', '2025-10-12 00:29:04'),
(38, 41, 20, 21, '20:48:52', '23:48:53', 'TT2', 'done', NULL, 'dsnajdnjka', 'sadsadsafgsdgg', '2025-09-22', 1, '2025-09-22 20:48:56', '2025-09-25 00:57:04'),
(39, 50, 36, 21, '06:57:09', '09:57:11', 'haha', 'in_progress', NULL, 'dsagdauh', 'adsaduah', '2025-10-04', 0, '2025-09-25 05:57:13', '2025-09-25 05:57:13'),
(40, 46, 36, 21, '07:06:01', '09:06:25', 'saduhauoo', 'done', NULL, 'sdajoujjshdkah', 'adsaduah', '2025-10-06', 0, '2025-10-03 08:17:02', '2025-10-05 21:17:44'),
(41, 46, 36, 21, '08:17:45', '10:17:47', 'jhdajka', '', NULL, 'dsaiuhiua', 'asdkjadiaid', '2025-10-04', 0, '2025-10-03 08:18:04', '2025-10-18 10:03:38'),
(44, 42, 20, 21, '02:30:24', '10:30:25', 'sjadhajkshdkj', 'on_hold', NULL, 'sadnhjkaikshduiahnd', 'sdanhdjas', '2025-11-15', 0, '2025-10-12 00:30:27', '2025-10-18 10:14:00'),
(64, 30, 34, 21, '00:43:00', '04:43:00', 'kkkk', 'on_hold', NULL, 'helloppppppppp', 'dasd', '2025-10-18', 0, '2025-10-15 23:43:23', '2025-10-18 21:49:15'),
(65, 30, 34, 21, '04:45:00', '16:45:00', 'asdhjakdshkaj', 'in_progress', NULL, 'hadsjkhkajhdjka', 'daisdiaysh', '2025-10-19', 0, '2025-10-16 03:46:04', '2025-10-18 21:37:49');

-- --------------------------------------------------------

--
-- 表的结构 `badges`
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
-- 表的结构 `guardians_participants`
--

CREATE TABLE `guardians_participants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `relationship` varchar(32) DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- 转存表中的数据 `guardians_participants`
--

INSERT INTO `guardians_participants` (`id`, `account_id`, `participant_id`, `relationship`, `created`) VALUES
(7, 26, 35, '', '2025-09-11 01:30:43'),
(9, 26, 20, 'dad', '2025-09-11 11:01:08'),
(10, 22, 29, 'aaa', '2025-09-14 06:18:24'),
(11, 22, 36, 'sadkjjk', '2025-09-14 08:51:01'),
(12, 22, 37, 'aaa', '2025-09-16 15:11:29'),
(13, 22, 34, 'aaa', '2025-09-16 19:49:17'),
(14, 22, 24, 'mom', '2025-09-17 02:34:33'),
(15, 26, 24, 'aaa', '2025-09-22 12:35:01'),
(16, 22, 20, 'dad', '2025-09-24 23:17:25');

-- --------------------------------------------------------

--
-- 表的结构 `messages`
--

CREATE TABLE `messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `receiver_id` bigint(20) UNSIGNED NOT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `text` text NOT NULL,
  `attachment_url` varchar(255) DEFAULT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- 表的结构 `ndis_goals`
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
-- 转存表中的数据 `ndis_goals`
--

INSERT INTO `ndis_goals` (`id`, `participant_id`, `created_by_id`, `title`, `description`, `edit_log`, `status`, `difficulty`, `is_archived`, `target_date`, `created`, `modified`, `show_on_dashboard`) VALUES
(30, 34, 21, 'Sadasuihduiajhdsi', 'asdmajikhdjsakhdka', NULL, 'planned', 'medium', 1, '2025-09-21', '2025-09-21 12:12:08', '2025-10-18 21:17:35', 0),
(31, 34, 21, 'Sadasuihduiajhdsiweweqe', 'asdmajikhdjsakhdka', NULL, 'planned', 'medium', 0, '2025-09-21', '2025-09-21 12:15:41', '2025-09-21 12:15:41', 0),
(32, 34, 21, 'Sadhajhsdjahdksa', 'sadakopdjakljdklahfuisgfyugfyia', NULL, 'in_progress', 'medium', 0, '2025-09-28', '2025-09-21 12:26:12', '2025-09-21 12:26:12', 0),
(35, 34, 21, 'Jdshfjhajk', 'sadaiojdoiajd', NULL, 'planned', 'medium', 0, '2025-09-21', '2025-09-21 13:05:18', '2025-09-24 16:38:33', 0),
(41, 20, 21, 'G1', 'asdasiodjoa', NULL, 'in_progress', 'medium', 0, '2025-09-22', '2025-09-22 00:54:42', '2025-10-18 21:13:29', 1),
(42, 20, 21, 'G2', 'sdaikhjsdjia', NULL, 'planned', 'medium', 0, '2025-09-22', '2025-09-22 00:54:53', '2025-10-18 21:16:53', 1),
(43, 20, 21, 'G3', 'fdsjfioksjfd', NULL, 'in_progress', 'medium', 0, '2025-09-24', '2025-09-22 00:55:06', '2025-10-18 20:25:34', 1),
(44, 20, 21, 'G4', 'dasdkkajdka', NULL, 'on_hold', 'medium', 0, '2025-09-22', '2025-09-22 00:55:22', '2025-10-18 20:25:38', 1),
(45, 20, 21, 'G5', 'hsajhdjahksdjkalj', NULL, 'planned', 'hard', 0, '2025-09-30', '2025-09-22 00:55:40', '2025-10-18 19:48:02', 1),
(46, 36, 21, 'T1', 'dsadoajdop', NULL, 'planned', 'medium', 1, '2025-09-23', '2025-09-22 01:00:53', '2025-10-18 21:03:38', 1),
(47, 36, 9, 'T2', 'dsadhauishgdiua', NULL, 'in_progress', 'medium', 0, '2025-09-26', '2025-09-25 05:19:09', '2025-10-18 20:27:06', 1),
(48, 36, 9, 'T3', 'dsjahgdsua', NULL, 'planned', 'medium', 0, '2025-09-30', '2025-09-25 05:19:36', '2025-09-25 05:19:36', 0),
(49, 36, 9, 'T4', 'sdaajshdjisahj', NULL, 'in_progress', 'medium', 1, '2025-09-29', '2025-09-25 05:19:51', '2025-09-25 05:24:45', 0),
(50, 36, 9, 'T5', 'sadaisjhdiahdjsahjk', NULL, 'planned', 'medium', 1, '2025-09-28', '2025-09-25 05:20:05', '2025-10-11 02:55:20', 0),
(51, 34, 21, 'Hhhhhhhhhh', 'dsadasd', NULL, 'planned', 'medium', 0, '2025-10-03', '2025-09-25 05:23:38', '2025-10-11 02:56:00', 0),
(52, 36, 21, 'Yyy', 'dsaduaydiusy', NULL, '', 'medium', 1, '2025-10-10', '2025-09-25 05:41:14', '2025-09-25 05:41:27', 0),
(53, 36, 21, 'Tiangou', 'leo', NULL, '', 'medium', 0, '2025-09-26', '2025-09-25 05:42:23', '2025-10-11 02:55:28', 0),
(54, 36, 21, 'Dsa', 'sdajdaikjhhd', NULL, 'in_progress', 'medium', 0, '2025-09-27', '2025-09-25 05:44:54', '2025-10-18 21:03:18', 0);

-- --------------------------------------------------------

--
-- 表的结构 `participant_rewards`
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
-- 表的结构 `participant_support_workers`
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
-- 转存表中的数据 `participant_support_workers`
--

INSERT INTO `participant_support_workers` (`id`, `participant_id`, `account_id`, `start_date`, `end_date`, `created`, `modified`) VALUES
(19, 33, 28, '2025-09-17', '2025-09-30', '2025-09-17 05:15:44', '2025-09-17 05:15:44'),
(20, 29, 32, '2025-09-17', '2025-09-30', '2025-09-17 05:18:11', '2025-09-17 05:18:11'),
(22, 34, 21, '2025-09-21', '2025-09-30', '2025-09-21 05:34:30', '2025-09-21 05:34:30'),
(25, 36, 21, '2025-10-03', '2025-10-31', '2025-10-03 23:39:38', '2025-10-03 23:39:38'),
(26, 37, 21, '2025-10-07', '2025-10-31', '2025-10-06 01:36:45', '2025-10-06 01:36:45'),
(28, 20, 21, '2025-10-12', '2025-10-31', '2025-10-12 04:03:35', '2025-10-12 04:03:35');

-- --------------------------------------------------------

--
-- 表的结构 `photos`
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
-- 表的结构 `progress_updates`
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
-- 转存表中的数据 `progress_updates`
--

INSERT INTO `progress_updates` (`id`, `participant_id`, `account_id`, `start_time`, `finish_time`, `title`, `support_provided`, `overall_wellbeing`, `progress_toward_goals`, `concerns`, `action_taken`, `next_steps`, `created`, `modified`, `activity_id`) VALUES
(9, 20, 21, '20:23:54', '01:23:56', 'KKKKK', 'sadajkhdsjk', 'asdauhduia', 'sdahdsiujahdkd', 'sadknajklsdnka', 'asdjoaidjsioa', 'asdajhbdihagd', '2025-09-24 23:16:16', '2025-09-24 23:16:16', 37),
(10, 20, 21, '20:48:52', '23:48:53', 'UUUUU', 'sdkhjkdsdhjfkhslkjfh', 'asdoiajdoiasjkdlajslkjdhausjhdjkashdjklahsjkahdjia', 'afnjkanjksndjakndjkasndjksnajkdnajksbfhasbfjhavfgkajksndjikan;kldjmakol;lm ', 'dasdbajkshbdiahwbdhabsjkda.ndjk', 'asdaknsdjkand', 'sadasklndijaskndjsak', '2025-09-25 00:57:29', '2025-09-25 00:57:29', 38);

-- --------------------------------------------------------

--
-- 表的结构 `rewards`
--

CREATE TABLE `rewards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `type` varchar(80) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 转储表的索引
--

--
-- 表的索引 `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_accounts_reset_token` (`reset_token`);

--
-- 表的索引 `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_activity_times` (`start_time`,`finish_time`),
  ADD KEY `idx_act_goal` (`goal_id`),
  ADD KEY `idx_act_participant` (`participant_id`),
  ADD KEY `fk_act_account` (`account_id`);

--
-- 表的索引 `badges`
--
ALTER TABLE `badges`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `guardians_participants`
--
ALTER TABLE `guardians_participants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_gp_participant` (`participant_id`),
  ADD KEY `fk_gp_account` (`account_id`);

--
-- 表的索引 `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_msg_sender` (`sender_id`),
  ADD KEY `idx_msg_receiver` (`receiver_id`),
  ADD KEY `idx_msg_participant` (`participant_id`);

--
-- 表的索引 `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_goals_participant` (`participant_id`),
  ADD KEY `idx_goals_pid_archived` (`participant_id`,`is_archived`);

--
-- 表的索引 `participant_rewards`
--
ALTER TABLE `participant_rewards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_participant_reward` (`reward_id`,`participant_id`),
  ADD KEY `fk_pr_participant` (`participant_id`);

--
-- 表的索引 `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_psw_account` (`participant_id`,`account_id`,`start_date`),
  ADD KEY `fk_psw_account` (`account_id`);

--
-- 表的索引 `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_photos_participant` (`participant_id`);

--
-- 表的索引 `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pu_participant` (`participant_id`),
  ADD KEY `fk_pu_account` (`account_id`),
  ADD KEY `idx_activity_id` (`activity_id`);

--
-- 表的索引 `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`id`);

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- 使用表AUTO_INCREMENT `activities`
--
ALTER TABLE `activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- 使用表AUTO_INCREMENT `badges`
--
ALTER TABLE `badges`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `guardians_participants`
--
ALTER TABLE `guardians_participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- 使用表AUTO_INCREMENT `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `ndis_goals`
--
ALTER TABLE `ndis_goals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- 使用表AUTO_INCREMENT `participant_rewards`
--
ALTER TABLE `participant_rewards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- 使用表AUTO_INCREMENT `photos`
--
ALTER TABLE `photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用表AUTO_INCREMENT `progress_updates`
--
ALTER TABLE `progress_updates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- 使用表AUTO_INCREMENT `rewards`
--
ALTER TABLE `rewards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 限制导出的表
--

--
-- 限制表 `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `fk_act_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_goal` FOREIGN KEY (`goal_id`) REFERENCES `ndis_goals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `guardians_participants`
--
ALTER TABLE `guardians_participants`
  ADD CONSTRAINT `fk_gp_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gp_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD CONSTRAINT `fk_goals_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE;

--
-- 限制表 `participant_rewards`
--
ALTER TABLE `participant_rewards`
  ADD CONSTRAINT `fk_pr_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pr_reward` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  ADD CONSTRAINT `fk_psw_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_psw_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `photos`
--
ALTER TABLE `photos`
  ADD CONSTRAINT `fk_photos_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE;

--
-- 限制表 `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD CONSTRAINT `fk_pu_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pu_account_participant` FOREIGN KEY (`participant_id`) REFERENCES `accounts` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
