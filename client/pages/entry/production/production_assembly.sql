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
-- Table structure for table `production_assembly`
--

DROP TABLE IF EXISTS `production_assembly`;
CREATE TABLE IF NOT EXISTS `production_assembly` (
  `id` int NOT NULL AUTO_INCREMENT,
  `serial_no` int NOT NULL,
  `job_no` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `inventory_location` varchar(100) NOT NULL,
  `employee_reference` varchar(100) DEFAULT NULL,
  `remarks` text,
  `input_account_to_credited` varchar(100) DEFAULT NULL,
  `P_Outsource_to_party` varchar(100) DEFAULT NULL,
  `labour_cost` decimal(10,2) DEFAULT '0.00',
  `factory_overheads` decimal(10,2) DEFAULT '0.00',
  `material_cost` decimal(10,2) DEFAULT '0.00',
  `outsourcingCharges` decimal(10,2) DEFAULT '0.00',
  `total_cost` decimal(10,2) DEFAULT '0.00',
  `total_amount_process_components` decimal(10,2) DEFAULT '0.00',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `serial_no` (`serial_no`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `production_assembly`
--

INSERT INTO `production_assembly` (`id`, `serial_no`, `job_no`, `date`, `inventory_location`, `employee_reference`, `remarks`, `input_account_to_credited`, `P_Outsource_to_party`, `labour_cost`, `factory_overheads`, `material_cost`, `outsourcingCharges`, `total_cost`, `total_amount_process_components`, `created_at`) VALUES
(1, 1, '1', '2025-05-02', 'Inventory Location', 'Employee Reference', 'Good one ', 'Input Account to be Credited', 'Production Outsource to Party', 100.00, 100.00, 100.00, 400.00, 2500.00, 1800.00, '2025-05-02 17:03:57'),
(2, 2, '2', '2025-05-02', 'Inventory Location', 'Employee Reference', 'not bad', 'Input Account to be Credited', 'Production Outsource to Party', 200.00, 200.00, 200.00, 400.00, 3500.00, 2500.00, '2025-05-02 17:05:17'),
(3, 3, '3', '2025-05-02', 'Inventory Location 3', 'Employee Reference 3', 'excelent 3', 'Input Account to be Credited', 'Production Outsource to Party', 3000.00, 3000.00, 3000.00, 50.00, 16700.00, 7650.00, '2025-05-02 17:06:21');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
