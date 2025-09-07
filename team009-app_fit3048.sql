-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- 主机： 127.0.0.1
-- 生成日期： 2025-09-07 19:36:23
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
  `modified` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 转存表中的数据 `accounts`
--

INSERT INTO `accounts` (`id`, `email`, `password`, `first_name`, `last_name`, `reset_token`, `reset_token_expiry`, `role`, `is_super_admin`, `is_active`, `created`, `modified`) VALUES
(9, 'zhangluhann@gmail.com', '$2y$10$kumupJbLsD.stU7fPR9QEOTNyr4oLEko1kcU6X4SdWW7dRWBmvPBi', NULL, NULL, '97a743cb591c3ed18ac3fbeca5ec51f5acaccbfa407ea16a3c1c807efde986cd', '2025-08-13 15:35:29', 'admin', 0, 1, '2025-08-10 17:23:06', '2025-08-13 15:20:29'),
(10, 'test@gmail.com', '$2y$10$5cirs0xgo7hbgIV5L2zfcO9UPZIAB7ZXbNGlGRvrq2f/JQP9rces.', NULL, NULL, NULL, NULL, 'participant', 0, 1, '2025-08-10 17:24:49', '2025-08-10 17:24:49'),
(11, 'zluh0001@student.monash.edu', '$2y$10$R2w5pA1C32idn1h2zFo0COKpCxSAJvs4e8L7UdIJDeU0FPBgKjLgq', NULL, NULL, NULL, NULL, 'admin', 1, 1, '2025-08-10 17:32:29', '2025-08-11 03:33:11'),
(12, 'leoy01101@gmail.com', '$2y$12$cLeWbE.BbkjjGK2j2kgPTeUCmdgjFDIde3P3hnOguUJBJxjokNJsC', NULL, NULL, '6a7f60a63ac1cbb5bfc3db128bf8fd777a130778604ba2e425efb79a795b3a9a', '2025-08-21 11:53:45', 'admin', 0, 1, '2025-08-13 12:15:13', '2025-08-21 11:38:45'),
(13, 'leoy0110@gmail.com', '$2y$12$K8Lx3KLqsKneaIeiFIBAIuUP6nZken7rKeDw49tkuBgFDt31lLQQC', NULL, NULL, NULL, NULL, 'admin', 0, 1, '2025-08-13 13:16:07', '2025-08-13 13:16:07'),
(20, 'zhangluhannp@gmail.com', '$2y$10$g4v5YseUop80W19kLRvECeRauLQyvfxDZjWllPnsRkRo93NC/ml7q', NULL, NULL, NULL, NULL, 'participant', 0, 1, '2025-08-16 16:20:11', '2025-08-16 16:20:11'),
(21, 'zhangluhanns@gmail.com', '$2y$10$Yuda4mWWe0kaGDA9a3R8RebhWeIKCxvHB0YI/c6xn5Zx9lyNT3P6O', NULL, NULL, NULL, NULL, 'supportworker', 0, 1, '2025-08-16 16:20:44', '2025-08-16 16:20:44'),
(22, 'zhangluhanng@gmail.com', '$2y$10$dB7Z5XAEWABEKFgMewQc4eITkN0h6nfXqTHmty4TW2SqF9uYIFT72', NULL, NULL, NULL, NULL, 'guardian', 0, 1, '2025-08-16 16:21:48', '2025-08-16 16:21:48'),
(23, 'example2@gmail.com', '$2y$10$ici91lkliO0eGy6T93IT7ugw0MLA/XgdEt9fNawoUZvLzkuaQ6/YS', NULL, NULL, NULL, NULL, 'participant', 0, 1, '2025-08-17 04:00:32', '2025-08-17 04:00:32'),
(24, 'zhangluhannp2@gmail.com', '$2y$10$kIPvU0i0I2mOMyVTqpbbzuKINZZbzyONJCc6eW7vWBn/TbkJIul5K', NULL, NULL, NULL, NULL, 'participant', 0, 1, '2025-08-17 04:09:17', '2025-08-17 04:09:17'),
(25, 'par@par.com', '$2y$12$OLZvKK/9vppEMqF9W3xfJeZx4Eudkh90jUVw6M33Pd0Qr.et2mlo.', NULL, NULL, NULL, NULL, 'participant', 0, 1, '2025-08-18 14:55:02', '2025-08-18 14:55:02'),
(26, 'guar@guar.com', '$2y$12$IsWKk7Ksax39oUlZIs/nYeNeb/PFXioVe9WPkjDOuUwIa05RcNo72', NULL, NULL, NULL, NULL, 'guardian', 0, 1, '2025-08-19 03:22:19', '2025-08-19 03:22:19'),
(27, 'martinvok14@gmail.com', '$2y$10$gXUBo87II7.LivOSlMWcu.7vrknHPV.Kms31YVKdGJ.5saGm33k3e', NULL, NULL, NULL, NULL, 'admin', 0, 1, '2025-08-31 17:09:50', '2025-08-31 17:09:50'),
(28, 'support@martin.com', '$2y$10$b19.t3du6L4iJ9HA1I0cDe8kmmRcb20MM6kaLMA1Z1yqU4RF4CFxC', NULL, NULL, NULL, NULL, 'supportworker', 0, 1, '2025-08-31 17:10:31', '2025-08-31 17:12:52'),
(29, 'participant@martin.com', '$2y$10$.dt0OhoDUajh1zuaWIxsG.S.yaVQ/DOaBtMQ2OGPxcGtMRSK9tQCS', NULL, NULL, NULL, NULL, 'participant', 0, 1, '2025-08-31 17:11:06', '2025-08-31 17:12:35'),
(30, 'guardian@martin.com', '$2y$10$ju9DOtNDmsyGun4YNjWv6OPEIJVN74FEwAPRa23y/s9PTVSnUy0kW', NULL, NULL, NULL, NULL, 'guardian', 0, 1, '2025-08-31 17:11:30', '2025-08-31 17:12:15'),
(31, 'test@test2.com', '$2y$10$Mb5AcQGzfQ1hIYC3K8Ouee6ueDUWGtNNIjYQx7E1IjKsce1i8vaCu', NULL, NULL, NULL, NULL, 'admin', 0, 1, '2025-08-31 17:13:37', '2025-08-31 17:13:37'),
(32, 'jane.smith@example.com', '$2y$10$Jyl7CZ2u5cPmtoyYtOWcpODkWNuI3UJwPAhTATV4zJ8o/8jJOVoBK', 'Jane', 'smith', NULL, NULL, 'supportworker', 0, 1, '2025-09-08 02:35:02', '2025-09-08 02:35:23'),
(33, 'example14@gmail.com', '$2y$10$IKbZVwp7uF51oBKrWStTjOA5izAxanS7d4aK/SA6vX/HZIysM1y6W', 'sadhkj', 'ccccc', NULL, NULL, 'participant', 0, 1, '2025-09-08 02:37:20', '2025-09-08 02:37:20');

