-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: May 02, 2025 at 11:53 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `549688526_factory`
--

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `id` int NOT NULL,
  `item_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `unit` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `packing` int NOT NULL,
  `description` varchar(800) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `category` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sub_category` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `company` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ctn` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `barcode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `qrcode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `active` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `purchase` int NOT NULL,
  `opprice` int NOT NULL,
  `tp` int NOT NULL,
  `wholesaleprice` int NOT NULL,
  `openingqty` int NOT NULL,
  `discount` int NOT NULL,
  `tax` int NOT NULL,
  `saletax` int NOT NULL,
  `furthertax` int NOT NULL,
  `ati` int NOT NULL,
  `costingtype` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `item_id`, `name`, `unit`, `packing`, `description`, `category`, `sub_category`, `company`, `code`, `ctn`, `barcode`, `qrcode`, `image`, `active`, `purchase`, `opprice`, `tp`, `wholesaleprice`, `openingqty`, `discount`, `tax`, `saletax`, `furthertax`, `ati`, `costingtype`) VALUES
(11, 101, 'Smartphone X', 'pcs', 12, 'Latest smartphone with OLED display', 'Electronics', 'Mobile', 'TechCo', '999', '0', '1234567890123', 'QRCODE001', 'smartphone.jpg', 'on', 400, 420, 450, 430, 100, 5, 13, 0, 0, 0, 'FIFO'),
(12, 102, 'LED Bulb 9W', 'pcs', 24, 'Energy saving LED bulb', 'Electronics', 'Lighting', 'BrightLight', '888', '0', '9876543210987', 'QRCODE002', 'bulb.jpg', 'on', 50, 55, 60, 58, 200, 10, 17, 0, 0, 0, 'FIFO'),
(0, 103, 'Wireless Earbuds', 'pcs', 10, 'Compact wireless earbuds with noise cancellation', 'Electronics', 'Audio', 'SoundMax', '777', '0', '3216549870123', 'QRCODE003', 'earbuds.jpg', 'on', 150, 160, 180, 170, 75, 7, 15, 0, 0, 0, 'FIFO');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
