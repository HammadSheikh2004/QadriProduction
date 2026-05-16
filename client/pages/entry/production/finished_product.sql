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
-- Table structure for table `finished_product`
--

DROP TABLE IF EXISTS `finished_product`;
CREATE TABLE IF NOT EXISTS `finished_product` (
  `id` int NOT NULL AUTO_INCREMENT,
  `production_assembly_id` int NOT NULL,
  `job_no` varchar(50) NOT NULL,
  `product_code` varchar(50) DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `production_unit` varchar(50) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `production_assembly_id` (`production_assembly_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `finished_product`
--

INSERT INTO `finished_product` (`id`, `production_assembly_id`, `job_no`, `product_code`, `product_name`, `quantity`, `production_unit`, `rate`, `amount`, `created_at`) VALUES
(2, 0, '1', '1001', 'Bike1', 2.00, 'CTN', 1900.00, 3800.00, '2025-05-02 17:04:38'),
(3, 2, '2', '1002', 'Cycle', 2.00, 'KG', 2700.00, 5400.00, '2025-05-02 17:05:17'),
(5, 0, '3', '1003', 'car3', 3.00, 'Litre', 10000.00, 30000.00, '2025-05-02 17:07:07');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
