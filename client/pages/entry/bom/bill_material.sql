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
-- Table structure for table `bill_material`
--

DROP TABLE IF EXISTS `bill_material`;
CREATE TABLE IF NOT EXISTS `bill_material` (
  `id` int NOT NULL AUTO_INCREMENT,
  `job_no` int NOT NULL,
  `bom_type` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bom_conversion` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `product_code` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `production_of` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `production_type` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sfg_consumption` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `standard_loss` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `production_unit` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `output_size` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_general_ci,
  `labour_cost` decimal(10,2) DEFAULT NULL,
  `factory_overheads` decimal(10,2) DEFAULT NULL,
  `machine_cost` decimal(10,2) DEFAULT NULL,
  `by_product` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `total_cost` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bill_material`
--

INSERT INTO `bill_material` (`id`, `job_no`, `bom_type`, `bom_conversion`, `product_name`, `product_code`, `production_of`, `production_type`, `sfg_consumption`, `standard_loss`, `production_unit`, `output_size`, `remarks`, `labour_cost`, `factory_overheads`, `machine_cost`, `by_product`, `total_amount`, `total_cost`) VALUES
(1, 1, 'Manufacturing', 'Many of one', 'Bike', '1001', 'Fruits', 'Batch', 'Manual', 'Item Wise', 'CTN', 'Adjustment', 'xyz', 50.00, 50.00, 50.00, '50', 1800.00, 1900.00),
(2, 2, 'Manufacturing', 'One of many', 'Cycle', '1002', 'Denim Fabric', 'Batch', 'Manual', 'Item Wise', 'KG', 'Adjustment', 'xyz', 100.00, 100.00, 100.00, '100', 2500.00, 2700.00),
(3, 3, 'Manufacturing', 'One of many', 'car', '1003', 'Denim Fabric', NULL, 'Manual', 'Item Wise', 'Litre', 'Wastage', 'Good quality', 1000.00, 1000.00, 1000.00, '650', 7650.00, 10000.00);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
