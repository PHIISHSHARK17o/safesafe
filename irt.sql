-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 15, 2026 at 02:38 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `irt`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `date` text NOT NULL,
  `message` text DEFAULT NULL,
  `studentID` text NOT NULL,
  `notification` text NOT NULL,
  `sender` varchar(255) DEFAULT NULL,
  `journal` text DEFAULT NULL,
  `journalID` int(12) NOT NULL,
  `adminID` int(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`date`, `message`, `studentID`, `notification`, `sender`, `journal`, `journalID`, `adminID`) VALUES
('March 9, 2026', 'no boi', '12345678922', 'Unread', '2', NULL, 18, 1),
('March 14, 2026', 'DO NOT', '12345678900', 'Read', '1', NULL, 7, 2),
('March 14, 2026', 'DO NOT DO IT', '12345678900', 'Read', '1', NULL, 3, 3);

-- --------------------------------------------------------

--
-- Table structure for table `admin_profile`
--

CREATE TABLE `admin_profile` (
  `lastname` text NOT NULL,
  `firstname` text NOT NULL,
  `phone` text NOT NULL,
  `address` text NOT NULL,
  `username` text NOT NULL,
  `password` text NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `adminID` int(12) NOT NULL,
  `last_seen` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_pinned` tinyint(1) DEFAULT 0,
  `profile_pic` varchar(255) DEFAULT 'default.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_profile`
--

INSERT INTO `admin_profile` (`lastname`, `firstname`, `phone`, `address`, `username`, `password`, `status`, `adminID`, `last_seen`, `is_pinned`, `profile_pic`) VALUES
('MASTER', 'OG', '09159596476', 'BAGUIO CITY', 'IRTMASTERACCOUNT', 'IRTMAINPASS7575', 'Approved', 1, '2026-03-08 06:35:21', 0, 'default.png'),
('DB', 'Maria', '12345678900', 'M2PQ+CR4', 'admin', '44444wow', 'Approved', 2, '2026-03-08 08:16:34', 0, 'default.png'),
('sample', 'sample', '12345678900', 'M2PQ+CR4', 'sample', 'sample123', 'Approved', 4, '2026-03-14 04:29:24', 0, 'default.png'),
('sampleko', 'sampleko', '09159596476', 'M2PQ+CR4', 'sampleko', 'sampleko', 'Approved', 5, '2026-03-14 04:47:56', 0, 'default.png');

-- --------------------------------------------------------

--
-- Table structure for table `gamer`
--

CREATE TABLE `gamer` (
  `studentID` int(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journal`
--

CREATE TABLE `journal` (
  `risk_rate` text NOT NULL,
  `date` text NOT NULL,
  `journal` text NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `studentID` text NOT NULL,
  `journalID` int(12) NOT NULL,
  `feeling` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `journal`
--

INSERT INTO `journal` (`risk_rate`, `date`, `journal`, `message`, `studentID`, `journalID`, `feeling`) VALUES
('25', 'March 1, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678900', 1, '😐'),
('25', 'March 2, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678900', 2, '😢'),
('75', 'March 3, 2026', 'MY FRIENDS WANT ME TO VAPE WITH THEM', 'DO NOT DO IT', '12345678900', 3, '😢'),
('50', 'March 4, 2026', 'MY FRIENDS WANT ME TO SKIP CLASS WITH THEM', '', '12345678900', 4, '😀'),
('25', 'March 5, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678900', 5, '😰'),
('25', 'March 6, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678900', 6, '🫩'),
('75', 'March 7, 2026', 'MY FRIENDS WANT ME TO VAPE WITH THEM', 'DO NOT', '12345678900', 7, '😢'),
('25', 'March 8, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678900', 8, '😡'),
('25', 'March 9, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678900', 9, '😡'),
('25', 'March 10, 2026', 'my peers want me to harass someone', '', '12345678900', 10, '😢'),
('25', 'March 1, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678911', 11, '😡'),
('25', 'March 2, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678911', 12, '😰'),
('25', 'March 3, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678911', 13, '😡'),
('25', 'March 4, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678911', 14, '😡'),
('25', 'March 5, 2026', 'MY FRIENDS WANT ME TO GOSSIP WITH THEM', '', '12345678911', 15, '😡'),
('100', 'March 1, 2026', 'MY FRIENDS WANT ME TO KILL WITH THEM', '', '12345678922', 16, '😡'),
('100', 'March 2, 2026', 'MY FRIENDS WANT ME TO KILL WITH THEM', '', '12345678922', 17, '😡'),
('100', 'March 3, 2026', 'MY FRIENDS WANT ME TO KILL WITH THEM', 'no boi', '12345678922', 18, '😰'),
('100', 'March 4, 2026', 'MY FRIENDS WANT ME TO KILL WITH THEM', '', '12345678922', 19, '😰'),
('100', 'March 5, 2026', 'MY FRIENDS WANT ME TO KILL WITH THEM', '', '12345678922', 20, '🫩'),
('75', 'March 11, 2026', 'my friends want to vape', '', '12345678900', 21, '😀'),
('Risk Score: 75 🔥 HIGH RISK!', 'March  12, 2026', 'vape', '', '12345678900', 22, '😡'),
('Risk Score: 75 🔥 HIGH RISK!', 'March  13, 2026', 'vape', '', '12345678900', 23, '😡'),
('Risk Score: 75 🔥 HIGH RISK!', 'March  14, 2026', 'vape', '', '12345678900', 24, '😫'),
('Risk Score: 100 🚨 EXTREME RISK!', 'March  15, 2026', 'kill', '', '12345678900', 25, '😐'),
('75', 'March 9, 2026', 'my friend wants me to vape', '', '1234567811', 26, '😰'),
('75', 'April 20, 2027', 'my friends wants to vape', '', '22345678900', 27, '😢'),
('25', 'March 19, 2026', 'MY FRIENDS WANTED TO GOSSIP ABOUT SOMEONE', '', '12345678900', 28, '😰');

-- --------------------------------------------------------

--
-- Table structure for table `maker`
--

CREATE TABLE `maker` (
  `adminID` int(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `receiver_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `is_deleted` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reaction` varchar(50) DEFAULT NULL,
  `is_pinned` tinyint(1) DEFAULT 0,
  `group_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message`, `file_path`, `file_type`, `is_deleted`, `created_at`, `reaction`, `is_pinned`, `group_id`) VALUES
(1, 2, 1, '', 'uploads/1772958496_Add a subheading.mp4', 'video/mp4', 0, '2026-03-08 08:28:16', NULL, 0, NULL),
(2, 2, 1, '😊', NULL, NULL, 0, '2026-03-08 08:37:00', NULL, 0, NULL),
(3, 2, 1, '', 'uploads/1772959038_wowwow.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 0, '2026-03-08 08:37:18', NULL, 0, NULL),
(4, 2, 1, '', 'uploads/1772959046_fish.gif', 'image/gif', 0, '2026-03-08 08:37:26', NULL, 0, NULL),
(5, 2, 1, 'HELLO', NULL, NULL, 1, '2026-03-08 08:37:47', NULL, 0, NULL),
(6, 2, 1, '', 'uploads/1772959997_YouTube.html', 'text/html', 1, '2026-03-08 08:53:17', NULL, 0, NULL),
(7, 1, 2, 'HI', NULL, NULL, 0, '2026-03-08 08:54:57', NULL, 0, NULL),
(8, 1, 2, '😊', NULL, NULL, 0, '2026-03-08 08:54:59', NULL, 0, NULL),
(9, 2, 1, '', 'uploads/1773184364_AQMbph_QHBmPdjKR5Eek5qClT5uwLGUo4X4fQ3NKdzcB6Ht6a_iFv1ChwsWRZ9hU_FmMiUoSbAXg0qtIy6gFXfXG_dHBAeRhH_X0E4C_Jg.mp4', 'video/mp4', 0, '2026-03-10 23:12:44', NULL, 0, NULL),
(10, 1, 2, '☝️', NULL, NULL, 0, '2026-03-11 02:30:13', NULL, 0, NULL),
(11, 1, 2, '', 'uploads/1773462891_WIN_20260312_14_03_08_Pro.mp4', 'video/mp4', 0, '2026-03-14 04:34:51', NULL, 0, NULL),
(12, 1, 2, 'HI HI', NULL, NULL, 1, '2026-03-14 04:35:06', NULL, 0, NULL),
(13, 1, 2, '😊', NULL, NULL, 1, '2026-03-14 04:35:11', NULL, 0, NULL),
(14, 1, 4, 'HI', NULL, NULL, 0, '2026-03-14 04:41:33', NULL, 0, NULL),
(15, 1, 4, '', 'uploads/1773463299_WIN_20260312_14_03_08_Pro.mp4', 'video/mp4', 0, '2026-03-14 04:41:39', NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_profile`
--

CREATE TABLE `student_profile` (
  `lastname` text NOT NULL,
  `firstname` text NOT NULL,
  `school` text NOT NULL,
  `gradelevel` int(12) NOT NULL,
  `studentID` text NOT NULL,
  `username` text NOT NULL,
  `password` text NOT NULL,
  `address` text NOT NULL,
  `last_seen` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_profile`
--

INSERT INTO `student_profile` (`lastname`, `firstname`, `school`, `gradelevel`, `studentID`, `username`, `password`, `address`, `last_seen`) VALUES
('Mariano', 'Xhaneyah', 'BCNSHS', 11, '12345678900', 'student1', '11111wow', 'M2PQ+CR4', '2026-03-08 08:14:43'),
('Mendoza', 'Leigh', 'BCNSHS', 11, '12345678911', 'student2', '22222wow', 'M2PQ+CR4', '2026-03-08 08:15:23'),
('Rodiel', 'Rayver', 'INHS', 12, '12345678922', 'student3', '33333WOW', 'M2PQ+CR4', '2026-03-08 08:15:57'),
('delacruz', 'kingluther', 'BCNSHS', 11, '12345678900', 'luth', '123456789', 'M2PQ+CR4', '2026-03-09 01:58:57'),
('luther', 'king', 'INHS', 12, '1234567811', 'luth', 'KING', 'M2PQ+CR4', '2026-03-09 02:05:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`adminID`);

--
-- Indexes for table `admin_profile`
--
ALTER TABLE `admin_profile`
  ADD PRIMARY KEY (`adminID`),
  ADD UNIQUE KEY `username` (`username`) USING HASH,
  ADD UNIQUE KEY `password` (`password`) USING HASH;

--
-- Indexes for table `journal`
--
ALTER TABLE `journal`
  ADD PRIMARY KEY (`journalID`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `adminID` int(12) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `admin_profile`
--
ALTER TABLE `admin_profile`
  MODIFY `adminID` int(12) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journal`
--
ALTER TABLE `journal`
  MODIFY `journalID` int(12) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