-- --------------------------------------------------------

--
-- 表的结构 `activities`
--

CREATE TABLE `activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `goal_id` bigint(20) UNSIGNED NOT NULL,
  `milestone_id` bigint(20) UNSIGNED DEFAULT NULL,
  `participant_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `finish_time` time DEFAULT NULL,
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
-- 转存表中的数据 `activities`
--

INSERT INTO `activities` (`id`, `goal_id`, `milestone_id`, `participant_id`, `account_id`, `start_time`, `finish_time`, `title`, `status`, `occurred_at`, `description`, `location`, `activity_date`, `created`, `modified`) VALUES
(7, 4, 1, 7, 32, '02:40:27', '05:39:19', 'VVVVVVVVVV', 'in_progress', NULL, 'hello', 'bbbbbbbbbbbbbb', '2025-09-09', '2025-09-08 02:39:21', '2025-09-08 02:40:38');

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
(1, NULL, 2, 'GP', '2025-08-19 03:53:52'),
(2, NULL, 4, 'dad', '2025-08-17 17:26:55'),
(3, NULL, 5, 'dad', '2025-08-19 03:04:58'),
(4, NULL, 5, 'GP', '2025-08-19 03:22:47'),
(5, 22, 7, '', '2025-09-04 03:17:24'),
(6, 26, 4, 'aaa', '2025-09-04 03:17:34');

