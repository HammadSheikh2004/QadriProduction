-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: May 02, 2025 at 12:38 PM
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
-- Table structure for table `process_component`
--

DROP TABLE IF EXISTS `process_component`;
CREATE TABLE IF NOT EXISTS `process_component` (
  `id` int NOT NULL AUTO_INCREMENT,
  `production_assembly_id` int NOT NULL,
  `job_no` varchar(50) NOT NULL,
  `product_id` varchar(50) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit` varchar(50) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `production_assembly_id` (`production_assembly_id`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `process_component`
--

INSERT INTO `process_component` (`id`, `production_assembly_id`, `job_no`, `product_id`, `product_name`, `quantity`, `unit`, `rate`, `amount`, `created_at`) VALUES
(2, 0, '1', '1001', 'Bike1', 2.00, 'pcs', 900.00, 1800.00, '2025-05-02 17:04:38'),
(3, 2, '2', '1001', 'Bike', 2.00, 'pcs', 900.00, 1800.00, '2025-05-02 17:05:17'),
(4, 2, '2', '1002', 'Cycle', 2.00, 'ctn', 350.00, 700.00, '2025-05-02 17:05:17'),
(10, 0, '3', '1003', 'car', 3.00, 'doz', 1300.00, 3900.00, '2025-05-02 17:07:07'),
(9, 0, '3', '1002', 'Cycle', 3.00, 'ctn', 350.00, 1050.00, '2025-05-02 17:07:07'),
(8, 0, '3', '1001', 'Bike3', 3.00, 'pcs', 900.00, 2700.00, '2025-05-02 17:07:07');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
