-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 04, 2026 at 01:48 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `library_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `book_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(100) NOT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `shelf_location` varchar(50) DEFAULT NULL,
  `book_condition` enum('new','good','damaged') DEFAULT 'new',
  `status` enum('available','borrowed','reserved','maintenance') DEFAULT 'available',
  `cover_image` varchar(255) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`book_id`, `title`, `author`, `isbn`, `category`, `shelf_location`, `book_condition`, `status`, `cover_image`, `added_at`) VALUES
(3, 'bass', 'f ferdinamr', '1234512345', 'Science', '111', 'new', 'available', NULL, '2026-02-11 21:23:16'),
(4, 'The Great Gatsby', 'F. Scott Fitzgerald', NULL, NULL, NULL, 'new', 'available', NULL, '2026-02-11 22:05:12'),
(8, 'jhn', 'bb rtr', '344567', 'Technology', '123', 'new', 'borrowed', NULL, '2026-03-02 16:54:42'),
(9, 'the great ', 'bb incubator', '12345678', 'Philosophy', '145', 'new', 'available', NULL, '2026-03-04 20:51:48'),
(10, 'autentic poetry', 'sysvester', '12367890', 'Fiction', '134', 'new', 'borrowed', NULL, '2026-03-07 05:29:56'),
(11, 'tapon sylvesta', 'the weapon', '67890987', 'History', '677', 'new', 'borrowed', NULL, '2026-03-09 10:51:58'),
(12, 'le bron games', 'basket', '12343321', 'Fiction', '12', 'new', 'borrowed', NULL, '2026-03-09 13:51:35'),
(13, 'holly bible', 'kjv', '77889098', 'Philosophy', '098', 'new', 'available', NULL, '2026-03-11 06:00:29'),
(14, 'cameroon on fire', 'paul biya', '349504055', 'History', '34', 'new', 'borrowed', NULL, '2026-03-11 06:20:28'),
(15, 'mm', 'kk', '99877', 'Science', '98', 'new', 'borrowed', NULL, '2026-03-12 09:54:05'),
(16, 'the rothen egg', 'by palestine', '34567898', 'History', '789', 'new', 'borrowed', NULL, '2026-03-17 07:29:36'),
(17, 'the baron', 'magic', '1230543', 'History', '05', 'new', 'available', '1773824653_IMGE0371.JPG', '2026-03-18 09:04:13'),
(18, 'the proffesor rodrigue', 'bb farm', '65678', 'History', '56', 'new', 'available', '1773826808_IMGE0378.JPG', '2026-03-18 09:40:08'),
(19, 'the life ', 'by jefter mm', '0987654', 'History', '87', 'new', 'available', '1773885569_IMGE0363.JPG', '2026-03-19 01:59:29'),
(20, 'berber', 'by wulliam', '223334455', 'Science', '45', 'new', 'borrowed', '1773888869_IMGE0373.JPG', '2026-03-19 02:54:29'),
(21, 'joy of living', 'by the crocher', '95843456', 'Philosophy', '45', 'new', 'available', '1773906303_IMGE0369.JPG', '2026-03-19 07:45:03'),
(22, 'the stoborn tree', 'by wilson G', '456789', 'History', '403', 'new', 'available', '1774495364_IMGE0376.JPG', '2026-03-26 03:22:44'),
(23, 'objet oriented programming', 'mr fabrice', '112345', 'Technology', '123', 'new', 'borrowed', '1774547410_IMGE0368.JPG', '2026-03-26 17:50:10'),
(24, 'dekini', 'robin engineer', '120-039', 'Philosophy', '009', 'new', 'available', '1774963613_IMGE0365.JPG', '2026-03-31 13:26:53'),
(25, 'pure maths ', 'by tapon sylvesta', '5696786', 'Fiction', '567', 'new', 'borrowed', '1775178203_IMGE0374.JPG', '2026-04-03 01:03:23');

-- --------------------------------------------------------

--
-- Table structure for table `fines`
--