-- --------------------------------------------------------

--
-- 表的结构 `messages`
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
-- 表的结构 `milestones`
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
-- 转存表中的数据 `milestones`
--

INSERT INTO `milestones` (`id`, `goal_id`, `title`, `description`, `is_completed`, `due_date`, `created`, `modified`) VALUES
(1, 2, 'MMMMMMM', 'sadhbajkhdsjakhda', 0, '2025-08-30', '2025-08-16 16:26:17', '2025-08-16 16:26:17');

-- --------------------------------------------------------

--
-- 表的结构 `ndis_goals`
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
-- 转存表中的数据 `ndis_goals`
--

INSERT INTO `ndis_goals` (`id`, `participant_id`, `title`, `description`, `edit_log`, `status`, `difficulty`, `is_archived`, `target_date`, `created`, `modified`) VALUES
(2, 2, 'ccc', 'aaaaa1', 'Edited by Admin [zhangluhann@gmail.com] on 2025-08-25 00:11.', 'in_progress', 'medium', 0, '2025-09-17', '2025-08-16 16:25:30', '2025-08-25 00:11:29'),
(4, 3, 'saghdgahjs', 'sahdajkhsdkja', NULL, 'planned', 'medium', 0, '2025-08-31', '2025-08-17 04:06:33', '2025-08-17 04:06:33'),
(5, 3, 'hello', 'saddjuahduiahd', NULL, 'on_hold', 'hard', 0, '2025-08-24', '2025-08-17 05:56:16', '2025-08-17 05:56:16'),
(6, 2, 'goal1', 'a3wrwafaw', NULL, 'completed', 'hard', 1, '2025-10-10', '2025-08-17 07:58:13', '2025-09-04 03:24:24'),
(7, 2, 'goal1', 'adwawdawd', NULL, 'in_progress', 'medium', 0, '2025-10-10', '2025-08-17 09:49:43', '2025-08-17 09:49:43'),
(8, 7, 'Shdjahjdsh', 'sadklasjdoklajd', NULL, 'in_progress', 'medium', 0, '2025-09-04', '2025-09-04 03:18:15', '2025-09-04 03:18:15');

-- --------------------------------------------------------

--
-- 表的结构 `participants`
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
-- 转存表中的数据 `participants`
--

