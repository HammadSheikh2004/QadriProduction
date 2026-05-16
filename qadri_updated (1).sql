-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 14, 2025 at 10:03 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `qadri_updated`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` int(11) NOT NULL,
  `sub_account_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `sub_account_id`, `name`) VALUES
(1, 1, 'Bank'),
(2, 1, 'Cheque'),
(3, 1, 'Cash'),
(4, 1, 'Online'),
(6, 24, 'Electricity'),
(7, 24, 'Gas'),
(8, 24, 'Water');

-- --------------------------------------------------------

--
-- Table structure for table `accounts_head`
--

CREATE TABLE `accounts_head` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accounts_head`
--

INSERT INTO `accounts_head` (`id`, `name`) VALUES
(1, 'Assets'),
(2, 'Liabilities'),
(3, 'Equity'),
(4, 'Income'),
(5, 'Expenses'),
(6, 'Salman');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Late') NOT NULL DEFAULT 'Present',
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `balance_invoice_entries`
--

CREATE TABLE `balance_invoice_entries` (
  `id` int(11) NOT NULL,
  `customer_id` varchar(50) NOT NULL,
  `sales_officer` varchar(100) NOT NULL,
  `inv_no` varchar(50) NOT NULL,
  `opening` decimal(10,2) NOT NULL,
  `invoice_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `balance_invoice_entries`
--

INSERT INTO `balance_invoice_entries` (`id`, `customer_id`, `sales_officer`, `inv_no`, `opening`, `invoice_date`, `created_at`) VALUES
(1, '5', '', '', 250000.00, '0000-00-00', '2025-06-09 11:08:40');

-- --------------------------------------------------------

--
-- Table structure for table `bank_info`
--