CREATE TABLE `fines` (
  `fine_id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `days_overdue` int(11) DEFAULT 0,
  `fine_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','paid','waived') DEFAULT 'pending',
  `paid_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fines`
--

INSERT INTO `fines` (`fine_id`, `transaction_id`, `user_id`, `book_id`, `due_date`, `return_date`, `days_overdue`, `fine_amount`, `status`, `paid_date`, `notes`, `created_at`) VALUES
(1, 3, 9, 3, '0000-00-00', '2026-03-01', 2, 1000.00, 'waived', NULL, '', '2026-03-01 07:25:39'),
(4, 19, 17, 4, '0000-00-00', '2026-03-09', 8, 4000.00, 'paid', '2026-03-13 12:31:19', NULL, '2026-03-09 07:49:30'),
(5, 16, 33, 3, '0000-00-00', '2026-03-09', 8, 4000.00, 'paid', '2026-03-19 12:41:38', NULL, '2026-03-09 07:59:57'),
(6, 10, 35, 4, '0000-00-00', '2026-03-09', 8, 4000.00, 'paid', '2026-03-15 18:34:50', NULL, '2026-03-09 11:03:03'),
(7, 23, 40, 3, '0000-00-00', '2026-03-11', 9, 4500.00, 'paid', '2026-03-13 12:22:39', NULL, '2026-03-11 06:10:21'),
(8, 24, 34, 3, '0000-00-00', '2026-03-11', 9, 4500.00, 'paid', '2026-03-26 04:18:10', NULL, '2026-03-11 06:34:24'),
(10, 31, 41, 4, '0000-00-00', '2026-03-11', 7, 3500.00, 'paid', '2026-04-04 14:32:34', NULL, '2026-03-11 06:34:41'),
(11, 34, 42, 4, '0000-00-00', '2026-03-11', 5, 2500.00, 'paid', '2026-03-14 12:14:01', NULL, '2026-03-11 06:35:13'),
(12, 37, 44, 4, '0000-00-00', NULL, 5, 2500.00, 'paid', '2026-03-13 11:47:04', NULL, '2026-03-12 16:15:12'),
(13, 39, 44, 3, '0000-00-00', NULL, 5, 2500.00, 'paid', '2026-03-13 11:50:15', NULL, '2026-03-12 16:15:12'),
(14, 55, 46, 13, '0000-00-00', NULL, 2, 1000.00, 'paid', '2026-03-13 12:19:46', NULL, '2026-03-12 16:15:12'),
(15, 56, 38, 3, '0000-00-00', NULL, 1, 500.00, 'paid', '2026-03-13 11:46:59', NULL, '2026-03-13 09:58:46'),
(16, 40, 46, 4, '0000-00-00', NULL, 4, 2000.00, 'paid', '2026-03-18 14:32:12', NULL, '2026-03-17 07:22:11'),
(18, 44, 46, 3, '0000-00-00', NULL, 1, 500.00, 'paid', '2026-03-17 10:16:45', NULL, '2026-03-17 07:22:11'),
(19, 50, 52, 9, '0000-00-00', NULL, 16, 8000.00, 'paid', '2026-04-03 02:51:32', NULL, '2026-03-19 01:33:21'),
(20, 72, 19, 19, '0000-00-00', NULL, 15, 7500.00, 'paid', '2026-04-03 02:05:14', NULL, '2026-03-20 13:26:27'),
(21, 51, 46, 10, '0000-00-00', NULL, 14, 7000.00, 'pending', NULL, NULL, '2026-03-26 03:16:30'),
(22, 52, 41, 3, '0000-00-00', NULL, 12, 6000.00, 'pending', NULL, NULL, '2026-03-26 03:16:30'),
(23, 54, 46, 13, '0000-00-00', NULL, 10, 5000.00, 'pending', NULL, NULL, '2026-03-26 03:16:30'),
(24, 57, 53, 14, '0000-00-00', NULL, 9, 4500.00, 'pending', NULL, NULL, '2026-04-01 03:47:41'),
(25, 58, 53, 12, '0000-00-00', NULL, 9, 4500.00, 'pending', NULL, NULL, '2026-04-01 03:47:41'),
(26, 59, 54, 15, '0000-00-00', NULL, 7, 3500.00, 'pending', NULL, NULL, '2026-04-01 03:47:41'),
(27, 60, 51, 8, '0000-00-00', NULL, 6, 3000.00, 'paid', '2026-04-03 03:13:07', NULL, '2026-04-01 03:47:41'),
(28, 61, 35, 11, '0000-00-00', NULL, 7, 3500.00, 'pending', NULL, NULL, '2026-04-01 03:47:41'),
(29, 62, 35, 3, '0000-00-00', NULL, 4, 2000.00, 'paid', '2026-04-01 07:19:35', NULL, '2026-04-01 03:47:41'),
(30, 63, 56, 16, '0000-00-00', NULL, 4, 2000.00, 'pending', NULL, NULL, '2026-04-01 03:47:41'),
(31, 64, 52, 3, '0000-00-00', NULL, 4, 2000.00, 'pending', NULL, NULL, '2026-04-01 03:47:41'),
(32, 67, 58, 3, '0000-00-00', NULL, 3, 1500.00, 'pending', NULL, NULL, '2026-04-03 01:04:05'),
(33, 68, 52, 4, '0000-00-00', NULL, 3, 1500.00, 'paid', '2026-04-04 15:48:31', NULL, '2026-04-03 01:04:05'),
(34, 71, 43, 20, '0000-00-00', NULL, 2, 1000.00, 'pending', NULL, NULL, '2026-04-03 01:04:05'),
(35, 73, 44, 18, '0000-00-00', NULL, 2, 1000.00, 'paid', '2026-04-04 00:01:29', NULL, '2026-04-03 01:04:05');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 11, 'Admin has issued your Library Book Card ID: LIB-1878-4372. You can now borrow books!', 'Activation', 0, '2026-02-12 11:00:13'),
(2, 9, 'Admin has issued your Library Book Card ID: LIB-4978-8717. You can now borrow books!', 'Activation', 0, '2026-02-12 11:05:12'),
(3, 10, 'Admin has issued your Library Book Card ID: LIB-8705-2975. You can now borrow books!', 'Activation', 0, '2026-02-12 11:05:38'),
(4, 9, 'Admin has issued your Library Book Card ID: LIB-4978-8717. You can now borrow books!', 'Activation', 0, '2026-02-12 11:17:03'),
(5, 6, 'Admin has issued your Library Book Card ID: LIB-8473-4278. You can now borrow books!', 'Activation', 0, '2026-02-12 11:25:33'),
(6, 3, 'Admin has issued your Library Book Card ID: LIB-8039-1095. You can now borrow books!', 'Activation', 0, '2026-02-12 20:29:34'),
(7, 16, 'Admin has issued your Library Book Card ID: LIB-6469-9012. You can now borrow books!', 'Activation', 0, '2026-02-12 20:30:35'),
(8, 5, 'Admin has issued your Library Book Card ID: LIB-6350-7425. You can now borrow books!', 'Activation', 0, '2026-02-12 20:32:09'),
(9, 13, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-12 23:09:59'),
(10, 7, 'New Borrow Request from joy for the book: 1984', 'Admin Alert', 0, '2026-02-12 23:09:59'),
(11, 19, 'Admin has issued your Library Book Card ID: LIB-2657-3248. You can now borrow books!', 'Activation', 0, '2026-02-13 11:12:43'),
(12, 20, 'Admin has issued your Library Book Card ID: LIB-1254-6771. You can now borrow books!', 'Activation', 0, '2026-02-13 11:13:47'),
(13, 12, 'Admin has issued your Library Book Card ID: LIB-8002-4213. You can now borrow books!', 'Activation', 0, '2026-02-13 11:35:11'),
(14, 20, 'Admin has issued your Library Book Card ID: LIB-1254-6771. You can now borrow books!', 'Activation', 0, '2026-02-13 15:05:43'),
(15, 14, 'Admin has issued your Library Book Card ID: LIB-9175-1451. You can now borrow books!', 'Activation', 0, '2026-02-13 15:09:32'),
(16, 7, 'New Member: jamil. Please assign a Library ID.', 'New User', 0, '2026-02-13 15:40:32'),
(17, 7, 'New Member Registered: trecy (trecy@gmail.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 16:30:05'),
(18, 7, 'New Member Registered: john (john@gmail.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 16:41:15'),
(19, 7, 'New Member Registered: elow (elow@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 16:43:03'),
(20, 7, 'New Member Registered: tom (tom@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 16:46:28'),
(21, 7, 'New Member Registered: ambe (ambe@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 16:48:01'),
(22, 7, 'New Member Registered: lum (lum@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 16:50:23'),
(23, 7, 'New Member Registered: mum (mum@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 16:53:50'),
(24, 7, 'New Member Registered: mr deshnic (deshnic@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-13 17:24:58'),
(25, 30, 'Admin has issued your Library Book Card ID: LIB-7669-8903. You can now borrow books!', 'Activation', 0, '2026-02-13 23:18:42'),
(26, 30, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-13 23:21:51'),
(27, 7, 'New Borrow Request from ambe for the book: 1984', 'Admin Alert', 0, '2026-02-13 23:21:51'),
(28, 30, 'Admin has issued your Library Book Card ID: LIB-7669-8903. You can now borrow books!', 'Activation', 0, '2026-02-14 00:43:52'),
(29, 21, 'Admin has issued your Library Book Card ID: LIB-7773-8897. You can now borrow books!', 'Activation', 0, '2026-02-14 00:54:28'),
(30, 21, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-14 00:56:41'),
(31, 7, 'New Borrow Request from tange for the book: 1984', 'Admin Alert', 0, '2026-02-14 00:56:41'),
(32, 7, 'New Member Registered: joy (joy@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-14 01:11:00'),
(33, 34, 'Admin has issued your Library Book Card ID: LIB-2524-2443. You can now borrow books!', 'Activation', 0, '2026-02-14 01:12:15'),
(34, 34, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-14 01:12:51'),
(35, 7, 'New Borrow Request from joy for the book: 1984', 'Admin Alert', 0, '2026-02-14 01:12:51'),
(36, 7, 'New Member Registered: armel (armel@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-15 14:22:28'),
(37, 35, 'Admin has issued your Library Book Card ID: LIB-6137-1609. You can now borrow books!', 'Activation', 0, '2026-02-15 14:24:37'),
(38, 35, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 14:25:49'),
(39, 7, 'New Borrow Request from armel for the book: 1984', 'Admin Alert', 0, '2026-02-15 14:25:49'),
(40, 22, 'Admin has issued your Library Book Card ID: LIB-2649-9851. You can now borrow books!', 'Activation', 0, '2026-02-15 14:59:39'),
(41, 35, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 15:05:34'),
(42, 7, 'New Borrow Request from armel for the book: The Great Gatsby', 'Admin Alert', 0, '2026-02-15 15:05:34'),
(43, 32, 'Admin has issued your Library Book Card ID: LIB-1350-9569. You can now borrow books!', 'Activation', 0, '2026-02-15 18:15:03'),
(44, 21, 'Admin has issued your Library Book Card ID: LIB-7773-8897. You can now borrow books!', 'Activation', 0, '2026-02-15 18:16:49'),
(45, 7, 'New Member Registered: nidel (nidel@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-15 18:34:04'),
(46, 9, 'Admin has issued your Library Book Card ID: LIB-4978-8717. You can now borrow books!', 'Activation', 0, '2026-02-15 19:28:12'),
(47, 36, 'Admin has issued your Library Book Card ID: LIB-7789-2643. You can now borrow books!', 'Activation', 0, '2026-02-15 20:09:57'),
(48, 36, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:10:43'),
(49, 7, 'New Borrow Request from nidel for the book: 1984', 'Admin Alert', 0, '2026-02-15 20:10:43'),
(50, 17, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:14:48'),
(51, 7, 'New Borrow Request from pavel for the book: 1984', 'Admin Alert', 0, '2026-02-15 20:14:48'),
(52, 7, 'New Member Registered: lus (lus@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-15 20:18:57'),
(53, 37, 'Admin has issued your Library Book Card ID: LIB-2232-7317. You can now borrow books!', 'Activation', 0, '2026-02-15 20:19:36'),
(54, 37, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:20:30'),
(55, 7, 'New Borrow Request from lus for the book: 1984', 'Admin Alert', 0, '2026-02-15 20:20:30'),
(56, 4, 'Admin has issued your Library Book Card ID: LIB-6203-7389. You can now borrow books!', 'Activation', 0, '2026-02-15 20:23:34'),
(57, 4, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:24:29'),
(58, 7, 'New Borrow Request from PRINCESSE for the book: 1984', 'Admin Alert', 0, '2026-02-15 20:24:29'),
(59, 33, 'Admin has issued your Library Book Card ID: LIB-4249-8149. You can now borrow books!', 'Activation', 0, '2026-02-15 20:29:44'),
(60, 33, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:34:49'),
(61, 7, 'New Borrow Request from mr deshnic for the book: 1984', 'Admin Alert', 0, '2026-02-15 20:34:49'),
(62, 33, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:35:05'),
(63, 7, 'New Borrow Request from mr deshnic for the book: bass', 'Admin Alert', 0, '2026-02-15 20:35:05'),
(64, 17, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:40:28'),
(65, 7, 'New Borrow Request from pavel for the book: The Hobbit', 'Admin Alert', 0, '2026-02-15 20:40:28'),
(66, 17, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:44:04'),
(67, 7, 'New Borrow Request from pavel for the book: bass', 'Admin Alert', 0, '2026-02-15 20:44:04'),
(68, 17, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 20:44:11'),
(69, 7, 'New Borrow Request from pavel for the book: The Great Gatsby', 'Admin Alert', 0, '2026-02-15 20:44:11'),
(70, 17, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-15 22:55:48'),
(71, 7, 'New Borrow Request from pavel for the book: The Hobbit', 'Admin Alert', 0, '2026-02-15 22:55:48'),
(72, 20, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-16 05:34:43'),
(73, 7, 'New Borrow Request from robin for the book: The Hobbit', 'Admin Alert', 0, '2026-02-16 05:34:43'),
(74, 34, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-16 05:48:09'),
(75, 7, 'New Borrow Request from joy for the book: bass', 'Admin Alert', 0, '2026-02-16 05:48:09'),
(76, 7, 'New Member Registered: betrand (betrand@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-16 07:34:59'),
(77, 7, 'New Member Registered: bertrand (betrand@gmail.com). Needs a Library Card ID.', 'New User', 0, '2026-02-16 07:35:41'),
(78, 7, 'New Member Registered: betrand (ojong1243@gmail.com). Needs a Library Card ID.', 'New User', 0, '2026-02-16 07:36:25'),
(79, 40, 'Admin has issued your Library Book Card ID: LIB-2370-8747. You can now borrow books!', 'Activation', 0, '2026-02-16 07:38:08'),
(80, 40, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-16 07:38:52'),
(81, 7, 'New Borrow Request from betrand for the book: 1984', 'Admin Alert', 0, '2026-02-16 07:38:52'),
(82, 40, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-16 07:39:17'),
(83, 7, 'New Borrow Request from betrand for the book: bass', 'Admin Alert', 0, '2026-02-16 07:39:17'),
(84, 40, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-16 13:04:50'),
(85, 7, 'New Borrow Request from betrand for the book: The Hobbit', 'Admin Alert', 0, '2026-02-16 13:04:50'),
(86, 7, 'New Member Registered: tsague (tresor@gmail.com). Needs a Library Card ID.', 'New User', 0, '2026-02-16 13:17:47'),
(87, 41, 'Admin has issued your Library Book Card ID: LIB-8856-3017. You can now borrow books!', 'Activation', 0, '2026-02-16 13:29:45'),
(88, 41, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-18 06:56:22'),
(89, 7, 'New Borrow Request from tsague for the book: 1984', 'Admin Alert', 0, '2026-02-18 06:56:22'),
(90, 41, 'Admin has issued your Library Book Card ID: LIB-8856-3017. You can now borrow books!', 'Activation', 0, '2026-02-18 06:57:47'),
(91, 41, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-18 07:05:12'),
(92, 7, 'New Borrow Request from tsague for the book: bass', 'Admin Alert', 0, '2026-02-18 07:05:12'),
(93, 41, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-18 07:05:32'),
(94, 7, 'New Borrow Request from tsague for the book: The Hobbit', 'Admin Alert', 0, '2026-02-18 07:05:32'),
(95, 41, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-18 07:05:38'),
(96, 7, 'New Borrow Request from tsague for the book: The Great Gatsby', 'Admin Alert', 0, '2026-02-18 07:05:38'),
(97, 41, 'Your request for \'The Great Gatsby\' has been approved! Borrow code: BOR-13207B0B. Due date: Mar 04, 2026', 'Book Approved', 0, '2026-02-18 08:06:32'),
(98, 31, 'Admin has issued your Library Book Card ID: LIB-1075-8083. You can now borrow books!', 'Activation', 0, '2026-02-18 09:35:00'),
(99, 31, 'Admin has issued your Library Book Card ID: LIB-1075-8083. You can now borrow books!', 'Activation', 0, '2026-02-18 09:35:26'),
(100, 17, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-19 06:15:10'),
(101, 7, 'New Borrow Request from pavel for the book: The Hobbit', 'Admin Alert', 0, '2026-02-19 06:15:11'),
(102, 7, 'New Member Registered: brunell (brunnel@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-20 06:36:05'),
(103, 42, 'Admin has issued your Library Book Card ID: LIB-1187-1893. You can now borrow books!', 'Activation', 0, '2026-02-20 06:39:32'),
(104, 42, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-20 06:40:29'),
(105, 7, 'New Borrow Request from brunell for the book: 1984', 'Admin Alert', 0, '2026-02-20 06:40:29'),
(106, 42, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-20 06:40:40'),
(107, 7, 'New Borrow Request from brunell for the book: The Hobbit', 'Admin Alert', 0, '2026-02-20 06:40:40'),
(108, 42, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-20 06:42:15'),
(109, 7, 'New Borrow Request from brunell for the book: The Great Gatsby', 'Admin Alert', 0, '2026-02-20 06:42:16'),
(110, 42, 'Your request for \'1984\' has been approved! Borrow code: BOR-A45A42FA. Due date: Mar 06, 2026', 'Book Approved', 0, '2026-02-20 06:43:24'),
(111, 42, 'Your request for \'The Hobbit\' has been approved! Borrow code: BOR-98D78DAB. Due date: Mar 06, 2026', 'Book Approved', 0, '2026-02-20 06:43:55'),
(112, 42, 'Your request for \'The Great Gatsby\' has been approved! Borrow code: BOR-E23CBF9C. Due date: Mar 06, 2026', 'Book Approved', 0, '2026-02-20 06:44:08'),
(113, 7, 'New Member Registered: delvanie (delvanie@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-20 13:29:41'),
(114, 43, 'Admin has issued your Library Book Card ID: LIB-7572-9890. You can now borrow books!', 'Activation', 0, '2026-02-20 13:30:54'),
(115, 43, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-20 13:31:54'),
(116, 7, 'New Borrow Request from delvanie for the book: 1984', 'Admin Alert', 0, '2026-02-20 13:31:54'),
(117, 43, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-20 13:32:04'),
(118, 7, 'New Borrow Request from delvanie for the book: The Hobbit', 'Admin Alert', 0, '2026-02-20 13:32:04'),
(119, 43, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-20 13:32:13'),
(120, 7, 'New Borrow Request from delvanie for the book: bass', 'Admin Alert', 0, '2026-02-20 13:32:13'),
(121, 43, 'Your request for \'1984\' has been approved! Borrow code: BOR-5687CB77. Due date: Mar 06, 2026', 'Book Approved', 0, '2026-02-20 13:33:26'),
(122, 43, 'Your request for \'The Hobbit\' has been approved! Borrow code: BOR-D1E3B8BC. Due date: Mar 06, 2026', 'Book Approved', 0, '2026-02-20 13:33:41'),
(123, 7, 'New Member Registered: michelle (michelle@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-22 19:27:29'),
(124, 44, 'Admin has issued your Library Book Card ID: LIB-4802-8370. You can now borrow books!', 'Activation', 0, '2026-02-22 19:32:54'),
(125, 44, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-22 19:37:11'),
(126, 7, 'New Borrow Request from michelle for the book: The Great Gatsby', 'Admin Alert', 0, '2026-02-22 19:37:11'),
(127, 44, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-22 19:37:27'),
(128, 7, 'New Borrow Request from michelle for the book: bass', 'Admin Alert', 0, '2026-02-22 19:37:27'),
(129, 44, 'Your request for \'The Great Gatsby\' has been approved! Borrow code: BOR-97119743. Due date: Mar 08, 2026', 'Book Approved', 0, '2026-02-22 19:40:54'),
(130, 30, 'Admin has issued your Library Book Card ID: LIB-7669-8903. You can now borrow books!', 'Activation', 0, '2026-02-22 19:52:54'),
(131, 43, 'Your request for \'bass\' has been approved! Borrow code: BOR-37C4BCB4. Due date: Mar 08, 2026', 'Book Approved', 0, '2026-02-22 19:53:23'),
(132, 44, 'Your request for \'bass\' has been approved! Borrow code: BOR-1A8B36D1. Due date: Mar 08, 2026', 'Book Approved', 0, '2026-02-22 19:59:37'),
(133, 7, 'New Member Registered: tambat (tambat@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-28 11:01:57'),
(134, 24, 'Admin has issued your Library Book Card ID: LIB-9649-6059. You can now borrow books!', 'Activation', 0, '2026-02-28 11:08:01'),
(135, 7, 'New Member Registered: marie (marie@email.com). Needs a Library Card ID.', 'New User', 0, '2026-02-28 11:15:04'),
(136, 46, 'Admin has issued your Library Book Card ID: LIB-1111-6830. You can now borrow books!', 'Activation', 0, '2026-02-28 11:20:46'),
(137, 46, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-28 11:22:44'),
(138, 7, 'New Borrow Request from marie for the book: The Great Gatsby', 'Admin Alert', 0, '2026-02-28 11:22:44'),
(139, 46, 'Your request for \'The Great Gatsby\' has been approved! Borrow code: BOR-85B7F7C1. Due date: Mar 14, 2026', 'Book Approved', 0, '2026-02-28 11:28:58'),
(140, 46, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-02-28 11:55:52'),
(141, 7, 'New Borrow Request from marie for the book: bass', 'Admin Alert', 0, '2026-02-28 11:55:52'),
(142, 25, 'Admin has issued your Library Book Card ID: LIB-2570-6299. You can now borrow books!', 'Activation', 0, '2026-03-01 06:49:11'),
(143, 7, 'New Member Registered: me (me@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-01 06:53:24'),
(144, 47, 'Admin has issued your Library Book Card ID: LIB-1669-5147. You can now borrow books!', 'Activation', 0, '2026-03-01 06:57:42'),
(145, 47, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-01 06:58:58'),
(146, 7, 'New Borrow Request from me for the book: bass', 'Admin Alert', 0, '2026-03-01 06:58:58'),
(147, 47, 'Your request for \'bass\' has been approved! Borrow code: BOR-D9901BD3. Due date: Mar 15, 2026', 'Book Approved', 0, '2026-03-01 06:59:44'),
(148, 47, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-02 02:59:33'),
(149, 7, 'New Borrow Request from me for the book: 1984', 'Admin Alert', 0, '2026-03-02 02:59:33'),
(150, 47, 'Your request for \'1984\' has been approved! Borrow code: BOR-083FAF11. Due date: Mar 16, 2026', 'Book Approved', 0, '2026-03-02 02:59:54'),
(151, 7, 'New Member Registered: u (u@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-02 03:45:17'),
(152, 48, 'Admin has issued your Library Book Card ID: LIB-3322-5740. You can now borrow books!', 'Activation', 0, '2026-03-02 03:46:21'),
(153, 48, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-02 03:46:48'),
(154, 7, 'New Borrow Request from u for the book: 1984', 'Admin Alert', 0, '2026-03-02 03:46:49'),
(155, 48, 'Your request for \'1984\' has been approved! Borrow code: BOR-8F96F29B. Due date: Mar 16, 2026', 'Book Approved', 0, '2026-03-02 03:47:14'),
(156, 46, 'Your request for \'bass\' has been approved! Borrow code: BOR-F64DA847. Due date: Mar 16, 2026', 'Book Approved', 0, '2026-03-02 03:54:19'),
(157, 7, 'New Member Registered: yy (yy@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-02 04:19:00'),
(158, 7, 'New Member Registered: uyu (li@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-02 15:14:52'),
(159, 50, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-02 15:46:38'),
(160, 7, 'New Borrow Request from uyu for the book: 1984', 'Admin Alert', 0, '2026-03-02 15:46:38'),
(161, 50, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-02 15:49:16'),
(162, 7, 'New Borrow Request from uyu for the book: bass', 'Admin Alert', 0, '2026-03-02 15:49:16'),
(163, 50, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-02 16:00:15'),
(164, 7, 'New Borrow Request from uyu for the book: The Great Gatsby', 'Borrow Request', 0, '2026-03-02 16:00:15'),
(165, 50, 'Admin has issued your Library Book Card ID: LIB-3718-2456. You can now borrow books!', 'Activation', 0, '2026-03-02 16:04:46'),
(166, 50, 'Your request to borrow \'The Hobbit\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-02 16:09:28'),
(167, 7, 'New Borrow Request from uyu for the book: The Hobbit', 'Borrow Request', 0, '2026-03-02 16:09:28'),
(168, 50, 'Your request for \'The Hobbit\' has been approved! Borrow code: BOR-D01EEB49. Due date: Mar 16, 2026', 'Book Approved', 0, '2026-03-02 16:44:54'),
(169, 50, 'Your request for \'The Great Gatsby\' has been approved! Borrow code: BOR-531F2F43. Due date: Mar 16, 2026', 'Book Approved', 0, '2026-03-02 16:48:02'),
(170, 50, 'Your request for \'bass\' has been approved! Borrow code: BOR-7D19E9C2. Due date: Mar 16, 2026', 'Book Approved', 0, '2026-03-02 20:52:29'),
(171, 50, 'Your request to borrow \'jhn\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-02 20:58:33'),
(172, 7, 'New Borrow Request from uyu for the book: jhn', 'Borrow Request', 0, '2026-03-02 20:58:34'),
(173, 7, 'New Member Registered: lumen (lumen@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-03 15:50:18'),
(174, 51, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-03 15:50:19'),
(175, 7, 'New Borrow Request from lumen for the book: 1984', 'Borrow Request', 0, '2026-03-03 15:50:19'),
(176, 51, 'Admin has issued your Library Book Card ID: LIB-8040-6686. You can now borrow books!', 'Activation', 0, '2026-03-03 15:51:11'),
(177, 51, 'Your request to borrow \'jhn\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-03 15:53:15'),
(178, 7, 'New Borrow Request from lumen for the book: jhn', 'Borrow Request', 0, '2026-03-03 15:53:15'),
(179, 7, 'New Member Registered: john (john@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-04 20:46:55'),
(180, 52, 'Your request to borrow \'1984\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-04 20:47:36'),
(181, 7, 'New Borrow Request from john for the book: 1984', 'Borrow Request', 0, '2026-03-04 20:47:36'),
(182, 52, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-04 20:48:04'),
(183, 7, 'New Borrow Request from john for the book: bass', 'Borrow Request', 0, '2026-03-04 20:48:04'),
(184, 52, 'Admin has issued your Library Book Card ID: LIB-6564-6045. You can now borrow books!', 'Activation', 0, '2026-03-04 20:48:56'),
(185, 27, 'Admin has issued your Library Book Card ID: LIB-4373-9121. You can now borrow books!', 'Activation', 0, '2026-03-04 20:50:26'),
(186, 52, 'Your request to borrow \'jhn\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-04 20:52:31'),
(187, 7, 'New Borrow Request from john for the book: jhn', 'Borrow Request', 0, '2026-03-04 20:52:31'),
(188, 52, 'Your request to borrow \'the great \' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-04 20:52:33'),
(189, 7, 'New Borrow Request from john for the book: the great ', 'Borrow Request', 0, '2026-03-04 20:52:33'),
(190, 52, 'Your request for \'the great \' has been approved! Borrow code: BOR-E410B723. Due date: Mar 18, 2026', 'Book Approved', 0, '2026-03-04 20:53:40'),
(191, 52, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-04 21:19:44'),
(192, 7, 'New Borrow Request from john for the book: The Great Gatsby', 'Borrow Request', 0, '2026-03-04 21:19:44'),
(193, 46, 'Your request to borrow \'autentic poetry\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-07 05:30:46'),
(194, 7, 'New Borrow Request from marie for the book: autentic poetry', 'Borrow Request', 0, '2026-03-07 05:30:46'),
(195, 46, 'Your request for \'autentic poetry\' has been approved! Borrow code: BOR-15E94857. Due date: Mar 21, 2026', 'Book Approved', 0, '2026-03-07 05:31:24'),
(196, 41, 'Your request for \'bass\' has been approved! Borrow code: BOR-A940E644. Due date: Mar 23, 2026', 'Book Approved', 0, '2026-03-09 08:00:55'),
(197, 35, 'Your request to borrow \'tapon sylvesta\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:23:14'),
(198, 7, 'New Borrow Request from armel for the book: tapon sylvesta', 'Borrow Request', 0, '2026-03-09 13:23:14'),
(199, 35, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:25:40'),
(200, 7, 'New Borrow Request from armel for the book: bass', 'Borrow Request', 0, '2026-03-09 13:25:40'),
(201, 17, 'Your request to borrow \'autentic poetry\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:43:35'),
(202, 7, 'New Borrow Request from pavel for the book: autentic poetry', 'Borrow Request', 0, '2026-03-09 13:43:35'),
(203, 17, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:43:37'),
(204, 7, 'New Borrow Request from pavel for the book: bass', 'Borrow Request', 0, '2026-03-09 13:43:37'),
(205, 17, 'Your request to borrow \'jhn\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:43:46'),
(206, 7, 'New Borrow Request from pavel for the book: jhn', 'Borrow Request', 0, '2026-03-09 13:43:46'),
(207, 17, 'Your request to borrow \'tapon sylvesta\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:43:49'),
(208, 7, 'New Borrow Request from pavel for the book: tapon sylvesta', 'Borrow Request', 0, '2026-03-09 13:43:49'),
(209, 17, 'Your request to borrow \'the great \' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:45:02'),
(210, 7, 'New Borrow Request from pavel for the book: the great ', 'Borrow Request', 0, '2026-03-09 13:45:02'),
(211, 9, 'Your request to borrow \'autentic poetry\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:45:24'),
(212, 7, 'New Borrow Request from cliford for the book: autentic poetry', 'Borrow Request', 0, '2026-03-09 13:45:24'),
(213, 9, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-09 13:45:41'),
(214, 7, 'New Borrow Request from cliford for the book: bass', 'Borrow Request', 0, '2026-03-09 13:45:41'),
(215, 46, 'Your request to borrow \'holly bible\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-11 06:01:09'),
(216, 7, 'New Borrow Request from marie for the book: holly bible', 'Borrow Request', 0, '2026-03-11 06:01:09'),
(217, 46, 'Your request for \'holly bible\' has been approved! Borrow code: BOR-90195D70. Due date: Mar 25, 2026', 'Book Approved', 0, '2026-03-11 06:02:13'),
(218, 43, 'Your request to borrow \'holly bible\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-11 06:06:57'),
(219, 7, 'New Borrow Request from delvanie for the book: holly bible', 'Borrow Request', 0, '2026-03-11 06:06:57'),
(220, 38, 'Admin has issued your Library Book Card ID: LIB-1714-5345. You can now borrow books!', 'Activation', 0, '2026-03-12 09:54:33'),
(221, 28, 'Admin has issued your Library Book Card ID: LIB-6290-8435. You can now borrow books!', 'Activation', 0, '2026-03-12 09:55:01'),
(222, 7, 'New Member Registered: meme (meme@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-12 10:48:27'),
(223, 53, 'Your request to borrow \'cameroon on fire\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-12 10:49:36'),
(224, 7, 'New Borrow Request from meme for the book: cameroon on fire', 'Borrow Request', 0, '2026-03-12 10:49:36'),
(225, 53, 'Admin has issued your Library Book Card ID: LIB-4892-6269. You can now borrow books!', 'Activation', 0, '2026-03-12 10:50:13'),
(226, 53, 'Your request for \'cameroon on fire\' has been approved! Borrow code: BOR-B401A441. Due date: Mar 26, 2026', 'Book Approved', 0, '2026-03-12 10:50:37'),
(227, 53, 'Your request to borrow \'le bron games\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-12 14:33:47'),
(228, 7, 'New Borrow Request from meme for the book: le bron games', 'Borrow Request', 0, '2026-03-12 14:33:47'),
(229, 53, 'Your request for \'le bron games\' has been approved! Borrow code: BOR-448AD233. Due date: Mar 26, 2026', 'Book Approved', 0, '2026-03-12 14:34:58'),
(230, 7, 'New Member Registered: soso (soso@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-14 10:06:31'),
(231, 54, 'Your request to borrow \'mm\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-14 10:06:41'),
(232, 7, 'New Borrow Request from soso for the book: mm', 'Borrow Request', 0, '2026-03-14 10:06:41'),
(233, 54, 'Admin has issued your Library Book Card ID: LIB-2085-2146. You can now borrow books!', 'Activation', 0, '2026-03-14 10:07:07'),
(234, 54, 'Your request for \'mm\' has been approved! Borrow code: BOR-B42AC3C4. Due date: Mar 28, 2026', 'Book Approved', 0, '2026-03-14 10:07:30'),
(235, 26, 'Admin has issued your Library Book Card ID: LIB-1395-3958. You can now borrow books!', 'Activation', 0, '2026-03-14 11:22:30'),
(236, 45, 'Admin has issued your Library Book Card ID: LIB-8656-7583. You can now borrow books!', 'Activation', 0, '2026-03-14 11:23:51'),
(237, 51, 'Your request for \'jhn\' has been approved! Borrow code: BOR-DE8F7673. Due date: Mar 28, 2026', 'Book Approved', 0, '2026-03-14 11:28:05'),
(238, 7, 'New Member Registered: laure (laura@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-14 11:47:52'),
(239, 35, 'Your request for \'tapon sylvesta\' has been approved! Borrow code: BOR-23B74784. Due date: Mar 28, 2026', 'Book Approved', 0, '2026-03-14 20:51:56'),
(240, 35, 'Your request for \'bass\' has been approved! Borrow code: BOR-1123D872. Due date: Mar 28, 2026', 'Book Approved', 0, '2026-03-14 20:52:12'),
(241, 35, 'Your request to borrow \'autentic poetry\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-15 17:36:27'),
(242, 7, 'New Borrow Request from armel for the book: autentic poetry', 'Borrow Request', 0, '2026-03-15 17:36:27'),
(243, 7, 'New Member Registered: michael (michael@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-17 08:50:23'),
(244, 56, 'Your request to borrow \'the rothen egg\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-17 08:52:40'),
(245, 7, 'New Borrow Request from michael for the book: the rothen egg', 'Borrow Request', 0, '2026-03-17 08:52:40'),
(246, 56, 'Admin has issued your Library Book Card ID: LIB-7970-4427. You can now borrow books!', 'Activation', 0, '2026-03-17 08:53:20'),
(247, 56, 'Your request for \'the rothen egg\' has been approved! Borrow code: BOR-52E269C9. Due date: Mar 31, 2026', 'Book Approved', 0, '2026-03-17 08:53:44'),
(248, 46, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-17 16:08:56'),
(249, 7, 'New Borrow Request from marie for the book: bass', 'Borrow Request', 0, '2026-03-17 16:08:56'),
(250, 52, 'Your request for \'bass\' has been approved! Borrow code: BOR-0337DF48. Due date: Mar 31, 2026', 'Book Approved', 0, '2026-03-17 16:11:53'),
(251, 52, 'Your request for \'jhn\' has been rejected. Please contact the librarian for more information.', 'Request Rejected', 0, '2026-03-17 16:12:03'),
(252, 43, 'Your request to borrow \'the baron\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-18 09:10:49'),
(253, 7, 'New Borrow Request from delvanie for the book: the baron', 'Borrow Request', 0, '2026-03-18 09:10:49'),
(254, 43, 'Your request for \'the baron\' has been approved! Borrow code: BOR-A28684CB. Due date: Apr 01, 2026', 'Book Approved', 0, '2026-03-18 09:11:24'),
(255, 7, 'New Member Registered: rodrigue (rodrique@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-18 09:41:27'),
(256, 57, 'Your request to borrow \'the proffesor rodrigue\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-18 09:41:52'),
(257, 7, 'New Borrow Request from rodrigue for the book: the proffesor rodrigue', 'Borrow Request', 0, '2026-03-18 09:41:52'),
(258, 57, 'Admin has issued your Library Book Card ID: LIB-7658-5107. You can now borrow books!', 'Activation', 0, '2026-03-18 09:42:44'),
(259, 57, 'Your request for \'the proffesor rodrigue\' has been approved! Borrow code: BOR-45E98AA5. Due date: Apr 01, 2026', 'Book Approved', 0, '2026-03-18 09:43:19'),
(260, 7, 'New Member Registered: mme (mme@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-18 13:02:34'),
(261, 58, 'Your request to borrow \'the baron\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-18 13:04:17'),
(262, 7, 'New Borrow Request from mme for the book: the baron', 'Borrow Request', 0, '2026-03-18 13:04:17'),
(263, 58, 'Your request to borrow \'bass\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-18 13:10:22'),
(264, 7, 'New Borrow Request from mme for the book: bass', 'Borrow Request', 0, '2026-03-18 13:10:22'),
(265, 58, 'Admin has issued your Library Book Card ID: LIB-6484-8119. You can now borrow books!', 'Activation', 0, '2026-03-18 13:10:48'),
(266, 58, 'Your request for \'bass\' has been approved! Borrow code: BOR-E7ED29A2. Due date: Apr 01, 2026', 'Book Approved', 0, '2026-03-18 13:12:18'),
(267, 52, 'Your request for \'The Great Gatsby\' has been approved! Borrow code: BOR-CD77CE8B. Due date: Apr 01, 2026', 'Book Approved', 0, '2026-03-18 13:36:06'),
(268, 43, 'Your request for \'holly bible\' has been approved! Borrow code: BOR-3547733E. Due date: Apr 01, 2026', 'Book Approved', 0, '2026-03-18 13:36:47'),
(269, 34, 'Your request to borrow \'the baron\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-19 01:55:48'),
(270, 7, 'New Borrow Request from joy for the book: the baron', 'Borrow Request', 0, '2026-03-19 01:55:48'),
(271, 43, 'Your request to borrow \'the baron\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-19 02:24:38'),
(272, 7, 'New Borrow Request from delvanie for the book: the baron', 'Borrow Request', 0, '2026-03-19 02:24:38'),
(273, 43, 'Your request for \'the baron\' has been approved! Borrow code: BOR-18418F9C. Due date: Apr 02, 2026', 'Book Approved', 0, '2026-03-19 02:25:12'),
(274, 43, 'Your request to borrow \'berber\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-19 03:00:28'),
(275, 7, 'New Borrow Request from delvanie for the book: berber', 'Borrow Request', 0, '2026-03-19 03:00:28'),
(276, 43, 'Your request for \'berber\' has been approved! Borrow code: BOR-14C3AFFF. Due date: Apr 02, 2026', 'Book Approved', 0, '2026-03-19 03:03:35'),
(277, 44, 'Your request to borrow \'the proffesor rodrigue\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-19 07:40:05'),
(278, 7, 'New Borrow Request from michelle for the book: the proffesor rodrigue', 'Borrow Request', 0, '2026-03-19 07:40:05'),
(279, 44, 'Your request for \'the proffesor rodrigue\' has been approved! Borrow code: BOR-045884DB. Due date: Apr 02, 2026', 'Book Approved', 0, '2026-03-19 07:42:18'),
(280, 7, 'Your request to borrow \'joy of living\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-19 11:29:46'),
(281, 7, 'New Borrow Request from PRINCESSE for the book: joy of living', 'Borrow Request', 0, '2026-03-19 11:29:46'),
(282, 7, 'New Member Registered: Njoume (njoumejabin01@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-19 11:30:55'),
(283, 59, 'Your request to borrow \'joy of living\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-19 11:31:37'),
(284, 7, 'New Borrow Request from Njoume for the book: joy of living', 'Borrow Request', 0, '2026-03-19 11:31:37'),
(285, 59, 'Admin has issued your Library Book Card ID: LIB-2024-6724. You can now borrow books!', 'Activation', 0, '2026-03-19 11:32:27'),
(286, 59, 'Your request for \'joy of living\' has been approved! Borrow code: BOR-02BA7FFE. Due date: Apr 03, 2026', 'Book Approved', 0, '2026-03-19 11:33:00'),
(287, 7, 'New Member Registered: bami (bami@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-26 03:11:03'),
(288, 60, 'Your request to borrow \'joy of living\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-26 03:11:34'),
(289, 7, 'New Borrow Request from bami for the book: joy of living', 'Borrow Request', 0, '2026-03-26 03:11:34'),
(290, 60, 'Admin has issued your Library Book Card ID: LIB-4577-8544. You can now borrow books!', 'Activation', 0, '2026-03-26 03:12:53'),
(291, 60, 'Your request for \'joy of living\' has been approved! Borrow code: BOR-D69104D8. Due date: Apr 09, 2026', 'Book Approved', 0, '2026-03-26 03:13:24'),
(292, 60, 'Your request to borrow \'the stoborn tree\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-26 03:25:56'),
(293, 7, 'New Borrow Request from bami for the book: the stoborn tree', 'Borrow Request', 0, '2026-03-26 03:25:56'),
(294, 7, 'New Member Registered: MR FABRICE (MRFABRICE@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-26 17:51:20'),
(295, 61, 'Your request to borrow \'the baron\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-26 17:56:03'),
(296, 7, 'New Borrow Request from MR FABRICE for the book: the baron', 'Borrow Request', 0, '2026-03-26 17:56:03'),
(297, 61, 'Your request to borrow \'objet oriented programming\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-26 17:56:23'),
(298, 7, 'New Borrow Request from MR FABRICE for the book: objet oriented programming', 'Borrow Request', 0, '2026-03-26 17:56:23'),
(299, 7, 'New Member Registered: TCHINDA (TCHINDA@EMAIL.COM). Needs a Library Card ID.', 'New User', 0, '2026-03-26 17:58:55'),
(300, 62, 'Your request to borrow \'objet oriented programming\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-26 17:59:29'),
(301, 7, 'New Borrow Request from TCHINDA for the book: objet oriented programming', 'Borrow Request', 0, '2026-03-26 17:59:29'),
(302, 62, 'Admin has issued your Library Book Card ID: LIB-8730-2828. You can now borrow books!', 'Activation', 0, '2026-03-26 18:03:02'),
(303, 62, 'Your request for \'objet oriented programming\' has been approved! Borrow code: BOR-90659ABA. Due date: Apr 09, 2026', 'Book Approved', 0, '2026-03-26 18:03:41'),
(304, 7, 'Your request to borrow \'jhn\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-27 15:41:25'),
(305, 7, 'New Borrow Request from PRINCESSE for the book: jhn', 'Borrow Request', 0, '2026-03-27 15:41:25'),
(306, 7, 'New Member Registered: jefta (jefta@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-31 13:06:20'),
(307, 63, 'Your request to borrow \'The Great Gatsby\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-31 13:10:45'),
(308, 7, 'New Borrow Request from jefta for the book: The Great Gatsby', 'Borrow Request', 0, '2026-03-31 13:10:45'),
(309, 63, 'Your request to borrow \'objet oriented programming\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-03-31 13:10:54'),
(310, 7, 'New Borrow Request from jefta for the book: objet oriented programming', 'Borrow Request', 0, '2026-03-31 13:10:54'),
(311, 63, 'Admin has issued your Library Book Card ID: LIB-8318-7149. You can now borrow books!', 'Activation', 0, '2026-03-31 13:12:12'),
(312, 63, 'Your request for \'objet oriented programming\' has been approved! Borrow code: BOR-A4A6742E. Due date: Apr 14, 2026', 'Book Approved', 0, '2026-03-31 13:12:43'),
(313, 7, 'New Member Registered: eyenga (eyenga@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-31 18:36:57'),
(314, 7, 'New Member Registered: eyenga (eyengaa@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-31 18:41:09'),
(315, 7, 'New Member Registered: eyenga (miracle@email.com). Needs a Library Card ID.', 'New User', 0, '2026-03-31 18:42:46'),
(316, 66, 'Your request to borrow \'the rothen egg\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-04-01 03:41:09'),
(317, 7, 'New Borrow Request from eyenga for the book: the rothen egg', 'Borrow Request', 0, '2026-04-01 03:41:09'),
(318, 42, 'Your request to borrow \'joy of living\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-04-03 01:07:48'),
(319, 7, 'New Borrow Request from brunell for the book: joy of living', 'Borrow Request', 0, '2026-04-03 01:07:48'),
(320, 42, 'Your request for \'joy of living\' has been approved! Borrow code: BOR-215F8418. Due date: Apr 17, 2026', 'Book Approved', 0, '2026-04-03 01:09:45'),
(321, 42, 'Your request to borrow \'pure maths \' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-04-03 01:25:21'),
(322, 7, 'New Borrow Request from brunell for the book: pure maths ', 'Borrow Request', 0, '2026-04-03 01:25:21'),
(323, 7, 'New Member Registered: defense (defense@email.com). Needs a Library Card ID.', 'New User', 0, '2026-04-03 01:44:46'),
(324, 67, 'Your request to borrow \'jhn\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-04-03 01:45:26'),
(325, 7, 'New Borrow Request from defense for the book: jhn', 'Borrow Request', 0, '2026-04-03 01:45:26'),
(326, 67, 'Admin has issued your Library Book Card ID: LIB-6469-9012. You can now borrow books!', 'Activation', 0, '2026-04-03 01:46:26'),
(327, 64, 'Admin has issued your Library Book Card ID: LIB-4957-8491. You can now borrow books!', 'Activation', 0, '2026-04-03 01:47:25'),
(328, 67, 'Your request for \'jhn\' has been approved! Borrow code: BOR-48B09A69. Due date: Apr 04, 2026', 'Book Approved', 0, '2026-04-03 01:47:45'),
(329, 42, 'Your request for \'pure maths \' has been approved! Borrow code: BOR-8316CADD. Due date: Apr 17, 2026', 'Book Approved', 0, '2026-04-03 02:11:11'),
(330, 7, 'New Member Registered: miquel (miquel@email.com). Needs a Library Card ID.', 'New User', 0, '2026-04-03 22:41:39'),
(331, 68, 'Your request to borrow \'joy of living\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-04-03 22:42:11'),
(332, 7, 'New Borrow Request from miquel for the book: joy of living', 'Borrow Request', 0, '2026-04-03 22:42:11'),
(333, 68, 'Admin has issued your Library Book Card ID: LIB-2765-4010. You can now borrow books!', 'Activation', 0, '2026-04-03 22:46:36'),
(334, 68, 'Your request for \'joy of living\' has been approved! Borrow code: BOR-7CBAB571. Due date: Apr 18, 2026', 'Book Approved', 0, '2026-04-03 22:47:49'),
(335, 7, 'New Member Registered: lottin (loyyin@email.com). Needs a Library Card ID.', 'New User', 0, '2026-04-04 13:18:04'),
(336, 69, 'Your request to borrow \'dekini\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-04-04 13:18:57'),
(337, 7, 'New Borrow Request from lottin for the book: dekini', 'Borrow Request', 0, '2026-04-04 13:18:57'),
(338, 69, 'Admin has issued your Library Book Card ID: LIB-3552-4270. You can now borrow books!', 'Activation', 0, '2026-04-04 13:20:21'),
(339, 69, 'Your request for \'dekini\' has been approved! Borrow code: BOR-0ECB965E. Due date: Apr 18, 2026', 'Book Approved', 0, '2026-04-04 13:20:57'),
(340, 65, 'Admin has issued your Library Book Card ID: LIB-5246-9948. You can now borrow books!', 'Activation', 0, '2026-04-04 14:50:56'),
(341, 7, 'New Member Registered: fami (fami@email.com). Needs a Library Card ID.', 'New User', 0, '2026-05-04 08:59:38'),
(342, 70, 'Your request to borrow \'jhn\' has been sent to the Admin for approval.', 'Borrow Request', 0, '2026-05-04 09:01:09'),
(343, 7, 'New Borrow Request from fami for the book: jhn', 'Borrow Request', 0, '2026-05-04 09:01:09'),
(344, 70, 'Admin has issued your Library Book Card ID: LIB-9278-1612. You can now borrow books!', 'Activation', 0, '2026-05-04 09:01:51'),
(345, 70, 'Your request for \'jhn\' has been approved! Borrow code: BOR-EDEE70E1. Due date: May 18, 2026', 'Book Approved', 0, '2026-05-04 09:02:20');

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `book_id` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected','fulfilled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `request_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `user_id`, `book_id`, `status`, `created_at`, `request_date`) VALUES
(1, 1, 0, 'rejected', '2026-02-06 04:34:31', '2026-02-06 05:34:31'),
(2, 1, 0, 'rejected', '2026-02-06 04:39:00', '2026-02-06 05:39:00'),
(3, 1, 1, 'rejected', '2026-02-06 04:42:00', '2026-02-06 05:42:00'),
(4, 1, 1, 'rejected', '2026-02-06 04:42:01', '2026-02-06 05:42:01'),
(5, 1, 1, 'rejected', '2026-02-06 04:42:02', '2026-02-06 05:42:02'),
(6, 1, 1, 'rejected', '2026-02-06 04:42:03', '2026-02-06 05:42:03'),
(7, 1, 1, 'rejected', '2026-02-06 04:42:03', '2026-02-06 05:42:03'),
(8, 1, 1, 'rejected', '2026-02-06 04:42:03', '2026-02-06 05:42:03'),
(9, 1, 1, 'rejected', '2026-02-06 04:42:04', '2026-02-06 05:42:04'),
(10, 1, 1, 'rejected', '2026-02-06 04:42:04', '2026-02-06 05:42:04'),
(11, 1, 1, 'rejected', '2026-02-06 04:42:05', '2026-02-06 05:42:05'),
(12, 1, 1, 'rejected', '2026-02-06 04:42:05', '2026-02-06 05:42:05'),
(13, 1, 1, 'rejected', '2026-02-06 04:42:06', '2026-02-06 05:42:06'),
(14, 9, 5, 'approved', '2026-02-11 22:41:03', '2026-02-11 23:41:03'),
(15, 9, 3, 'approved', '2026-02-11 22:41:36', '2026-02-11 23:41:36'),
(16, 9, 4, 'approved', '2026-02-11 22:41:39', '2026-02-11 23:41:39'),
(17, 9, 6, 'approved', '2026-02-11 22:41:42', '2026-02-11 23:41:42'),
(18, 17, 5, 'approved', '2026-02-12 06:22:10', '2026-02-12 07:22:10'),
(19, 13, 5, 'approved', '2026-02-12 23:09:58', '2026-02-13 00:09:58'),
(20, 30, 5, 'approved', '2026-02-13 23:21:50', '2026-02-14 00:21:50'),
(21, 21, 5, 'approved', '2026-02-14 00:56:41', '2026-02-14 01:56:41'),
(22, 34, 5, 'approved', '2026-02-14 01:12:51', '2026-02-14 02:12:51'),
(23, 35, 5, 'approved', '2026-02-15 14:25:49', '2026-02-15 14:25:49'),
(24, 35, 4, 'approved', '2026-02-15 15:05:34', '2026-02-15 15:05:34'),
(25, 36, 5, 'approved', '2026-02-15 20:10:43', '2026-02-15 20:10:43'),
(26, 17, 5, 'approved', '2026-02-15 20:14:48', '2026-02-15 20:14:48'),
(27, 37, 5, 'approved', '2026-02-15 20:20:30', '2026-02-15 20:20:30'),
(28, 4, 5, 'approved', '2026-02-15 20:24:29', '2026-02-15 20:24:29'),
(29, 33, 5, 'rejected', '2026-02-15 20:34:49', '2026-02-15 20:34:49'),
(30, 33, 3, 'approved', '2026-02-15 20:35:05', '2026-02-15 20:35:05'),
(31, 17, 6, 'approved', '2026-02-15 20:40:28', '2026-02-15 20:40:28'),
(32, 17, 3, 'approved', '2026-02-15 20:44:04', '2026-02-15 20:44:04'),
(33, 17, 4, 'approved', '2026-02-15 20:44:11', '2026-02-15 20:44:11'),
(34, 17, 6, 'approved', '2026-02-15 22:55:48', '2026-02-15 22:55:48'),
(35, 20, 6, 'approved', '2026-02-16 05:34:43', '2026-02-16 05:34:43'),
(36, 34, 3, 'approved', '2026-02-16 05:48:09', '2026-02-16 05:48:09'),
(37, 40, 5, 'approved', '2026-02-16 07:38:52', '2026-02-15 20:38:52'),
(38, 40, 3, 'approved', '2026-02-16 07:39:17', '2026-02-15 20:39:17'),
(39, 40, 6, 'approved', '2026-02-16 13:04:50', '2026-02-16 02:04:50'),
(40, 41, 5, 'approved', '2026-02-18 06:56:22', '2026-02-17 19:56:22'),
(41, 41, 3, 'approved', '2026-02-18 07:05:12', '2026-02-17 20:05:12'),
(42, 41, 6, 'pending', '2026-02-18 07:05:32', '2026-02-17 20:05:32'),
(43, 41, 4, 'approved', '2026-02-18 07:05:38', '2026-02-17 20:05:38'),
(44, 17, 6, 'pending', '2026-02-19 06:15:10', '2026-02-19 07:15:10'),
(45, 42, 5, 'approved', '2026-02-20 06:40:29', '2026-02-20 07:40:29'),
(46, 42, 6, 'approved', '2026-02-20 06:40:40', '2026-02-20 07:40:40'),
(47, 42, 4, 'approved', '2026-02-20 06:42:15', '2026-02-20 07:42:15'),
(48, 43, 5, 'approved', '2026-02-20 13:31:54', '2026-02-20 14:31:54'),
(49, 43, 6, 'approved', '2026-02-20 13:32:04', '2026-02-20 14:32:04'),
(50, 43, 3, 'approved', '2026-02-20 13:32:13', '2026-02-20 14:32:13'),
(51, 44, 4, 'approved', '2026-02-22 19:37:11', '2026-02-22 20:37:11'),
(52, 44, 3, 'approved', '2026-02-22 19:37:27', '2026-02-22 20:37:27'),
(53, 46, 4, 'approved', '2026-02-28 11:22:44', '2026-02-28 12:22:44'),
(54, 46, 3, 'approved', '2026-02-28 11:55:52', '2026-02-28 12:55:52'),
(55, 47, 3, 'approved', '2026-03-01 06:58:58', '2026-03-01 07:58:58'),
(56, 47, 5, 'approved', '2026-03-02 02:59:33', '2026-03-02 03:59:33'),
(57, 48, 5, 'approved', '2026-03-02 03:46:48', '2026-03-02 04:46:48'),
(58, 50, 5, 'rejected', '2026-03-02 15:46:38', '2026-03-02 16:46:38'),
(59, 50, 3, 'approved', '2026-03-02 15:49:16', '2026-03-02 16:49:16'),
(60, 50, 4, 'approved', '2026-03-02 16:00:14', '2026-03-02 17:00:14'),
(61, 50, 6, 'approved', '2026-03-02 16:09:28', '2026-03-02 17:09:28'),
(62, 50, 8, 'pending', '2026-03-02 20:58:33', '2026-03-02 21:58:33'),
(63, 51, 5, 'pending', '2026-03-03 15:50:19', '2026-03-03 16:50:19'),
(64, 51, 8, 'approved', '2026-03-03 15:53:15', '2026-03-03 16:53:15'),
(65, 52, 5, 'pending', '2026-03-04 20:47:36', '2026-03-04 21:47:36'),
(66, 52, 3, 'approved', '2026-03-04 20:48:04', '2026-03-04 21:48:04'),
(67, 52, 8, 'rejected', '2026-03-04 20:52:31', '2026-03-04 21:52:31'),
(68, 52, 9, 'approved', '2026-03-04 20:52:33', '2026-03-04 21:52:33'),
(69, 52, 4, 'approved', '2026-03-04 21:19:44', '2026-03-04 22:19:44'),
(70, 46, 10, 'approved', '2026-03-07 05:30:46', '2026-03-07 06:30:46'),
(71, 35, 11, 'approved', '2026-03-09 13:23:14', '2026-03-09 14:23:14'),
(72, 35, 3, 'approved', '2026-03-09 13:25:40', '2026-03-09 14:25:40'),
(73, 17, 10, 'pending', '2026-03-09 13:43:35', '2026-03-09 14:43:35'),
(74, 17, 3, 'pending', '2026-03-09 13:43:37', '2026-03-09 14:43:37'),
(75, 17, 8, 'pending', '2026-03-09 13:43:46', '2026-03-09 14:43:46'),
(76, 17, 11, 'pending', '2026-03-09 13:43:49', '2026-03-09 14:43:49'),
(77, 17, 9, 'pending', '2026-03-09 13:45:02', '2026-03-09 14:45:02'),
(78, 9, 10, 'pending', '2026-03-09 13:45:24', '2026-03-09 14:45:24'),
(79, 9, 3, 'pending', '2026-03-09 13:45:41', '2026-03-09 14:45:41'),
(80, 46, 13, 'approved', '2026-03-11 06:01:09', '2026-03-11 07:01:09'),
(81, 43, 13, 'approved', '2026-03-11 06:06:57', '2026-03-11 07:06:57'),
(82, 53, 14, 'approved', '2026-03-12 10:49:36', '2026-03-12 11:49:36'),
(83, 53, 12, 'approved', '2026-03-12 14:33:47', '2026-03-12 15:33:47'),
(84, 54, 15, 'approved', '2026-03-14 10:06:41', '2026-03-14 11:06:41'),
(85, 35, 10, 'pending', '2026-03-15 17:36:27', '2026-03-15 18:36:27'),
(86, 56, 16, 'approved', '2026-03-17 08:52:40', '2026-03-17 09:52:40'),
(87, 46, 3, 'pending', '2026-03-17 16:08:55', '2026-03-17 17:08:55'),
(88, 43, 17, 'approved', '2026-03-18 09:10:49', '2026-03-18 10:10:49'),
(89, 57, 18, 'approved', '2026-03-18 09:41:52', '2026-03-18 10:41:52'),
(90, 58, 17, 'pending', '2026-03-18 13:04:17', '2026-03-18 14:04:17'),
(91, 58, 3, 'approved', '2026-03-18 13:10:22', '2026-03-18 14:10:22'),
(92, 34, 17, 'pending', '2026-03-19 01:55:48', '2026-03-19 02:55:48'),
(93, 43, 17, 'approved', '2026-03-19 02:24:38', '2026-03-19 03:24:38'),
(94, 43, 20, 'approved', '2026-03-19 03:00:28', '2026-03-19 04:00:28'),
(95, 44, 18, 'approved', '2026-03-19 07:40:05', '2026-03-19 08:40:05'),
(96, 7, 21, 'pending', '2026-03-19 11:29:46', '2026-03-19 12:29:46'),
(97, 59, 21, 'approved', '2026-03-19 11:31:36', '2026-03-19 12:31:36'),
(98, 60, 21, 'approved', '2026-03-26 03:11:34', '2026-03-26 04:11:34'),
(99, 60, 22, 'pending', '2026-03-26 03:25:56', '2026-03-26 04:25:56'),
(100, 61, 17, 'pending', '2026-03-26 17:56:03', '2026-03-26 18:56:03'),
(101, 61, 23, 'pending', '2026-03-26 17:56:23', '2026-03-26 18:56:23'),
(102, 62, 23, 'approved', '2026-03-26 17:59:28', '2026-03-26 18:59:28'),
(103, 7, 8, 'pending', '2026-03-27 15:41:25', '2026-03-27 16:41:25'),
(104, 63, 4, 'pending', '2026-03-31 13:10:45', '2026-03-31 15:10:45'),
(105, 63, 23, 'approved', '2026-03-31 13:10:54', '2026-03-31 15:10:54'),
(106, 66, 16, 'pending', '2026-04-01 03:41:09', '2026-04-01 07:11:09'),
(107, 42, 21, 'approved', '2026-04-03 01:07:48', '2026-04-03 02:07:48'),
(108, 42, 25, 'approved', '2026-04-03 01:25:21', '2026-04-03 02:25:21'),
(109, 67, 8, 'approved', '2026-04-03 01:45:26', '2026-04-03 02:45:26'),
(110, 68, 21, 'approved', '2026-04-03 22:42:11', '2026-04-03 23:42:11'),
(111, 69, 24, 'approved', '2026-04-04 13:18:57', '2026-04-04 14:18:57'),
(112, 70, 8, 'approved', '2026-05-04 09:01:09', '2026-05-04 10:01:09');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('borrow_duration', '14'),
('fine_rate_per_day', '500'),
('library_name', 'Open Library System');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `borrow_code` varchar(20) NOT NULL,
  `borrow_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('active','returned','overdue') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_id`, `user_id`, `book_id`, `borrow_code`, `borrow_date`, `due_date`, `return_date`, `status`, `created_at`) VALUES
(3, 9, 3, 'BOR-4ACBFB44', '2026-02-13', '2026-02-27', '2026-03-01', 'returned', '2026-02-13 00:51:38'),
(4, 9, 4, 'BOR-F6128E38', '2026-02-13', '2026-02-27', '2026-02-16', 'returned', '2026-02-13 11:19:31'),
(10, 35, 4, 'BOR-EFE3AC08', '2026-02-15', '2026-03-01', '2026-03-09', 'returned', '2026-02-15 15:06:51'),
(16, 33, 3, 'BOR-BD142F4A', '2026-02-15', '2026-03-01', '2026-03-19', 'returned', '2026-02-15 20:38:04'),
(18, 17, 3, 'BOR-EAA95CD9', '2026-02-15', '2026-03-01', '2026-02-16', 'returned', '2026-02-15 20:46:24'),
(19, 17, 4, 'BOR-4A817D8B', '2026-02-15', '2026-03-01', '2026-03-13', 'returned', '2026-02-15 20:46:38'),
(23, 40, 3, 'BOR-BE4B9707', '2026-02-16', '2026-03-02', '2026-03-13', 'returned', '2026-02-16 07:40:02'),
(24, 34, 3, 'BOR-10015A58', '2026-02-16', '2026-03-02', '2026-03-26', 'returned', '2026-02-16 07:46:32'),
(31, 41, 4, 'BOR-13207B0B', '2026-02-18', '2026-03-04', '2026-04-04', 'returned', '2026-02-18 08:06:32'),
(34, 42, 4, 'BOR-E23CBF9C', '2026-02-20', '2026-03-06', '2026-03-14', 'returned', '2026-02-20 06:44:08'),
(37, 44, 4, 'BOR-97119743', '2026-02-22', '2026-03-08', '2026-03-13', 'returned', '2026-02-22 19:40:54'),
(38, 43, 3, 'BOR-37C4BCB4', '2026-02-22', '2026-03-08', '2026-02-22', 'returned', '2026-02-22 19:53:23'),
(39, 44, 3, 'BOR-1A8B36D1', '2026-02-22', '2026-03-08', '2026-03-13', 'returned', '2026-02-22 19:59:37'),
(40, 46, 4, 'BOR-85B7F7C1', '2026-02-28', '2026-03-14', '2026-03-18', 'returned', '2026-02-28 11:28:58'),
(44, 46, 3, 'BOR-F64DA847', '2026-03-02', '2026-03-16', '2026-03-17', 'returned', '2026-03-02 03:54:19'),
(50, 52, 9, 'BOR-E410B723', '2026-03-04', '2026-03-18', '2026-04-03', 'returned', '2026-03-04 20:53:40'),
(51, 46, 10, 'BOR-15E94857', '2026-03-07', '2026-03-21', NULL, 'overdue', '2026-03-07 05:31:24'),
(52, 41, 3, 'BOR-A940E644', '2026-03-09', '2026-03-23', NULL, 'overdue', '2026-03-09 08:00:55'),
(53, 14, 4, 'LIB2026-07DF', '2026-03-09', '2026-12-11', '2026-03-11', 'returned', '2026-03-09 10:19:21'),
(54, 46, 13, 'BOR-90195D70', '2026-03-11', '2026-03-25', NULL, 'overdue', '2026-03-11 06:02:13'),
(55, 46, 13, 'LIB2026-773C', '2026-03-11', '2026-03-11', '2026-03-13', 'returned', '2026-03-11 06:05:25'),
(56, 38, 3, 'LIB2026-72FC', '2026-03-11', '2026-03-12', '2026-03-13', 'returned', '2026-03-11 06:12:16'),
(57, 53, 14, 'BOR-B401A441', '2026-03-12', '2026-03-26', NULL, 'overdue', '2026-03-12 10:50:37'),
(58, 53, 12, 'BOR-448AD233', '2026-03-12', '2026-03-26', NULL, 'overdue', '2026-03-12 14:34:58'),
(59, 54, 15, 'BOR-B42AC3C4', '2026-03-14', '2026-03-28', NULL, 'overdue', '2026-03-14 10:07:29'),
(60, 51, 8, 'BOR-DE8F7673', '2026-03-14', '2026-03-28', '2026-04-03', 'returned', '2026-03-14 11:28:05'),
(61, 35, 11, 'BOR-23B74784', '2026-03-14', '2026-03-28', NULL, 'overdue', '2026-03-14 20:51:56'),
(62, 35, 3, 'BOR-1123D872', '2026-03-14', '2026-03-28', '2026-04-01', 'returned', '2026-03-14 20:52:12'),
(63, 56, 16, 'BOR-52E269C9', '2026-03-17', '2026-03-31', NULL, 'overdue', '2026-03-17 08:53:44'),
(64, 52, 3, 'BOR-0337DF48', '2026-03-17', '2026-03-31', NULL, 'overdue', '2026-03-17 16:11:53'),
(65, 43, 17, 'BOR-A28684CB', '2026-03-18', '2026-04-01', '2026-03-19', 'returned', '2026-03-18 09:11:24'),
(66, 57, 18, 'BOR-45E98AA5', '2026-03-18', '2026-04-01', '2026-03-19', 'returned', '2026-03-18 09:43:19'),
(67, 58, 3, 'BOR-E7ED29A2', '2026-03-18', '2026-04-01', NULL, 'overdue', '2026-03-18 13:12:18'),
(68, 52, 4, 'BOR-CD77CE8B', '2026-03-18', '2026-04-01', '2026-04-04', 'returned', '2026-03-18 13:36:06'),
(69, 43, 13, 'BOR-3547733E', '2026-03-18', '2026-04-01', '2026-04-01', 'returned', '2026-03-18 13:36:47'),
(70, 43, 17, 'BOR-18418F9C', '2026-03-19', '2026-04-02', '2026-03-19', 'returned', '2026-03-19 02:25:12'),
(71, 43, 20, 'BOR-14C3AFFF', '2026-03-19', '2026-04-02', NULL, 'overdue', '2026-03-19 03:03:35'),
(72, 19, 19, 'LIB2026-80EC', '2026-03-19', '2026-03-19', '2026-04-03', 'returned', '2026-03-19 03:18:39'),
(73, 44, 18, 'BOR-045884DB', '2026-03-19', '2026-04-02', '2026-04-04', 'returned', '2026-03-19 07:42:18'),
(74, 59, 21, 'BOR-02BA7FFE', '2026-03-19', '2026-04-03', '2026-03-19', 'returned', '2026-03-19 11:33:00'),
(75, 60, 21, 'BOR-D69104D8', '2026-03-26', '2026-04-09', '2026-03-26', 'returned', '2026-03-26 03:13:24'),
(76, 62, 23, 'BOR-90659ABA', '2026-03-26', '2026-04-09', '2026-03-26', 'returned', '2026-03-26 18:03:41'),
(77, 63, 23, 'BOR-A4A6742E', '2026-03-31', '2026-04-14', NULL, 'active', '2026-03-31 13:12:43'),
(78, 42, 21, 'BOR-215F8418', '2026-04-03', '2026-04-17', '2026-04-03', 'returned', '2026-04-03 01:09:44'),
(79, 67, 8, 'BOR-48B09A69', '2026-04-03', '2026-04-04', NULL, 'active', '2026-04-03 01:47:45'),
(80, 42, 25, 'BOR-8316CADD', '2026-04-03', '2026-04-17', NULL, 'active', '2026-04-03 02:11:11'),
(81, 68, 21, 'BOR-7CBAB571', '2026-04-04', '2026-04-18', '2026-04-04', 'returned', '2026-04-03 22:47:49'),
(82, 69, 24, 'BOR-0ECB965E', '2026-04-04', '2026-04-18', '2026-04-04', 'returned', '2026-04-04 13:20:57'),
(83, 70, 8, 'BOR-EDEE70E1', '2026-05-04', '2026-05-18', NULL, 'active', '2026-05-04 09:02:20');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `home_address` text DEFAULT NULL,
  `library_card_id` varchar(50) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `profile_status` enum('active','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('user','admin') DEFAULT 'user',
  `profile_picture` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone_number`, `home_address`, `library_card_id`, `password`, `profile_status`, `created_at`, `role`, `profile_picture`) VALUES
(7, 'PRINCESSE', 'princesse@email.com', '678066059', NULL, NULL, '$2y$10$M6AfVD0B/vTIBQIVlhNRROBACDAAZF2tqes92vYC2mnYwXOa6lzOi', 'active', '2026-01-30 00:38:18', 'admin', NULL),
(9, 'cliford', 'cliford@email.com', '65432432', NULL, 'LIB-4978-8717', '$2y$10$kwvuOsmM7.Div4XZCuc3zeBTuKBeO3QAwh.8ZrE0Xusv7fLWGywYq', 'active', '2026-01-30 02:22:58', 'user', 'profile_9_1770969240.JPG'),
(14, 'sonia', 'sonia@email.com', '654321', NULL, 'LIB-9175-1451', '$2y$10$aj96QJRSF2TkN/vq9lMIH.irQPDt/0OTYcqp882N4U7hnjljpjLRi', 'active', '2026-02-07 15:30:32', 'user', NULL),
(17, 'pavel', 'pavel@email.com', '7765432554', NULL, 'LIB-5773-1989', '$2y$10$IKmOTaTt4N2.w9JftOmJTeDwclRh3j/q2tL4dRTCcEXQmBQJ1494C', 'active', '2026-01-01 17:42:16', 'user', NULL),
(19, 'robin', 'robin@email.com', '7654326543', NULL, 'LIB-2657-3248', '$2y$10$uXXG4tnob/24.RdgDGVvWONhCZCGWg1jNn7GvfmRc95rayuXMGb6W', 'active', '2026-02-13 11:06:51', 'user', NULL),
(22, 'laura', 'laura@gmail.com', '4321`432', NULL, 'LIB-2649-9851', '$2y$10$OIspBelB2UD5yA0hD3dj1OGSb7QjZONNq/ISUSbMic1qRkmLh/rR6', 'active', '2026-02-13 15:21:29', 'user', NULL),
(26, 'trecy', 'trecy@gmail.com', NULL, NULL, 'LIB-1395-3958', '$2y$10$2EiqBGCA6TLb88KjZAgIUe2v807qP1zeAdKEDwdYVMTEVR99Fxr0q', 'active', '2026-02-13 16:30:05', 'user', NULL),
(30, 'ambe', 'ambe@email.com', '', NULL, 'LIB-7669-8903', '$2y$10$IB4sccVNgYk3n1QFP1HTZOB6BskNbKUGo4a070phEhQ7U/mcd7Kze', 'active', '2026-02-13 16:48:01', 'user', 'profile_30_1771030281.JPG'),
(33, 'mr deshnic', 'deshnic@email.com', '', NULL, 'LIB-4249-8149', '$2y$10$SUc6b87V0AbhUBw6.Ngp6u3AIfa8qOS/rYtCi8kStfgEhUSZ0GfVO', 'active', '2026-02-13 17:24:58', 'user', NULL),
(34, 'joy', 'joy@email.com', '6789078', NULL, 'LIB-2524-2443', '$2y$10$WghypEw5ldZHETpN7/qI9uVtziWAa1xLQZKdSg6vJvraTRtNYMTnq', 'active', '2026-02-14 01:11:00', 'user', 'profile_34_1771031880.JPG'),
(35, 'armel', 'armel@email.com', '34567890', NULL, 'LIB-6137-1609', '$2y$10$LLliheaVsnyRjFVFiZWlQOt5qnS0ZjT1G5f6PHsk8cHJhb07Mm1mG', 'active', '2026-02-15 14:22:28', 'user', 'profile_35_1771178184.JPG'),
(36, 'nidel', 'nidel@email.com', '45678', NULL, 'LIB-7789-2643', '$2y$10$DyIAo2cQBr7o594l0DRwfOJhMElsFp88BzG8ywz7wM07Ceireih6C', 'active', '2026-02-15 18:34:04', 'user', NULL),
(38, 'betrand', 'betrand@email.com', '23456789', NULL, 'LIB-1714-5345', '$2y$10$832ZEOLr2FC4.wz2VqNXUOFfiwIjLjEd8pPtLPBCeJFhBUgatRq8y', 'active', '2026-02-16 07:34:58', 'user', NULL),
(40, 'betrand', 'ojong1243@gmail.com', '1234567', NULL, 'LIB-2370-8747', '$2y$10$3xz1WJi56.xhCpZ1WFOu8OfiN.q92H1/WOXze3uL2wDDqNvW/Bive', 'active', '2026-02-16 07:36:25', 'user', 'profile_40_1771227829.JPG'),
(41, 'tsague', 'tresor@gmail.com', '678904534', NULL, 'LIB-8856-3017', '$2y$10$1oxjlt9OptGf9keahQslmOGMm7AjhBLrAzOc/3sCtAPpQoj7BMjba', 'active', '2026-02-16 13:17:46', 'user', 'profile_41_1771406881.JPG'),
(42, 'brunell', 'brunnel@email.com', '23456789', NULL, 'LIB-1187-1893', '$2y$10$VceH7lzvd5ZtZE/U.D3MruEA6o34x0oA3M9hPuAApeaiUHMJl0QGK', 'active', '2026-02-20 06:36:05', 'user', 'profile_42_1775179843.JPG'),
(43, 'delvanie', 'delvanie@email.com', '678900987', NULL, 'LIB-7572-9890', '$2y$10$pfDsYf9MB./oBTYNVQ2QfexTR/Bl3hMTLrk1jIzf6WkPU1nV2YNcS', 'active', '2026-02-20 13:29:41', 'user', 'profile_43_1773824997.JPG'),
(44, 'michelle', 'michelle@email.com', '765498765', NULL, 'LIB-4802-8370', '$2y$10$FXf7JUJUY.bDewH/W.Qbae2aMJd/xgX/huI.to0iuL7eeB9PeJVnC', 'active', '2026-02-22 19:27:28', 'user', 'profile_44_1771790751.JPG'),
(45, 'tambat', 'tambat@email.com', '09876544567', NULL, 'LIB-8656-7583', '$2y$10$Ak47NCAcQW.2j3Hj78L.g.fMf6pFJwwIUP6U6l2y/TNKqK1bcS4YW', 'active', '2026-02-28 11:01:57', 'user', NULL),
(46, 'marie', 'marie@email.com', '654321512', NULL, 'LIB-1111-6830', '$2y$10$hY5BvFdlbCDeiKk6NBknMuD8G6yoUli3tzr5bl3HYDTXeCQQRFQBu', 'active', '2026-02-28 11:15:04', 'user', 'profile_46_1773763834.jpg'),
(51, 'lumen', 'lumen@email.com', '678066059', NULL, 'LIB-8040-6686', '$2y$10$w7JOWOcaKXat3y0ziZAGpeBPHj.pvAl2sr4jJ5Km.v27ZcZLzX6Hq', 'active', '2026-03-03 15:50:18', 'user', NULL),
(52, 'john', 'john@email.com', '676544567', NULL, 'LIB-6564-6045', '$2y$10$lp1WBExzhI05fOLNDIPZWOu7ZaHHG/K4XJ0LIDNmje.FBGX59A/0a', 'active', '2026-03-04 20:46:55', 'user', NULL),
(53, 'meme', 'meme@email.com', '+237678066059', NULL, 'LIB-4892-6269', '$2y$10$uogWJrALEsgTbqV4hCphg.ud19z5/qLDTH3nVcl8pimxn4PaLmOtG', 'active', '2026-03-12 10:48:27', 'user', 'profile_53_1773312724.jpg'),
(54, 'soso', 'soso@email.com', '+237678066059', NULL, 'LIB-2085-2146', '$2y$10$0OWkuUhJFO9RV4NqbxvDnejpKGPmiTcHS4R5xReekPQhMZw6eFJ86', 'active', '2026-03-14 10:06:30', 'user', NULL),
(55, 'laure', 'laura@email.com', '+237654567809', NULL, NULL, '$2y$10$DDmcqSmXrmUdwvIOQpy4neWLjMao7Cj1R3ip.sYyoTQOC10WkqOQu', 'active', '2026-03-14 11:47:52', 'user', NULL),
(56, 'michael', 'michael@email.com', '+237678044994', NULL, 'LIB-7970-4427', '$2y$10$Bs7hknaGLHQDTPUUjtbEqO7aq8B0GCni1weIAs1rBVf6uxIj1pBQK', 'active', '2026-03-17 08:50:23', 'user', 'profile_56_1773738392.JPG'),
(57, 'rodrigue', 'rodrique@email.com', '+237675128231', NULL, 'LIB-7658-5107', '$2y$10$kb6QkOLMFOoOidNOCmfBZO.lDlFucx12Wdq1CMv0An0BqiCCX1AKC', 'active', '2026-03-18 09:41:27', 'user', 'profile_57_1773827111.jpg'),
(58, 'mme', 'mme@email.com', '+237678065566', NULL, 'LIB-6484-8119', '$2y$10$hhR6qUj2sbh7R41PNZm1DOgI0XRFiccD/KHA5wVfDOk15TAkTXpAu', 'active', '2026-03-18 13:02:34', 'user', NULL),
(59, 'Njoume', 'njoumejabin01@email.com', '+237680267555', NULL, 'LIB-2024-6724', '$2y$10$Ncwp3/XtVrxGZBC2qx9eRu5jWkxIfbh3w9d6r9dAnJx4upMWRD61K', 'active', '2026-03-19 11:30:55', 'user', NULL),
(60, 'bami', 'bami@email.com', '+237678867654', NULL, 'LIB-4577-8544', '$2y$10$ZrUqgvJaZhpKh4xnJwN6JOYgQgGIee80oYS48gVN75FyOL3kcB3k.', 'active', '2026-03-26 03:11:02', 'user', 'profile_60_1774494949.JPG'),
(61, 'MR FABRICE', 'MRFABRICE@email.com', '+237678765678', NULL, NULL, '$2y$10$Q0U8s2gIaba/Y3/eQv7kQOlY8AiAYZMcni5LCjk7sHQ9.Kjc3SHxK', 'active', '2026-03-26 17:51:20', 'user', NULL),
(62, 'TCHINDA', 'TCHINDA@EMAIL.COM', '+237678065445', NULL, 'LIB-8730-2828', '$2y$10$58XDsqpie.mq4/SoZ3VeJOgA42lmrw9hDciHQShVgxkrgnb0g7thq', 'active', '2026-03-26 17:58:54', 'user', NULL),
(63, 'jefta', 'jefta@email.com', '+237678046450', NULL, 'LIB-8318-7149', '$2y$10$qT9NWmRLvXz7aLJHSbUa2.9GBr0n5nu4jMukEF.aziN7VxqQKjhey', 'active', '2026-03-31 13:06:20', 'user', 'profile_63_1775043141.JPG'),
(64, 'eyenga', 'eyenga@email.com', '+237676545660', NULL, 'LIB-4957-8491', '$2y$10$2YCb73FPYindJLE.PksWRuIpMrDDQVDmIsdJy/Eo/8lvV6Q6GI9B6', 'active', '2026-03-31 18:36:57', 'user', NULL),
(65, 'eyenga', 'eyengaa@email.com', '+237670544567', NULL, 'LIB-5246-9948', '$2y$10$qwli29YYIxFAk1IoIkdTfuzCD64UcqnuLnBqV15uaj0ZnGe3sOF..', 'active', '2026-03-31 18:41:09', 'user', NULL),
(66, 'eyenga', 'miracle@email.com', '+237670544567', NULL, NULL, '$2y$10$S/1Hi.OLbUiJYBqTfYDO2.lgCoc/H1ndPq7zgN5S5bf5sPpGowBxa', 'active', '2026-03-31 18:42:45', 'user', 'profile_66_1775014592.JPG'),
(67, 'defense', 'defense@email.com', '+237678054049', NULL, 'LIB-6469-9012', '$2y$10$oeeqw5cCeN7bVN0zc8hi6uhXzPmvn9PpH7Zo7EX2ca0Vu47qlR4om', 'active', '2026-04-03 01:44:46', 'user', 'profile_67_1775180977.JPG'),
(68, 'miquel', 'miquel@email.com', '+237659667998', NULL, 'LIB-2765-4010', '$2y$10$OIpAeLSPba.vmdIlEjD9juYf6FppOsQCWFvsdUwY3SBCTpYouTPJa', 'active', '2026-04-03 22:41:39', 'user', NULL),
(69, 'lottin', 'loyyin@email.com', '+237678065948', NULL, 'LIB-3552-4270', '$2y$10$FnRGC0op18iwvqm1ldoV6.7pyude85E83osVBEjywGW4PKcizQAnO', 'active', '2026-04-04 13:18:04', 'user', NULL),
(70, 'fami', 'fami@email.com', '+237678054593', NULL, 'LIB-9278-1612', '$2y$10$bjDN7m6.uXJZAgc1I2j4LOzvaJycPxRWLRIeivU3J5oX6ksm43P92', 'active', '2026-05-04 08:59:38', 'user', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`book_id`),
  ADD UNIQUE KEY `isbn` (`isbn`);

--
-- Indexes for table `fines`
--
ALTER TABLE `fines`
  ADD PRIMARY KEY (`fine_id`),
  ADD KEY `transaction_id` (`transaction_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD UNIQUE KEY `borrow_code` (`borrow_code`),
  ADD UNIQUE KEY `borrow_code_2` (`borrow_code`),
  ADD UNIQUE KEY `borrow_code_3` (`borrow_code`),
  ADD KEY `fk_user` (`user_id`),
  ADD KEY `fk_book` (`book_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `library_card_id` (`library_card_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `book_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `fines`
--
ALTER TABLE `fines`
  MODIFY `fine_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=346;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `fines`
--
ALTER TABLE `fines`
  ADD CONSTRAINT `fines_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`transaction_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fines_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fines_ibfk_3` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