INSERT INTO `participants` (`id`, `account_id`, `first_name`, `last_name`, `date_of_birth`, `diagnosis`, `notes`, `created`, `modified`) VALUES
(2, 20, 'participants', 'shdkjah', '2003-07-18', 'hjaskjdahjsddad', 'ksjdkasjhdajshdjakdjghj', '2025-08-16 16:20:11', '2025-08-16 16:20:11'),
(3, 23, 'dasjhkdhajk', 'aaaaaa', '2001-11-16', 'sajhdjakshdakjhdsjka', 'sdbjahdjkashsdajkdhsakj', '2025-08-17 04:00:32', '2025-08-17 04:00:32'),
(4, 24, 'cccc', 'cccc', '1999-06-17', 'asdjakdshbakj', 'bbbbbbbbbbbbbbbbbbbbbbbbb', '2025-08-17 04:09:17', '2025-08-17 04:09:17'),
(5, 25, 'Par', 'Par', '2003-10-10', 'AAA', '', '2025-08-18 14:55:02', '2025-08-18 14:55:02'),
(6, 29, 'Martin Participant', 'test', '1999-10-20', '', '', '2025-08-31 17:11:06', '2025-08-31 17:12:35'),
(7, 9, 'AAAAA', 'BBBBB', '2004-02-28', 'aslkhdnjkah', 'sadklnasoldln', '2025-09-04 02:24:01', '2025-09-04 02:24:01'),
(8, 33, 'Sadhkj', 'Ccccc', '2003-06-08', 'jsakldjlakjsdlkajdashgdjhasgdjhaghsdui', 'jashdkjahdkjahskdhakjshdkjahsdkjashd', '2025-09-08 02:37:20', '2025-09-08 02:37:20');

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
(1, 2, NULL, '2025-08-17', '2025-08-31', '2025-08-17 04:25:25', '2025-08-17 04:25:25'),
(2, 3, NULL, '2025-09-06', '2025-09-17', '2025-09-04 02:05:35', '2025-09-04 02:05:35'),
(4, 7, 21, '2025-09-04', '2025-09-30', '2025-09-04 02:26:12', '2025-09-04 02:26:12');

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
(1, 2, 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-08-16 16:52:30', '2025-08-16 16:52:30', NULL);

-- --------------------------------------------------------

--
-- 表的结构 `rewards`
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
  ADD KEY `fk_act_milestone` (`milestone_id`),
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
-- 表的索引 `milestones`
--
ALTER TABLE `milestones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ms_goal` (`goal_id`);

--
-- 表的索引 `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_goals_participant` (`participant_id`),
  ADD KEY `idx_goals_pid_archived` (`participant_id`,`is_archived`);

--
-- 表的索引 `participants`
--
ALTER TABLE `participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_id` (`account_id`);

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
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rewards_milestone` (`milestone_id`);

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- 使用表AUTO_INCREMENT `activities`
--
ALTER TABLE `activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- 使用表AUTO_INCREMENT `badges`
--
ALTER TABLE `badges`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `guardians_participants`
--
ALTER TABLE `guardians_participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- 使用表AUTO_INCREMENT `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `milestones`
--
ALTER TABLE `milestones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用表AUTO_INCREMENT `ndis_goals`
--
ALTER TABLE `ndis_goals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用表AUTO_INCREMENT `participants`
--
ALTER TABLE `participants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用表AUTO_INCREMENT `participant_rewards`
--
ALTER TABLE `participant_rewards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用表AUTO_INCREMENT `photos`
--
ALTER TABLE `photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用表AUTO_INCREMENT `progress_updates`
--
ALTER TABLE `progress_updates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  ADD CONSTRAINT `fk_act_goal` FOREIGN KEY (`goal_id`) REFERENCES `ndis_goals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_milestone` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_act_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `guardians_participants`
--
ALTER TABLE `guardians_participants`
  ADD CONSTRAINT `fk_gp_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gp_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `milestones`
--
ALTER TABLE `milestones`
  ADD CONSTRAINT `fk_ms_goal` FOREIGN KEY (`goal_id`) REFERENCES `ndis_goals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `ndis_goals`
--
ALTER TABLE `ndis_goals`
  ADD CONSTRAINT `fk_goals_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `participants`
--
ALTER TABLE `participants`
  ADD CONSTRAINT `fk_participants_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `participant_rewards`
--
ALTER TABLE `participant_rewards`
  ADD CONSTRAINT `fk_pr_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pr_reward` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `participant_support_workers`
--
ALTER TABLE `participant_support_workers`
  ADD CONSTRAINT `fk_psw_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_psw_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `photos`
--
ALTER TABLE `photos`
  ADD CONSTRAINT `fk_photos_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD CONSTRAINT `fk_pu_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pu_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `rewards`
--
ALTER TABLE `rewards`
  ADD CONSTRAINT `fk_rewards_milestone` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