CREATE TABLE `bank_info` (
  `id` int(11) NOT NULL,
  `bank_name` varchar(255) NOT NULL,
  `branch_name` varchar(255) DEFAULT NULL,
  `branch_code` varchar(50) DEFAULT NULL,
  `account_number` varchar(50) NOT NULL,
  `account_title` varchar(255) NOT NULL,
  `iban` varchar(50) DEFAULT NULL,
  `swift_code` varchar(50) DEFAULT NULL,
  `bank_address` text DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `debit` int(11) DEFAULT NULL,
  `credit` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bank_info`
--

INSERT INTO `bank_info` (`id`, `bank_name`, `branch_name`, `branch_code`, `account_number`, `account_title`, `iban`, `swift_code`, `bank_address`, `contact_person`, `contact_number`, `email`, `created_at`, `updated_at`, `debit`, `credit`) VALUES
(1, 'Meezan', 'clifton', '0987', '0101486565', 'Acc Traders', '', '', '', '', '', '', '2025-05-27 17:29:49', '2025-06-24 07:40:52', 40000, 2000),
(2, 'Alfalah', 'clifton', '9876', '100456565', 'Acc Traders', '', '', '', '', '', '', '2025-05-27 17:30:15', '2025-05-27 17:30:15', NULL, NULL),
(3, 'Al-habib', 'Eig Gah', '', '1081-0095-002896-01-6', 'Arshad Memon', '', '', '', '', '', '', '2025-05-28 12:49:40', '2025-05-28 12:49:40', NULL, NULL),
(4, 'UBL ', '', '0561', '850461862', 'M Arslan ', '', '', '', '', '', '', '2025-06-12 17:34:57', '2025-06-12 17:34:57', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `batchsetup`
--

CREATE TABLE `batchsetup` (
  `id` int(11) NOT NULL,
  `batchid` varchar(50) DEFAULT NULL,
  `batchno` varchar(50) DEFAULT NULL,
  `mfgdate` date DEFAULT NULL,
  `expdate` date DEFAULT NULL,
  `itemname` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bill_material`
--

CREATE TABLE `bill_material` (
  `id` int(11) NOT NULL,
  `job_no` int(11) NOT NULL,
  `bom_type` varchar(255) DEFAULT NULL,
  `bom_conversion` varchar(255) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `product_code` varchar(255) DEFAULT NULL,
  `production_of` varchar(255) DEFAULT NULL,
  `production_type` varchar(255) DEFAULT NULL,
  `sfg_consumption` varchar(255) DEFAULT NULL,
  `standard_loss` varchar(255) DEFAULT NULL,
  `production_unit` varchar(50) DEFAULT NULL,
  `output_size` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `labour_cost` decimal(10,2) DEFAULT NULL,
  `factory_overheads` decimal(10,2) DEFAULT NULL,
  `machine_cost` decimal(10,2) DEFAULT NULL,
  `by_product` varchar(255) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `total_cost` decimal(10,2) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` int(11) NOT NULL,
  `branch_name` varchar(255) NOT NULL,
  `country_code` varchar(10) NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `currency` varchar(10) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `ntn_numbers` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `branch_name`, `country_code`, `city`, `state`, `zip_code`, `currency`, `company_name`, `first_name`, `last_name`, `ntn_numbers`, `created_at`, `updated_at`) VALUES
(1, 'hassan 1', '001', 'sialkot', 'punjab', '0024', 'PKR', 'advance care', 'hassan', 'ishtiaq', '[\"5484645\"]', '2025-06-18 12:21:51', '2025-06-18 12:21:51');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category_price` decimal(10,2) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `category_price`) VALUES
(7, 'Atta ', 0.00),
(6, 'Naaz Atta 15', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `city`
--

CREATE TABLE `city` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `city`
--

INSERT INTO `city` (`id`, `name`) VALUES
(1, 'Karachi');

-- --------------------------------------------------------

--
-- Table structure for table `company`
--

CREATE TABLE `company` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `company_settings`
--

CREATE TABLE `company_settings` (
  `id` int(11) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `company_logo` varchar(255) DEFAULT NULL,
  `address_line1` varchar(100) DEFAULT NULL,
  `address_line2` varchar(100) DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `phone_1` varchar(20) DEFAULT NULL,
  `phone_2` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(100) DEFAULT NULL,
  `tax_id` varchar(50) DEFAULT NULL,
  `registration_number` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_settings`
--

INSERT INTO `company_settings` (`id`, `company_name`, `company_logo`, `address_line1`, `address_line2`, `city`, `state`, `postal_code`, `country`, `phone_1`, `phone_2`, `email`, `website`, `tax_id`, `registration_number`, `created_at`, `updated_at`) VALUES
(0, 'Bakhtawar Traders Multan ', 'uploads/company_logo/company_logo_68472e0be45a3.jpg', 'MULTAN', 'Bahawalpur Bypass Chowk Bahawalpur rode ', 'MULTAN', 'PUNJAB', '34030', 'Pakistan', '03019295073', '', 'JFB@GMAIL.COM', '', '', '', '2025-05-27 17:27:31', '2025-06-09 18:55:07');

-- --------------------------------------------------------

--
-- Table structure for table `connections`
--

CREATE TABLE `connections` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `connected_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `costing_type`
--

CREATE TABLE `costing_type` (
  `id` int(11) NOT NULL,
  `costing_type` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers_details`
--

CREATE TABLE `customers_details` (
  `id` int(11) NOT NULL,
  `customer_id` varchar(15) NOT NULL,
  `business_name` varchar(100) NOT NULL,
  `address` varchar(100) NOT NULL,
  `primary_cell_no` varchar(15) NOT NULL,
  `secondary_cell_no` varchar(15) DEFAULT NULL,
  `owner_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `zone` varchar(50) DEFAULT NULL,
  `area` varchar(50) DEFAULT NULL,
  `register_sales_tax` enum('yes','no') DEFAULT NULL,
  `whole_sale` enum('yes','no') DEFAULT NULL,
  `black_list` tinyint(1) DEFAULT 0,
  `sales_tax_no` varchar(20) DEFAULT NULL,
  `ntn_no` varchar(20) DEFAULT NULL,
  `cnic_no` varchar(20) DEFAULT NULL,
  `credit_limit` decimal(10,2) DEFAULT NULL,
  `credit_period` int(11) DEFAULT NULL,
  `discount` decimal(5,2) DEFAULT NULL,
  `alt` decimal(5,2) DEFAULT NULL,
  `filer` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `opening` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers_details`
--

INSERT INTO `customers_details` (`id`, `customer_id`, `business_name`, `address`, `primary_cell_no`, `secondary_cell_no`, `owner_name`, `email`, `zone`, `area`, `register_sales_tax`, `whole_sale`, `black_list`, `sales_tax_no`, `ntn_no`, `cnic_no`, `credit_limit`, `credit_period`, `discount`, `alt`, `filer`, `created_at`, `opening`) VALUES
(0, '2', 'Shah Traders', 'Sukkur', '03001234567', '', '', '', 'Zone B', 'Sindh', 'yes', 'yes', 0, '', '', '', 0.00, 0, 0.00, 0.00, 0, '2025-05-27 17:59:39', 0.00),
(0, '3', 'Ali iron', 'Hyderabad', '03001234567', '', '', '', 'Zone B', 'Sindh', 'no', 'no', 0, '', '', '', 0.00, 0, 0.00, 0.00, 0, '2025-05-27 18:00:50', 0.00),
(0, '4', 'Kafif Works', 'RYK', '', '', '', '', 'Zone B', '', 'no', 'no', 0, '', '', '', 0.00, 0, 0.00, 0.00, 0, '2025-05-27 18:01:36', 0.00),
(0, '5', 'Kathore Poultry Service', 'Toll Plaza', '03208383156', '', '', '', '', '', 'no', 'no', 0, '', '', '', 0.00, 0, 0.00, 0.00, 0, '2025-06-09 11:08:40', 250000.00),
(0, '6', 'Bakhtawar Traders', 'Mulan', '03019295073', '', 'Arslan', 'arslannaeem6811@gmail.com', 'Zone A', '', 'no', 'yes', 0, '', '', '', 0.00, 0, 0.00, 0.00, 0, '2025-06-09 16:58:27', 0.00),
(0, '7', 'Ali K/S fazabade', 'Basti ShorKot Sui Gas', '09065893582', '26550558', 'Ali', '', 'Zone A', '', 'no', 'no', 0, '', '', '0391802293.501', 0.00, 0, 0.00, 0.00, 0, '2025-06-10 10:06:05', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `dept_name` varchar(50) NOT NULL,
  `dept_code` varchar(10) DEFAULT NULL,
  `parent_dept_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `manager_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `dept_name`, `dept_code`, `parent_dept_id`, `description`, `created_at`, `updated_at`, `manager_id`) VALUES
(1, 'Sales', '', NULL, NULL, '2025-05-29 09:43:30', '2025-05-29 09:43:30', NULL),
(2, 'Arslan', '', 1, NULL, '2025-06-10 10:36:08', '2025-06-10 10:36:08', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `education_levels`
--

CREATE TABLE `education_levels` (
  `id` int(11) NOT NULL,
  `level_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `designation` varchar(500) NOT NULL,
  `cnic` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone_primary` varchar(20) DEFAULT NULL,
  `phone_secondary` varchar(20) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `place_of_birth` varchar(100) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `marital_status` enum('Single','Married','Divorced','Widowed') DEFAULT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `caste` varchar(50) DEFAULT NULL,
  `nationality` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `employment_type` enum('Full-time','Part-time','Contract','Temporary') DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Active','Inactive','On Leave','Terminated') DEFAULT 'Active',
  `reporting_manager_id` int(11) DEFAULT NULL,
  `work_location` varchar(100) DEFAULT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `id_expiry_date` date DEFAULT NULL,
  `passport_number` varchar(50) DEFAULT NULL,
  `passport_expiry` date DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_relationship` varchar(50) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `emergency_contact_address` text DEFAULT NULL,
  `blood_group` varchar(5) DEFAULT NULL,
  `has_diseases` tinyint(1) DEFAULT 0,
  `disease_details` text DEFAULT NULL,
  `has_disability` tinyint(1) DEFAULT 0,
  `disability_details` text DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `languages` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `hired_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_documents`
--

CREATE TABLE `employee_documents` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `document_type` varchar(50) NOT NULL,
  `document_number` varchar(50) DEFAULT NULL,
  `document_path` varchar(255) NOT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_education`
--

CREATE TABLE `employee_education` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `degree_title` varchar(100) NOT NULL,
  `major` varchar(100) DEFAULT NULL,
  `institute` varchar(200) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `grade_or_cgpa` varchar(20) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_leaves`
--

CREATE TABLE `employee_leaves` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` enum('Annual','Sick','Casual','Unpaid','Other') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_skills`
--

CREATE TABLE `employee_skills` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `skill_name` varchar(100) NOT NULL,
  `proficiency_level` enum('Beginner','Intermediate','Advanced','Expert') NOT NULL,
  `years_of_experience` decimal(4,1) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expense_vouchers`
--

CREATE TABLE `expense_vouchers` (
  `id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `sub_account_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `bank_account_id` int(11) DEFAULT NULL,
  `mode_of_payment` enum('1','2','3') NOT NULL COMMENT '1=Cash, 2=Cheque, 3=Online Transfer',
  `amount` decimal(10,2) NOT NULL,
  `slip_check_no` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `total_amount` decimal(10,2) GENERATED ALWAYS AS (`amount`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `finished_product`
--

CREATE TABLE `finished_product` (
  `id` int(11) NOT NULL,
  `production_assembly_id` int(11) NOT NULL,
  `job_no` varchar(50) NOT NULL,
  `product_code` varchar(50) DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `production_unit` varchar(50) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `held_items`
--

CREATE TABLE `held_items` (
  `id` int(11) NOT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `qty` decimal(10,2) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `net_amount` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `held_items`
--

INSERT INTO `held_items` (`id`, `barcode`, `name`, `price`, `qty`, `unit`, `amount`, `net_amount`, `created_at`) VALUES
(1, '', 'Naaz Atta 15', 990.00, 0.00, 'Kg', 0.00, 0.00, '2025-07-11 14:25:46'),
(2, '', 'Kohar Rs 10 Wala', 8.50, 0.00, 'Sirf', 0.00, 0.00, '2025-07-11 14:26:20'),
(3, '', 'Naaz Atta 15', 990.00, 1.00, 'Kg', 990.00, 990.00, '2025-07-11 14:27:42'),
(4, '', 'Naaz Atta 15', 990.00, 0.00, 'Kg', 0.00, 0.00, '2025-07-11 15:11:15');

-- --------------------------------------------------------

--
-- Table structure for table `invoice`
--

CREATE TABLE `invoice` (
  `id` int(11) NOT NULL,
  `client_name` varchar(100) DEFAULT NULL,
  `invoice_disc` int(11) DEFAULT NULL,
  `net_item_disc` int(11) DEFAULT NULL,
  `pro_amount` int(11) DEFAULT NULL,
  `net_amount` int(11) DEFAULT NULL,
  `invoice_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice`
--

INSERT INTO `invoice` (`id`, `client_name`, `invoice_disc`, `net_item_disc`, `pro_amount`, `net_amount`, `invoice_date`) VALUES
(1, 'Hammad', 10, 10, 100, 90, '2025-12-31 00:00:00'),
(2, 'Ahmed', 10, 10, 100, 90, '2025-12-30 00:00:00'),
(3, 'Saad', 20, 20, 200, 180, '2025-12-31 00:00:00'),
(4, 'Hasnain', 10, 10, 1000, 990, '2025-12-30 00:00:00'),
(5, 'Taha', 10, 10, 100, 90, '2025-12-31 00:00:00'),
(6, 'Ali', 10, 10, 100, 90, '2025-12-31 00:00:00'),
(7, 'Ousaif', 20, 20, 200, 180, '2025-12-31 00:00:00'),
(8, 'aaa', 20, 20, 200, 180, '2025-12-30 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_hold`
--

CREATE TABLE `invoice_hold` (
  `id` int(11) NOT NULL,
  `client_name` varchar(100) DEFAULT NULL,
  `invoice_disc` float DEFAULT NULL,
  `net_item_disc` float DEFAULT NULL,
  `pro_amount` int(11) DEFAULT NULL,
  `net_amount` int(11) DEFAULT NULL,
  `invoice_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `packing` int(11) DEFAULT NULL,
  `ctn` int(11) DEFAULT NULL,
  `doz` int(11) DEFAULT NULL,
  `pcs` int(11) DEFAULT NULL,
  `fu` int(11) DEFAULT NULL,
  `tp` decimal(10,2) DEFAULT NULL,
  `amount` int(11) NOT NULL,
  `whole_sale_price` decimal(10,2) DEFAULT NULL,
  `disc_percentage` decimal(5,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT NULL,
  `discount_rs` decimal(10,2) DEFAULT NULL,
  `net_value` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`id`, `invoice_id`, `product_id`, `product_name`, `unit`, `description`, `packing`, `ctn`, `doz`, `pcs`, `fu`, `tp`, `amount`, `whole_sale_price`, `disc_percentage`, `discount`, `discount_rs`, `net_value`, `created_at`) VALUES
(1, 1, 3, 'Huawei Bridge 12                                        ', 'Carton', NULL, 0, 10, 0, 0, 0, 3800.00, 38000, 3700.00, 0.00, 0.00, 0.00, 38000.00, '2025-05-27 18:06:42'),
(2, 1, 1, 'Pak Bridge 12', 'Carton', NULL, 0, 5, 0, 0, 0, 4200.00, 21000, 4100.00, 0.00, 0.00, 0.00, 21000.00, '2025-05-27 18:06:42'),
(4, 3, 5, 'Cutting pak 7                                        ', 'Pcs', NULL, 0, 60, 0, 0, 0, 70.00, 4200, 60.00, 0.00, 0.00, 0.00, 4200.00, '2025-05-27 18:19:14'),
(7, 6, 2, 'Pak bridge 10                                         ', 'Carton', NULL, 0, 0, 0, 0, 0, 4000.00, 0, 3900.00, 0.00, 0.00, 0.00, 0.00, '2025-05-28 12:38:59'),
(9, 8, 7, 'Aminox                                         ', 'Litre', NULL, 250, 0, 0, 12, 0, 1400.00, 16800, 0.00, 0.00, 0.00, 0.00, 16800.00, '2025-06-09 11:22:35'),
(10, 9, 14, 'Kohar Rs 10 Wala                                         ', 'Sirf', NULL, 28, 0, 0, 30, 0, 8.50, 255, 9.00, 0.00, 0.00, 0.00, 255.00, '2025-06-10 10:52:28'),
(11, 10, 13, 'Atta                                         ', 'Kg', NULL, 15, 0, 0, 8, 0, 980.00, 7840, 1020.00, 0.00, 0.00, 0.00, 7840.00, '2025-06-13 06:57:57'),
(12, 11, 14, 'Kohar Rs 10 Wala                                         ', 'Sirf', NULL, 1, 0, 0, 1, 0, 8.50, 9, 10.00, 0.00, 0.00, 0.00, 8.50, '2025-06-13 10:01:59'),
(13, 11, 12, 'Naaz Atta 15', 'Kg', NULL, 0, 0, 0, 25, 0, 990.00, 24750, 1020.00, 0.00, 0.00, 0.00, 24750.00, '2025-06-13 10:01:59'),
(14, 11, 13, 'Atta ', 'Kg', NULL, 15, 0, 0, 2, 0, 980.00, 1960, 1020.00, 0.00, 0.00, 0.00, 1960.00, '2025-06-13 10:01:59'),
(15, 12, 17, 'Abc                                        ', 'Pcs', NULL, 0, 0, 0, 3, 0, 85.00, 242, 0.00, 5.00, 12.75, 12.75, 242.25, '2025-07-04 18:35:05');

-- --------------------------------------------------------

--
-- Table structure for table `journal_voucher`
--

CREATE TABLE `journal_voucher` (
  `id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `sub_account_id` int(11) DEFAULT NULL,
  `account_name_id` int(11) DEFAULT NULL,
  `bank_account_id` int(11) DEFAULT NULL,
  `mode_of_payment` varchar(255) DEFAULT NULL,
  `debit_amount` decimal(10,2) DEFAULT NULL,
  `credit_amount` decimal(10,2) DEFAULT NULL,
  `slip_check_no` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `journal_voucher`
--

INSERT INTO `journal_voucher` (`id`, `account_id`, `sub_account_id`, `account_name_id`, `bank_account_id`, `mode_of_payment`, `debit_amount`, `credit_amount`, `slip_check_no`, `description`, `date`) VALUES
(0, 1, 1, 1, 1, '1', 6000.00, 4000.00, NULL, NULL, '2025-05-07'),
(1, 1, 1, 1, 1, '1', 6000.00, 4000.00, NULL, NULL, '2025-05-07');

-- --------------------------------------------------------

--
-- Table structure for table `material_bom`
--

CREATE TABLE `material_bom` (
  `id` int(11) NOT NULL,
  `bom_type` varchar(100) NOT NULL,
  `bom_column` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `material_item`
--

CREATE TABLE `material_item` (
  `id` int(11) NOT NULL,
  `job_no` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `quantity` decimal(10,2) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `rate` decimal(10,2) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `process` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `material_unit`
--

CREATE TABLE `material_unit` (
  `id` int(11) NOT NULL,
  `unit` varchar(50) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_voucher`
--

CREATE TABLE `payment_voucher` (
  `id` int(11) NOT NULL,
  `voucher_no` varchar(50) NOT NULL,
  `account_id` int(11) NOT NULL,
  `bank_account_id` int(11) DEFAULT NULL,
  `mode_of_payment` varchar(20) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `slip_check_no` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `bill_no` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_voucher`
--

INSERT INTO `payment_voucher` (`id`, `voucher_no`, `account_id`, `bank_account_id`, `mode_of_payment`, `amount`, `slip_check_no`, `description`, `date`, `created_at`, `updated_at`, `bill_no`) VALUES
(1, 'PV-20250610-68481060e2d9b', 4, 1, '1', 50000.00, '050220363', '', '2025-06-10', '2025-06-10 11:00:48', '2025-06-24 07:38:30', 97),
(2, 'PV-20250613-684bf831321ac', 5, NULL, 'Cash', 50000.00, '', '', '2025-06-13', '2025-06-13 10:06:41', '2025-06-13 10:06:41', NULL),
(3, 'PV-20250620-685582916d8bb', 5, 1, '1', 2000.00, '', '', '2025-06-20', '2025-06-20 15:47:29', '2025-06-24 07:38:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `privileges`
--

CREATE TABLE `privileges` (
  `id` int(11) NOT NULL,
  `privilege_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `process_component`
--

CREATE TABLE `process_component` (
  `id` int(11) NOT NULL,
  `production_assembly_id` int(11) NOT NULL,
  `job_no` varchar(50) NOT NULL,
  `product_id` varchar(50) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit` varchar(50) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `production_assembly`
--

CREATE TABLE `production_assembly` (
  `id` int(11) NOT NULL,
  `serial_no` int(11) NOT NULL,
  `job_no` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `inventory_location` varchar(100) NOT NULL,
  `employee_reference` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `input_account_to_credited` varchar(100) DEFAULT NULL,
  `P_Outsource_to_party` varchar(100) DEFAULT NULL,
  `labour_cost` decimal(10,2) DEFAULT 0.00,
  `factory_overheads` decimal(10,2) DEFAULT 0.00,
  `material_cost` decimal(10,2) DEFAULT 0.00,
  `outsourcingCharges` decimal(10,2) DEFAULT 0.00,
  `total_cost` decimal(10,2) DEFAULT 0.00,
  `total_amount_process_components` decimal(10,2) DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `packing` int(100) DEFAULT NULL,
  `description` varchar(800) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `sub_category` varchar(255) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `ctn` varchar(255) DEFAULT NULL,
  `barcode` varchar(255) DEFAULT NULL,
  `qrcode` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `active` varchar(255) DEFAULT NULL,
  `purchase` int(11) DEFAULT NULL,
  `pprice` decimal(10,2) DEFAULT NULL,
  `opprice` decimal(10,2) DEFAULT NULL,
  `tp` decimal(10,2) DEFAULT NULL,
  `wholesaleprice` decimal(10,2) DEFAULT NULL,
  `openingqty` int(11) DEFAULT NULL,
  `required_qty` int(11) DEFAULT 0,
  `discount` int(11) DEFAULT NULL,
  `tax` varchar(255) DEFAULT NULL,
  `saletax` int(11) DEFAULT NULL,
  `furthertax` int(11) DEFAULT NULL,
  `ati` int(11) DEFAULT NULL,
  `costingtype` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `unit`, `packing`, `description`, `category`, `sub_category`, `company`, `ctn`, `barcode`, `qrcode`, `image`, `active`, `purchase`, `pprice`, `opprice`, `tp`, `wholesaleprice`, `openingqty`, `required_qty`, `discount`, `tax`, `saletax`, `furthertax`, `ati`, `costingtype`, `created_at`) VALUES
(11, 'Naaz Atta 15', 'Kg', 0, '', '', NULL, 'Naaz Floor Mil ', NULL, '', '', NULL, '0', NULL, 970.00, 970.00, 990.00, 1020.00, 0, 0, 0, 'Select Type', 0, 0, 0, NULL, '2025-06-10 09:53:24'),
(12, 'Naaz Atta 15', 'Kg', 0, '', '', NULL, 'Naaz Floor Mil ', NULL, '', '', NULL, '0', NULL, 970.00, 970.00, 990.00, 1020.00, 0, 0, 0, 'Select Type', 0, 0, 0, NULL, '2025-06-10 09:53:26'),
(13, 'Atta ', 'Kg', 15, '', '', NULL, 'Naaz Floor Mil ', NULL, '', '', NULL, '0', NULL, 955.00, 1000.00, 980.00, 1020.00, 0, 0, 0, 'Select Type', 0, 0, 0, NULL, '2025-06-10 09:54:58'),
(14, 'Kohar Rs 10 Wala ', 'Sirf', 0, '', '', NULL, 'Select Company', NULL, '', '', NULL, '0', NULL, 7.00, 10.00, 8.50, 10.00, 0, 0, 0, 'Select Type', 0, 0, 0, NULL, '2025-06-10 10:11:11'),
(15, 'Kohar 20 kg', '1', 20, '', '', '', 'Rod Company', NULL, '', '', NULL, '0', NULL, 2700.00, 2900.00, 0.00, 3000.00, 10, 0, 0, NULL, 0, 0, 0, NULL, '2025-06-13 05:50:28'),
(16, 'sole proprietorship', 'Pcs', 0, '', 'Atta ', NULL, 'Rod Company', NULL, '2994807494862696', 'QRmc1xcna0VYU', NULL, '1', NULL, 0.00, 0.00, 0.00, 0.00, 0, 0, 0, 'Select Type', 0, 0, 0, NULL, '2025-06-18 12:25:10'),
(17, 'Abc', 'Pcs', 0, '', '', NULL, 'Select Company', NULL, '', '', NULL, '0', NULL, 85.00, 0.00, 85.00, 0.00, 100, 0, 0, 'Select Type', 0, 0, 0, NULL, '2025-07-04 18:29:35');

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `id` int(11) NOT NULL,
  `purchase_number` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `supplier_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_invoice`
--

CREATE TABLE `purchase_invoice` (
  `id` int(11) NOT NULL,
  `bill_no` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `transport_id` int(11) DEFAULT NULL,
  `sale_man_id` int(100) DEFAULT NULL,
  `bilty_no` int(11) DEFAULT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `cell_no` varchar(20) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `purchase_invoice_no` int(11) DEFAULT NULL,
  `inv_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `total_bill` decimal(10,2) DEFAULT NULL,
  `discount_percentage` decimal(5,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT NULL,
  `cash_paid` decimal(10,2) DEFAULT NULL,
  `net_amount` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `vendor_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_invoice`
--

INSERT INTO `purchase_invoice` (`id`, `bill_no`, `vendor_id`, `transport_id`, `sale_man_id`, `bilty_no`, `warehouse_id`, `address`, `cell_no`, `date`, `purchase_invoice_no`, `inv_date`, `remarks`, `total_bill`, `discount_percentage`, `discount_amount`, `cash_paid`, `net_amount`, `created_at`, `vendor_name`) VALUES
(1, 1, 1, 1, 0, 3654, 1, '', '0311787676', '2025-05-27', 0, '2025-03-13', '', 1296000.00, 0.00, 0.00, 0.00, 1296000.00, '2025-05-27 18:12:32', 'Rod Company'),
(2, 2, 2, 0, 0, 0, 0, '', '', '2025-05-07', 0, '2025-05-27', '', 0.00, 0.00, 0.00, 0.00, 0.00, '2025-05-27 18:17:19', 'Disk Company'),
(3, 3, 2, 0, 0, 0, 0, '', '', '2025-04-15', 0, '2025-05-27', '', 30000.00, 0.00, 0.00, 0.00, 30000.00, '2025-05-27 18:17:58', 'Disk Company'),
(4, 4, 3, 3, 0, 2650, 2, 'Lahore Punjab', '03022927751', '2025-05-28', 0, '2025-05-28', '400L ink', 24108.00, 0.00, 0.00, 0.00, 24108.00, '2025-05-28 11:47:48', 'SA Traders'),
(5, 5, 2, 1, 0, 54545454, 2, '', '', '2025-05-29', 0, '2025-05-29', '', 18500.00, 5.00, 925.00, 0.00, 17575.00, '2025-05-29 10:09:38', 'Disk Company'),
(6, 6, 4, 0, 0, 0, 0, 'Naaz Floor Mil Ada 9 Kasi Multan Varahi rode', '03019295073', '2025-06-09', 0, '2025-06-09', '', 14550.00, 0.00, 0.00, 0.00, 14550.00, '2025-06-09 17:04:39', 'Naaz Floor Mil '),
(7, 7, 4, 1, 1, 0, 0, 'Naaz Floor Mil Ada 9 Kasi Multan Varahi rode', '', '2025-06-09', 97, '2025-06-09', '', 97000.00, 0.00, 0.00, 0.00, 97000.00, '2025-06-09 19:03:19', 'Naaz Floor Mil '),
(8, 8, 4, 1, 2, 96, 1, 'Naaz Floor Mil Ada 9 Kasi Multan Varahi rode', '03019295073', '2025-06-10', 0, '2025-06-10', '', 1455000.00, 0.00, 0.00, 0.00, 1455000.00, '2025-06-10 09:35:23', 'Naaz Floor Mil '),
(9, 9, 4, 0, 0, 96, 0, 'Naaz Floor Mil Ada 9 Kasi Multan Varahi rode', '03019295073', '2025-06-10', 0, '2025-06-10', '', 83467.00, 0.00, 0.00, 0.00, 83467.00, '2025-06-10 10:17:13', 'Naaz Floor Mil '),
(10, 10, 6, 0, 0, 0, 0, '', '03359109691', '2025-06-18', 0, '2025-06-18', '', 0.00, 0.00, 0.00, 0.00, 0.00, '2025-06-18 05:55:59', 'A Rashid Afrdi'),
(11, 11, 3, 0, 0, 0, 3, 'Lahore Punjab', '03022927751', '2025-06-27', 0, '2025-06-27', '', 14000.00, 0.00, 0.00, 0.00, 14000.00, '2025-06-27 14:19:53', 'SA Traders');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_invoice_return`
--

CREATE TABLE `purchase_invoice_return` (
  `id` int(11) NOT NULL,
  `bill_no` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `transport_id` int(11) DEFAULT NULL,
  `sale_man_id` int(11) DEFAULT NULL,
  `bilty_no` varchar(255) DEFAULT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `cell_no` varchar(20) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `purchase_invoice_no` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `total_bill` decimal(10,2) DEFAULT NULL,
  `discount_percentage` decimal(5,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT NULL,
  `cash_paid` decimal(10,2) DEFAULT NULL,
  `net_amount` decimal(10,2) DEFAULT NULL,
  `previous_balance` decimal(10,2) DEFAULT NULL,
  `selected_bill_no` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_invoice_return_items`
--

CREATE TABLE `purchase_invoice_return_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `packing` varchar(100) DEFAULT NULL,
  `ctn` int(11) DEFAULT NULL,
  `doz` int(11) DEFAULT NULL,
  `pcs` int(11) DEFAULT NULL,
  `pprice` int(100) DEFAULT NULL,
  `fu` int(11) DEFAULT NULL,
  `disc_percentage` decimal(5,2) DEFAULT NULL,
  `discount_rs` decimal(10,2) DEFAULT NULL,
  `net_value` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_item_invoice`
--

CREATE TABLE `purchase_item_invoice` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `packing` decimal(10,2) DEFAULT NULL,
  `ctn` int(11) DEFAULT NULL,
  `doz` int(11) DEFAULT NULL,
  `pcs` int(11) DEFAULT NULL,
  `pprice` int(100) DEFAULT NULL,
  `fu` int(11) DEFAULT NULL,
  `disc_percentage` decimal(5,2) DEFAULT NULL,
  `discount_rs` decimal(10,2) DEFAULT NULL,
  `net_value` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_item_invoice`
--

INSERT INTO `purchase_item_invoice` (`id`, `invoice_id`, `product_id`, `product_name`, `description`, `unit`, `packing`, `ctn`, `doz`, `pcs`, `pprice`, `fu`, `disc_percentage`, `discount_rs`, `net_value`, `created_at`) VALUES
(4, 1, 4, '7018 Brdige', '', 'Carton', 0.00, 1, 0, 0, 9000, NULL, 0.00, 0.00, 1296000.00, '2025-05-27 18:13:59'),
(5, 2, 5, 'Cutting pak 7', '', 'Pcs', 0.00, 0, 0, 0, 50, NULL, 0.00, 0.00, 0.00, '2025-05-27 18:17:19'),
(6, 3, 5, 'Cutting pak 7', '', 'Pcs', 0.00, 0, 50, 0, 50, NULL, 0.00, 0.00, 30000.00, '2025-05-27 18:17:58'),
(8, 4, 6, 'Cyan 25PL 5LP', '', '4', 5.00, 1, 0, 0, 14, NULL, 0.00, 0.00, 24108.00, '2025-05-28 11:50:13'),
(9, 5, 2, 'Pak bridge 10 ', '', 'Carton', 0.00, 5, 0, 0, 3700, NULL, 0.00, 0.00, 18500.00, '2025-05-29 10:09:38'),
(10, 8, 9, 'Shafeeq atta ', '', 'Kg', 15.00, 100, 0, 0, 0, NULL, 0.00, 0.00, 0.00, '2025-06-10 09:35:23'),
(11, 8, 8, 'Naaz Atta 15', '', 'Kg', 15.00, 100, 0, 0, 970, NULL, 0.00, 0.00, 1455000.00, '2025-06-10 09:35:23'),
(12, 9, 14, 'Kohar Rs 10 Wala ', '', 'Sirf', 0.00, 20, 0, 31, 7, NULL, 0.00, 0.00, 25417.00, '2025-06-10 10:17:13'),
(13, 9, 13, 'Atta ', '', 'Kg', 15.00, 0, 0, 10, 955, NULL, 0.00, 0.00, 9550.00, '2025-06-10 10:17:13'),
(14, 9, 12, 'Naaz Atta 15', '', 'Kg', 0.00, 0, 0, 50, 970, NULL, 0.00, 0.00, 48500.00, '2025-06-10 10:17:13'),
(15, 10, 15, 'Kohar 20 kg', '', '1', 20.00, 0, 0, 0, 2700, NULL, 0.00, 0.00, 0.00, '2025-06-18 05:55:59'),
(16, 11, 11, 'Naaz Atta 15', '', 'Kg', 0.00, 2, 0, 0, 1000, NULL, 0.00, 0.00, 2000.00, '2025-06-27 14:19:53'),
(17, 11, 12, 'Naaz Atta 15', '', 'Kg', 0.00, 5, 0, 0, 2000, NULL, 0.00, 0.00, 10000.00, '2025-06-27 14:19:53');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_returns`
--

CREATE TABLE `purchase_returns` (
  `id` int(11) NOT NULL,
  `return_number` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `supplier_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `receive_voucher`
--

CREATE TABLE `receive_voucher` (
  `id` int(11) NOT NULL,
  `customer_id` varchar(100) DEFAULT NULL,
  `bank_account_id` int(11) DEFAULT NULL,
  `mode_of_payment` varchar(50) DEFAULT NULL,
  `debit_amount` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `slip_check_no` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `bill_no` int(11) DEFAULT NULL,
  `sales_man_id` int(11) DEFAULT NULL,
  `zone` varchar(50) DEFAULT NULL COMMENT 'Zone of the customer for this voucher'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `receive_voucher`
--

INSERT INTO `receive_voucher` (`id`, `customer_id`, `bank_account_id`, `mode_of_payment`, `debit_amount`, `discount`, `slip_check_no`, `description`, `date`, `bill_no`, `sales_man_id`, `zone`) VALUES
(1, '1', 1, '1', 37800.00, 0.00, '', '', '2025-05-29', 4, NULL, NULL),
(3, '6', 1, '3', 20000.00, 0.00, '', '', '2025-06-10', NULL, NULL, NULL),
(4, '2', 1, '1', 59000.00, 0.00, '', '', '2025-06-23', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `receive_voucher_journal`
--

CREATE TABLE `receive_voucher_journal` (
  `id` int(11) NOT NULL,
  `receive_voucher_id` int(11) NOT NULL,
  `customer_id` varchar(50) NOT NULL,
  `debit_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `credit_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `receive_voucher_journal`
--

INSERT INTO `receive_voucher_journal` (`id`, `receive_voucher_id`, `customer_id`, `debit_amount`, `credit_amount`, `created_at`) VALUES
(1, 1, '1', 37800.00, 0.00, '2025-05-29 09:54:51'),
(2, 1, '1', 0.00, 37800.00, '2025-05-29 09:54:51'),
(5, 3, '6', 20000.00, 0.00, '2025-06-10 10:19:49'),
(6, 3, '1', 0.00, 20000.00, '2025-06-10 10:19:49'),
(7, 4, '2', 59000.00, 0.00, '2025-06-22 14:26:47'),
(8, 4, '1', 0.00, 59000.00, '2025-06-22 14:26:47');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(2, 'Manager', '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(3, 'User', '2025-04-29 15:05:01', '2025-04-29 15:05:01');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `category` enum('Setup','Entry','Reports') NOT NULL,
  `form_name` varchar(100) NOT NULL,
  `sub_permission` enum('add_record','edit','delete') DEFAULT NULL,
  `allowed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role_id`, `category`, `form_name`, `sub_permission`, `allowed`, `created_at`, `updated_at`) VALUES
(34, 2, 'Entry', 'purchase_invoice', NULL, 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(35, 2, 'Entry', 'purchase_invoice', 'add_record', 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(36, 2, 'Entry', 'purchase_invoice', 'edit', 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(37, 2, 'Entry', 'purchase_invoice', 'delete', 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(38, 2, 'Entry', 'sale_invoice', NULL, 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(39, 2, 'Entry', 'sale_invoice', 'add_record', 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(40, 2, 'Entry', 'sale_invoice', 'edit', 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(41, 2, 'Entry', 'sale_invoice', 'delete', 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(42, 2, 'Reports', 'daily_sale', NULL, 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(43, 2, 'Reports', 'recovery_sheet', NULL, 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(44, 2, 'Reports', 'sale_report', NULL, 1, '2025-04-29 15:05:01', '2025-04-29 15:05:01'),
(1064, 3, 'Setup', 'company_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1065, 3, 'Setup', 'company_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1066, 3, 'Setup', 'company_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1067, 3, 'Setup', 'company_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1068, 3, 'Setup', 'chart_of_accounts', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1069, 3, 'Setup', 'chart_of_accounts', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1070, 3, 'Setup', 'chart_of_accounts', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1071, 3, 'Setup', 'chart_of_accounts', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1072, 3, 'Setup', 'bank_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1073, 3, 'Setup', 'bank_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1074, 3, 'Setup', 'bank_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1075, 3, 'Setup', 'bank_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1076, 3, 'Setup', 'customer_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1077, 3, 'Setup', 'customer_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1078, 3, 'Setup', 'customer_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1079, 3, 'Setup', 'customer_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1080, 3, 'Setup', 'transport_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1081, 3, 'Setup', 'transport_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1082, 3, 'Setup', 'transport_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1083, 3, 'Setup', 'transport_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1084, 3, 'Setup', 'warehouse_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1085, 3, 'Setup', 'warehouse_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1086, 3, 'Setup', 'warehouse_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1087, 3, 'Setup', 'warehouse_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1088, 3, 'Setup', 'zone_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1089, 3, 'Setup', 'zone_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1090, 3, 'Setup', 'zone_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1091, 3, 'Setup', 'zone_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1092, 3, 'Setup', 'item_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1093, 3, 'Setup', 'item_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1094, 3, 'Setup', 'item_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1095, 3, 'Setup', 'item_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1096, 3, 'Setup', 'item_category', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1097, 3, 'Setup', 'item_category', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1098, 3, 'Setup', 'item_category', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1099, 3, 'Setup', 'item_category', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1100, 3, 'Setup', 'item_subcategory', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1101, 3, 'Setup', 'item_subcategory', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1102, 3, 'Setup', 'item_subcategory', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1103, 3, 'Setup', 'item_subcategory', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1104, 3, 'Setup', 'vendor_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1105, 3, 'Setup', 'vendor_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1106, 3, 'Setup', 'vendor_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1107, 3, 'Setup', 'vendor_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1108, 3, 'Setup', 'batch_setup', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1109, 3, 'Setup', 'batch_setup', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1110, 3, 'Setup', 'batch_setup', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1111, 3, 'Setup', 'batch_setup', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1112, 3, 'Setup', 'branch', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1113, 3, 'Setup', 'branch', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1114, 3, 'Setup', 'branch', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1115, 3, 'Setup', 'branch', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1116, 3, 'Entry', 'sale_invoice', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1117, 3, 'Entry', 'sale_invoice', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1118, 3, 'Entry', 'sale_invoice', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1119, 3, 'Entry', 'sale_invoice', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1120, 3, 'Entry', 'sale_return', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1121, 3, 'Entry', 'sale_return', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1122, 3, 'Entry', 'sale_return', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1123, 3, 'Entry', 'sale_return', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1124, 3, 'Entry', 'pos_bill', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1125, 3, 'Entry', 'pos_bill', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1126, 3, 'Entry', 'pos_bill', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1127, 3, 'Entry', 'pos_bill', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1128, 3, 'Entry', 'purchase_invoice', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1129, 3, 'Entry', 'purchase_invoice', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1130, 3, 'Entry', 'purchase_invoice', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1131, 3, 'Entry', 'purchase_invoice', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1132, 3, 'Entry', 'purchase_return', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1133, 3, 'Entry', 'purchase_return', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1134, 3, 'Entry', 'purchase_return', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1135, 3, 'Entry', 'purchase_return', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1136, 3, 'Entry', 'receive_voucher', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1137, 3, 'Entry', 'receive_voucher', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1138, 3, 'Entry', 'receive_voucher', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1139, 3, 'Entry', 'receive_voucher', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1140, 3, 'Entry', 'receive_voucher2', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1141, 3, 'Entry', 'receive_voucher2', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1142, 3, 'Entry', 'receive_voucher2', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1143, 3, 'Entry', 'receive_voucher2', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1144, 3, 'Entry', 'payment_voucher', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1145, 3, 'Entry', 'payment_voucher', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1146, 3, 'Entry', 'payment_voucher', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1147, 3, 'Entry', 'payment_voucher', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1148, 3, 'Entry', 'journal_voucher', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1149, 3, 'Entry', 'journal_voucher', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1150, 3, 'Entry', 'journal_voucher', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1151, 3, 'Entry', 'journal_voucher', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1152, 3, 'Entry', 'expense_voucher', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1153, 3, 'Entry', 'expense_voucher', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1154, 3, 'Entry', 'expense_voucher', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1155, 3, 'Entry', 'expense_voucher', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1156, 3, 'Entry', 'employee_entry', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1157, 3, 'Entry', 'employee_entry', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1158, 3, 'Entry', 'employee_entry', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1159, 3, 'Entry', 'employee_entry', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1160, 3, 'Entry', 'production', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1161, 3, 'Entry', 'production', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1162, 3, 'Entry', 'production', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1163, 3, 'Entry', 'production', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1164, 3, 'Entry', 'bom', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1165, 3, 'Entry', 'bom', 'add_record', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1166, 3, 'Entry', 'bom', 'edit', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1167, 3, 'Entry', 'bom', 'delete', 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1168, 3, 'Reports', 'recovery_sheet', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1169, 3, 'Reports', 'daily_sale', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1170, 3, 'Reports', 'sale_report', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1171, 3, 'Reports', 'purchase_report', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1172, 3, 'Reports', 'stock_report', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1173, 3, 'Reports', 'customer_ledger', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1174, 3, 'Reports', 'customer_individual', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1175, 3, 'Reports', 'vendor_ledger', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1176, 3, 'Reports', 'vendor_individual', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1177, 3, 'Reports', 'cashbook', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1178, 3, 'Reports', 'income_statement', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1179, 3, 'Reports', 'trial_balance', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1180, 3, 'Reports', 'customer_aging', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1181, 3, 'Reports', 'seller_aging', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1182, 3, 'Reports', 'balance_sheet', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1183, 3, 'Reports', 'short_item_list', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1184, 3, 'Reports', 'vendor_aging', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1185, 3, 'Reports', 'daybook', NULL, 1, '2025-06-04 22:39:43', '2025-06-04 22:39:43'),
(1186, 1, 'Setup', 'company_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1187, 1, 'Setup', 'company_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1188, 1, 'Setup', 'company_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1189, 1, 'Setup', 'company_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1190, 1, 'Setup', 'chart_of_accounts', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1191, 1, 'Setup', 'chart_of_accounts', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1192, 1, 'Setup', 'chart_of_accounts', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1193, 1, 'Setup', 'chart_of_accounts', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1194, 1, 'Setup', 'bank_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1195, 1, 'Setup', 'bank_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1196, 1, 'Setup', 'bank_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1197, 1, 'Setup', 'bank_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1198, 1, 'Setup', 'customer_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1199, 1, 'Setup', 'customer_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1200, 1, 'Setup', 'customer_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1201, 1, 'Setup', 'customer_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1202, 1, 'Setup', 'transport_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1203, 1, 'Setup', 'transport_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1204, 1, 'Setup', 'transport_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1205, 1, 'Setup', 'transport_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1206, 1, 'Setup', 'warehouse_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1207, 1, 'Setup', 'warehouse_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1208, 1, 'Setup', 'warehouse_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1209, 1, 'Setup', 'warehouse_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1210, 1, 'Setup', 'zone_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1211, 1, 'Setup', 'zone_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1212, 1, 'Setup', 'zone_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1213, 1, 'Setup', 'zone_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1214, 1, 'Setup', 'item_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1215, 1, 'Setup', 'item_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1216, 1, 'Setup', 'item_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1217, 1, 'Setup', 'item_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1218, 1, 'Setup', 'item_category', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1219, 1, 'Setup', 'item_category', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1220, 1, 'Setup', 'item_category', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1221, 1, 'Setup', 'item_category', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1222, 1, 'Setup', 'item_subcategory', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1223, 1, 'Setup', 'item_subcategory', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1224, 1, 'Setup', 'item_subcategory', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1225, 1, 'Setup', 'item_subcategory', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1226, 1, 'Setup', 'vendor_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1227, 1, 'Setup', 'vendor_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1228, 1, 'Setup', 'vendor_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1229, 1, 'Setup', 'vendor_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1230, 1, 'Setup', 'batch_setup', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1231, 1, 'Setup', 'batch_setup', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1232, 1, 'Setup', 'batch_setup', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1233, 1, 'Setup', 'batch_setup', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1234, 1, 'Setup', 'branch', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1235, 1, 'Setup', 'branch', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1236, 1, 'Setup', 'branch', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1237, 1, 'Setup', 'branch', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1238, 1, 'Entry', 'sale_invoice', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1239, 1, 'Entry', 'sale_invoice', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1240, 1, 'Entry', 'sale_invoice', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1241, 1, 'Entry', 'sale_invoice', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1242, 1, 'Entry', 'sale_return', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1243, 1, 'Entry', 'sale_return', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1244, 1, 'Entry', 'sale_return', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1245, 1, 'Entry', 'sale_return', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1246, 1, 'Entry', 'pos_bill', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1247, 1, 'Entry', 'pos_bill', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1248, 1, 'Entry', 'pos_bill', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1249, 1, 'Entry', 'pos_bill', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1250, 1, 'Entry', 'purchase_invoice', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1251, 1, 'Entry', 'purchase_invoice', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1252, 1, 'Entry', 'purchase_invoice', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1253, 1, 'Entry', 'purchase_invoice', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1254, 1, 'Entry', 'purchase_return', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1255, 1, 'Entry', 'purchase_return', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1256, 1, 'Entry', 'purchase_return', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1257, 1, 'Entry', 'purchase_return', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1258, 1, 'Entry', 'receive_voucher', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1259, 1, 'Entry', 'receive_voucher', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1260, 1, 'Entry', 'receive_voucher', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1261, 1, 'Entry', 'receive_voucher', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1262, 1, 'Entry', 'receive_voucher2', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1263, 1, 'Entry', 'receive_voucher2', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1264, 1, 'Entry', 'receive_voucher2', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1265, 1, 'Entry', 'receive_voucher2', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1266, 1, 'Entry', 'payment_voucher', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1267, 1, 'Entry', 'payment_voucher', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1268, 1, 'Entry', 'payment_voucher', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1269, 1, 'Entry', 'payment_voucher', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1270, 1, 'Entry', 'journal_voucher', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1271, 1, 'Entry', 'journal_voucher', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1272, 1, 'Entry', 'journal_voucher', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1273, 1, 'Entry', 'journal_voucher', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1274, 1, 'Entry', 'expense_voucher', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1275, 1, 'Entry', 'expense_voucher', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1276, 1, 'Entry', 'expense_voucher', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1277, 1, 'Entry', 'expense_voucher', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1278, 1, 'Entry', 'employee_entry', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1279, 1, 'Entry', 'employee_entry', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1280, 1, 'Entry', 'employee_entry', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1281, 1, 'Entry', 'employee_entry', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1282, 1, 'Entry', 'production', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1283, 1, 'Entry', 'production', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1284, 1, 'Entry', 'production', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1285, 1, 'Entry', 'production', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1286, 1, 'Entry', 'bom', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1287, 1, 'Entry', 'bom', 'add_record', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1288, 1, 'Entry', 'bom', 'edit', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1289, 1, 'Entry', 'bom', 'delete', 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1290, 1, 'Reports', 'recovery_sheet', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1291, 1, 'Reports', 'daily_sale', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1292, 1, 'Reports', 'sale_report', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1293, 1, 'Reports', 'purchase_report', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1294, 1, 'Reports', 'stock_report', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1295, 1, 'Reports', 'customer_ledger', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1296, 1, 'Reports', 'customer_individual', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1297, 1, 'Reports', 'vendor_ledger', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1298, 1, 'Reports', 'vendor_individual', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1299, 1, 'Reports', 'cashbook', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1300, 1, 'Reports', 'income_statement', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1301, 1, 'Reports', 'trial_balance', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1302, 1, 'Reports', 'customer_aging', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1303, 1, 'Reports', 'seller_aging', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1304, 1, 'Reports', 'balance_sheet', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1305, 1, 'Reports', 'short_item_list', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1306, 1, 'Reports', 'vendor_aging', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51'),
(1307, 1, 'Reports', 'daybook', NULL, 1, '2025-06-05 17:28:51', '2025-06-05 17:28:51');

-- --------------------------------------------------------

--
-- Table structure for table `salary_components`
--

CREATE TABLE `salary_components` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `house_rent` decimal(10,2) DEFAULT NULL,
  `medical_allowance` decimal(10,2) DEFAULT NULL,
  `transport_allowance` decimal(10,2) DEFAULT NULL,
  `meal_allowance` decimal(10,2) DEFAULT NULL,
  `phone_allowance` decimal(10,2) DEFAULT NULL,
  `other_allowances` decimal(10,2) DEFAULT NULL,
  `monthly_bonus` decimal(10,2) DEFAULT 0.00,
  `quarterly_bonus` decimal(10,2) DEFAULT 0.00,
  `yearly_bonus` decimal(10,2) DEFAULT 0.00,
  `sales_commission_percentage` decimal(5,2) DEFAULT 0.00,
  `housing_allowance` decimal(10,2) DEFAULT 0.00,
  `gross_salary` decimal(10,2) DEFAULT NULL,
  `effective_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salereturn_invoice`
--

CREATE TABLE `salereturn_invoice` (
  `id` int(11) NOT NULL,
  `bill_no` int(11) NOT NULL,
  `customer_id` varchar(50) DEFAULT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `transport_id` int(11) DEFAULT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `sale_man_id` int(11) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `cell_no` varchar(20) DEFAULT NULL,
  `zone` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `total_bill` decimal(10,2) DEFAULT NULL,
  `discount_percentage` decimal(5,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT NULL,
  `cash_paid` decimal(10,2) DEFAULT NULL,
  `net_amount` decimal(10,2) DEFAULT NULL,
  `previous_balance` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `selected_bill_no` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `salereturn_invoice_items`
--

CREATE TABLE `salereturn_invoice_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `packing` varchar(100) DEFAULT NULL,
  `ctn` int(11) DEFAULT NULL,
  `doz` int(11) DEFAULT NULL,
  `pcs` int(11) DEFAULT NULL,
  `fu` int(11) DEFAULT NULL,
  `tp` decimal(10,2) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `whole_sale_price` decimal(10,2) DEFAULT NULL,
  `disc_percentage` decimal(5,2) DEFAULT NULL,
  `discount_rs` decimal(10,2) DEFAULT NULL,
  `net_value` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sales_tax_type`
--

CREATE TABLE `sales_tax_type` (
  `id` int(11) NOT NULL,
  `tax_type` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sale_invoice`
--

CREATE TABLE `sale_invoice` (
  `id` int(11) NOT NULL,
  `bill_no` int(11) NOT NULL,
  `customer_id` varchar(255) DEFAULT NULL,
  `business_name` varchar(100) DEFAULT NULL,
  `transport_id` int(11) NOT NULL,
  `dc_no` varchar(255) DEFAULT NULL,
  `warehouse_id` int(11) NOT NULL,
  `sale_man_id` int(11) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `cell_no` varchar(20) DEFAULT NULL,
  `zone` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `total_bill` decimal(10,2) DEFAULT NULL,
  `discount_percentage` decimal(5,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT NULL,
  `cash_paid` decimal(10,2) DEFAULT NULL,
  `cash_return` decimal(10,0) DEFAULT NULL,
  `net_amount` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_invoice`
--

INSERT INTO `sale_invoice` (`id`, `bill_no`, `customer_id`, `business_name`, `transport_id`, `dc_no`, `warehouse_id`, `sale_man_id`, `address`, `cell_no`, `zone`, `date`, `area`, `remarks`, `total_bill`, `discount_percentage`, `discount_amount`, `cash_paid`, `cash_return`, `net_amount`, `created_at`) VALUES
(1, 1, '2', 'Shah Traders', 1, '123456', 2, 0, 'Sukkur', '03001234567', 'Zone B', '2025-05-27', 'Sindh', '', 59000.00, 0.00, 0.00, 0.00, NULL, 59000.00, '2025-05-27 18:06:42'),
(2, 2, '3', 'Ali iron', 0, '', 0, 0, '', '', '', '2025-01-09', '', '', 110400.00, 0.00, 0.00, 0.00, NULL, 110400.00, '2025-05-27 18:08:50'),
(3, 3, '4', 'Kafif Works', 0, '', 0, 0, 'RYK', '', 'Zone B', '2025-03-04', '', '', 4200.00, 0.00, 0.00, 0.00, NULL, 4200.00, '2025-05-27 18:19:14'),
(4, 4, '1', 'Luqman Steel', 0, '', 0, 0, 'Zahir Pir', '03004095965', 'Zone A', '2025-04-23', 'Punjab', '', 37800.00, 0.00, 0.00, 0.00, NULL, 37800.00, '2025-05-27 18:55:08'),
(5, 5, '4', 'Kafif Works', 0, '', 0, 0, 'RYK', '', 'Zone B', '2025-05-05', '', '', 5500.00, 0.00, 0.00, 0.00, NULL, 5500.00, '2025-05-28 11:55:41'),
(6, 6, '4', 'Kafif Works', 0, '', 0, 0, 'RYK', '', 'Zone B', '2025-05-28', '', '', 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2025-05-28 12:38:59'),
(7, 7, '1', 'Luqman Steel', 0, '', 0, 0, 'Zahir Pir', '03004095965', 'Zone A', '2025-05-05', 'Punjab', '', 49400.00, 0.00, 0.00, 0.00, NULL, 49400.00, '2025-05-28 12:44:58'),
(8, 8, '5', 'Kathore Poultry Service', 0, '', 0, 0, 'Toll Plaza', '03208383156', '', '2025-06-09', '', '', 16800.00, 0.00, 0.00, 0.00, NULL, 16800.00, '2025-06-09 11:22:35'),
(9, 9, '7', 'Ali K/S fazabade', 0, '', 3, 0, '', '', '', '2025-06-10', '', '', 255.00, 0.00, 0.00, 0.00, NULL, 255.00, '2025-06-10 10:52:28'),
(10, 10, '6', 'Bakhtawar Traders', 0, '', 0, 0, 'Mulan', '03019295073', 'Zone A', '2025-06-13', '', '', 7840.00, 0.00, 0.00, 0.00, NULL, 7840.00, '2025-06-13 06:57:57'),
(11, 11, '7', 'Ali K/S fazabade', 0, '', 0, 0, 'Basti ShorKot Sui Gas', '09065893582', 'Zone A', '2025-06-13', '', '', 26718.50, 0.00, 0.00, 0.00, NULL, 26718.50, '2025-06-13 10:01:59'),
(12, 12, '3', 'Ali iron', 0, '', 0, 0, 'Hyderabad', '03001234567', 'Zone B', '2025-07-04', 'Sindh', '', 242.25, 0.00, 0.00, 0.00, NULL, 242.25, '2025-07-04 18:35:05');

-- --------------------------------------------------------

--
-- Table structure for table `subcategories`
--

CREATE TABLE `subcategories` (
  `id` int(11) NOT NULL,
  `subcategory` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subcategories`
--

INSERT INTO `subcategories` (`id`, `subcategory`, `category`) VALUES
(1, '100', 'Naaz Atta 15');

-- --------------------------------------------------------

--
-- Table structure for table `sub_accounts`
--

CREATE TABLE `sub_accounts` (
  `id` int(11) NOT NULL,
  `account_head_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sub_accounts`
--

INSERT INTO `sub_accounts` (`id`, `account_head_id`, `name`) VALUES
(1, 1, 'Narration'),
(2, 1, 'Prepaid Rent'),
(3, 1, 'Land & Building'),
(4, 1, 'Office Equipment'),
(5, 1, 'Furniture & Fixtures'),
(6, 1, 'Vehicles'),
(7, 1, 'Goodwill'),
(8, 1, 'Software License'),
(9, 1, 'Patents'),
(10, 2, 'Short-term Loan'),
(11, 2, 'Bank Loan'),
(12, 2, 'Lease Payable'),
(13, 2, 'Bonds Payable'),
(14, 3, 'Capital'),
(15, 3, 'Drawings'),
(16, 3, 'Retained Earnings'),
(17, 3, 'Reserves'),
(18, 4, 'Sales Revenue'),
(19, 4, 'Service Income'),
(20, 4, 'Consultancy Income'),
(21, 4, 'Interest Income'),
(22, 4, 'Rent Received'),
(23, 4, 'Gain on Sale of Asset'),
(24, 5, 'Utility'),
(25, 5, 'Rent Expense'),
(26, 5, 'Interest Expense'),
(27, 5, 'Loss on Asset Disposal'),
(28, 5, 'Depreciation'),
(29, 5, 'Amortization'),
(30, 1, 'Other Receivable'),
(31, 2, 'Other Payable'),
(32, 4, 'bakhtawer Tradder');

-- --------------------------------------------------------

--
-- Table structure for table `transport`
--

CREATE TABLE `transport` (
  `id` int(11) NOT NULL,
  `transport_name` varchar(255) NOT NULL,
  `transporter_name` varchar(255) NOT NULL,
  `primary_cell_no` varchar(16) NOT NULL,
  `secondary_cell_no` varchar(20) DEFAULT NULL,
  `address` text NOT NULL,
  `city_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transport`
--

INSERT INTO `transport` (`id`, `transport_name`, `transporter_name`, `primary_cell_no`, `secondary_cell_no`, `address`, `city_id`) VALUES
(1, 'Malik Goods', 'hanif', '+92300767654', NULL, '', 1),
(2, 'M. Younus Cargo', 'Zubair', '', NULL, 'Tower', 1),
(3, 'Qamar Zaman Goods', 'Qurban', '+923219876543', NULL, '', 1),
(4, 'qw', 'sad', '324', '342', 'asdfas', 1);

-- --------------------------------------------------------

--
-- Table structure for table `unit`
--

CREATE TABLE `unit` (
  `id` int(11) NOT NULL,
  `unit_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `unit`
--

INSERT INTO `unit` (`id`, `unit_name`) VALUES
(1, 'Carton'),
(2, 'Pcs'),
(3, 'Pcs'),
(4, 'Litre'),
(5, 'Kg'),
(6, 'Sirf');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT 'user',
  `created_at` datetime DEFAULT current_timestamp(),
  `privileges` longtext DEFAULT NULL,
  `blocked` tinyint(1) DEFAULT 0,
  `last_activity` timestamp NULL DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `first_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `role_id` int(11) DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`, `privileges`, `blocked`, `last_activity`, `email`, `is_active`, `first_name`, `last_name`, `role_id`, `is_admin`) VALUES
(0, 'InnovaTech', '$2y$10$EVqi7dElOBVXvLstj4ZFOuWJvyUH4TfeW6kQtXjsEZCLMW/LtoB62', 'user', '2025-05-01 17:35:08', NULL, 0, NULL, 'innova.tech213@gmail.com', 1, 'zahid', 'Ghori', 1, 0),
(1, 'admin', '$2y$10$rfRRH3bw1pLQ12vM6h3m7OMKX4aOlHzxWba9jXv//PtdMrBZ8RvQO', 'admin', '2025-03-08 17:09:31', NULL, 0, '2025-07-04 18:49:45', 'admin@gmail.com', 1, 'Admin', NULL, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `vendors`
--

CREATE TABLE `vendors` (
  `id` int(11) NOT NULL,
  `Firm` varchar(250) NOT NULL,
  `Owner` varchar(250) NOT NULL,
  `P_CellNo` varchar(20) DEFAULT NULL,
  `S_CellNo` varchar(20) DEFAULT NULL,
  `email` varchar(250) NOT NULL,
  `register` enum('Yes','No') NOT NULL,
  `NTH_NO` int(250) NOT NULL,
  `Sales` int(250) NOT NULL,
  `Alt` decimal(25,0) NOT NULL,
  `Discount` decimal(25,0) NOT NULL,
  `Debit` int(25) NOT NULL,
  `Credit` int(25) NOT NULL,
  `Address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors`
--

INSERT INTO `vendors` (`id`, `Firm`, `Owner`, `P_CellNo`, `S_CellNo`, `email`, `register`, `NTH_NO`, `Sales`, `Alt`, `Discount`, `Debit`, `Credit`, `Address`) VALUES
(1, 'Rod Company', 'Hussian', '0311787676', '', '', 'Yes', 0, 0, 0, 0, 0, 0, ''),
(2, 'Disk Company', 'Ali', '', '', '', 'Yes', 0, 0, 0, 0, 0, 0, ''),
(3, 'SA Traders', 'Ashfaq', '03022927751', '', '', 'Yes', 0, 0, 0, 0, 0, 0, 'Lahore Punjab'),
(4, 'Naaz Floor Mil ', 'Ali bhai ', '03019295073', '', 'arslannaeem6811@gmail.com', 'Yes', 0, 0, 0, 0, 0, 0, 'Naaz Floor Mil Ada 9 Kasi Multan Varahi rode'),
(5, 'Arslan Traders Multan ', 'Arslan', '03019295073', '', 'pakistanialien41@gmail.com', 'Yes', 0, 0, 0, 0, 0, 0, 'Bahawalpur Bypass Chowk Bahawalpur rode Mulan '),
(6, 'A Rashid Afrdi', 'Rashid ', '03359109691', '03159109691', 'aksteel110@gmail.com', 'Yes', 0, 0, 0, 0, 0, 0, '');

-- --------------------------------------------------------

--
-- Table structure for table `warehouse`
--

CREATE TABLE `warehouse` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `code` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `warehouse`
--

INSERT INTO `warehouse` (`id`, `name`, `date`, `code`) VALUES
(3, 'bakhtawer Tradder', '2025-06-10', 'UID-2025-001');

-- --------------------------------------------------------

--
-- Table structure for table `zones`
--

CREATE TABLE `zones` (
  `id` int(11) NOT NULL,
  `city` varchar(50) NOT NULL,
  `zone` varchar(50) NOT NULL,
  `area` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `zones`
--

INSERT INTO `zones` (`id`, `city`, `zone`, `area`) VALUES
(4, 'Multan', 'Zone A', 'Dunapur Rode'),
(5, 'Multan', 'Zone B', 'Bahawalpur Rode To Lar'),
(6, 'Multan', 'Zone C ', 'Vahari Rode');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sub_account_id` (`sub_account_id`);

--
-- Indexes for table `accounts_head`
--
ALTER TABLE `accounts_head`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`employee_id`,`attendance_date`);

--
-- Indexes for table `balance_invoice_entries`
--
ALTER TABLE `balance_invoice_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `bank_info`
--
ALTER TABLE `bank_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `batchsetup`
--
ALTER TABLE `batchsetup`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bill_material`
--
ALTER TABLE `bill_material`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `city`
--
ALTER TABLE `city`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `company`
--
ALTER TABLE `company`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name_unique` (`name`);

--
-- Indexes for table `company_settings`
--
ALTER TABLE `company_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `connections`
--
ALTER TABLE `connections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `costing_type`
--
ALTER TABLE `costing_type`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customers_details`
--
ALTER TABLE `customers_details`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `customer_id` (`customer_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_department_parent` (`parent_dept_id`),
  ADD KEY `fk_department_manager` (`manager_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `idx_id` (`id`);

--
-- Indexes for table `finished_product`
--
ALTER TABLE `finished_product`
  ADD PRIMARY KEY (`id`),
  ADD KEY `production_assembly_id` (`production_assembly_id`);

--
-- Indexes for table `held_items`
--
ALTER TABLE `held_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice`
--
ALTER TABLE `invoice`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_hold`
--
ALTER TABLE `invoice_hold`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `material_bom`
--
ALTER TABLE `material_bom`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `material_item`
--
ALTER TABLE `material_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_no` (`job_no`),
  ADD KEY `fk_product` (`product_id`);

--
-- Indexes for table `material_unit`
--
ALTER TABLE `material_unit`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unit` (`unit`);

--
-- Indexes for table `payment_voucher`
--
ALTER TABLE `payment_voucher`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `process_component`
--
ALTER TABLE `process_component`
  ADD PRIMARY KEY (`id`),
  ADD KEY `production_assembly_id` (`production_assembly_id`);

--
-- Indexes for table `production_assembly`
--
ALTER TABLE `production_assembly`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `serial_no` (`serial_no`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `purchase_invoice`
--
ALTER TABLE `purchase_invoice`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `purchase_invoice_return`
--
ALTER TABLE `purchase_invoice_return`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `purchase_invoice_return_items`
--
ALTER TABLE `purchase_invoice_return_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `purchase_item_invoice`
--
ALTER TABLE `purchase_item_invoice`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `receive_voucher`
--
ALTER TABLE `receive_voucher`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sales_man` (`sales_man_id`);

--
-- Indexes for table `receive_voucher_journal`
--
ALTER TABLE `receive_voucher_journal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `receive_voucher_id` (`receive_voucher_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_permission` (`role_id`,`category`,`form_name`,`sub_permission`),
  ADD KEY `idx_role_form` (`role_id`,`category`,`form_name`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_allowed` (`allowed`);

--
-- Indexes for table `salereturn_invoice`
--
ALTER TABLE `salereturn_invoice`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salereturn_invoice_items`
--
ALTER TABLE `salereturn_invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `held_items`
--
ALTER TABLE `held_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `invoice`
--
ALTER TABLE `invoice`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `invoice_hold`
--
ALTER TABLE `invoice_hold`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
