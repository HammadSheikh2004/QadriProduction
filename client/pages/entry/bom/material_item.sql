-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: May 02, 2025 at 12:36 PM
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
-- Table structure for table `material_item`
--

DROP TABLE IF EXISTS `material_item`;
CREATE TABLE IF NOT EXISTS `material_item` (
  `id` int NOT NULL AUTO_INCREMENT,
  `job_no` int DEFAULT NULL,
  `product_id` int DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `quantity` decimal(10,2) DEFAULT NULL,
  `unit` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rate` decimal(10,2) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `process` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `job_no` (`job_no`),
  KEY `fk_product` (`product_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `material_item`
--

INSERT INTO `material_item` (`id`, `job_no`, `product_id`, `product_name`, `quantity`, `unit`, `rate`, `amount`, `process`) VALUES
(1, 1, 1001, 'Bike', 2.00, 'pcs', 900.00, 1800.00, ''),
(2, 2, 1001, 'Bike', 2.00, 'pcs', 900.00, 1800.00, ''),
(3, 2, 1002, 'Cycle', 2.00, 'ctn', 350.00, 700.00, ''),
(4, 3, 1001, 'Bike', 3.00, 'pcs', 900.00, 2700.00, ''),
(5, 3, 1002, 'Cycle', 3.00, 'ctn', 350.00, 1050.00, ''),
(6, 3, 1003, 'car', 3.00, 'doz', 1300.00, 3900.00, '');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
