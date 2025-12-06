-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2025 at 07:32 PM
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
-- Database: `apparel4u`
--
CREATE DATABASE IF NOT EXISTS `apparel4u` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `apparel4u`;

-- --------------------------------------------------------

--
-- Table structure for table `address`
--

CREATE TABLE `address` (
  `address_id` varchar(5) NOT NULL,
  `house_no` varchar(10) NOT NULL,
  `street_line` varchar(50) NOT NULL,
  `city` varchar(15) NOT NULL,
  `state` varchar(15) NOT NULL,
  `postal_code` int(5) NOT NULL,
  `address_type` enum('Home','Office') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `address`
--

INSERT INTO `address` (`address_id`, `house_no`, `street_line`, `city`, `state`, `postal_code`, `address_type`) VALUES
('A0001', '78', 'Jalan Aman', 'Taiping', 'Perak', 34000, 'Home'),
('A0002', '6', 'Taman Jati', 'Shah Alam', 'Selangor', 40000, 'Office'),
('A0003', '204', 'Persiaran Sutera', 'Klang', 'Selangor', 41000, 'Home'),
('A0004', '51', 'Jalan Merdeka', 'Kulai', 'Johor', 81000, 'Office'),
('A0005', '140', 'Jalan Kenanga', 'Ipoh', 'Perak', 30000, 'Home'),
('A0006', '105', 'Taman Jati', 'Johor Bahru', 'Johor', 80000, 'Home'),
('A0007', '231', 'Jalan Sentosa', 'Klang', 'Selangor', 41000, 'Home'),
('A0008', '41', 'Jalan Kenanga', 'Nilai', 'Negeri Sembilan', 71800, 'Home'),
('A0009', '66', 'Jalan Merdeka', 'Nilai', 'Negeri Sembilan', 71800, 'Home'),
('A0010', '105', 'Jalan Aman', 'Nilai', 'Negeri Sembilan', 71800, 'Home'),
('A0011', '92', 'Jalan Kenanga', 'Kuala Lumpur', 'Wilayah Perseku', 50000, 'Office'),
('A0012', '145', 'Taman Jati', 'Ipoh', 'Perak', 30000, 'Home'),
('A0013', '168', 'Jalan Sentosa', 'George Town', 'Pulau Pinang', 10000, 'Office'),
('A0014', '166', 'Jalan Aman', 'Alor Gajah', 'Melaka', 78000, 'Home'),
('A0015', '21', 'Jalan Kenanga', 'Taiping', 'Perak', 34000, 'Office'),
('A0016', '2', 'Persiaran Sutera', 'Kulai', 'Johor', 81000, 'Office'),
('A0017', '71', 'Jalan Merdeka', 'Kulai', 'Johor', 81000, 'Office'),
('A0018', '70', 'Jalan Kenanga', 'Kuala Lumpur', 'Wilayah Perseku', 50000, 'Office'),
('A0019', '8', 'Taman Sri Indah', 'Kota Bharu', 'Kelantan', 15000, 'Home'),
('A0020', '259', 'Jalan Merdeka', 'Ampang', 'Selangor', 68000, 'Home'),
('A0021', '95', 'Jalan Sentosa', 'Kulai', 'Johor', 81000, 'Office'),
('A0022', '266', 'Jalan Sentosa', 'Alor Gajah', 'Melaka', 78000, 'Home'),
('A0023', '88', 'Jalan Sentosa', 'Batu Pahat', 'Johor', 83000, 'Home'),
('A0024', '170', 'Taman Jati', 'Kuantan', 'Pahang', 25000, 'Office'),
('A0025', '151', 'Lorong Cempaka', 'Bukit Mertajam', 'Pulau Pinang', 14000, 'Home'),
('A0026', '30', 'Jalan Merdeka', 'Kota Bharu', 'Kelantan', 15000, 'Home'),
('A0027', '99', 'Jalan Merdeka', 'Ipoh', 'Perak', 30000, 'Office'),
('A0028', '268', 'Jalan Kenanga', 'Ipoh', 'Perak', 30000, 'Home'),
('A0029', '8', 'Jalan Sentosa', 'George Town', 'Pulau Pinang', 10000, 'Office'),
('A0030', '75', 'Jalan Sentosa', 'Kulai', 'Johor', 81000, 'Home'),
('A0031', '140', 'Jalan Merdeka', 'Johor Bahru', 'Johor', 80000, 'Home'),
('A0032', '261', 'Jalan Merdeka', 'George Town', 'Pulau Pinang', 10000, 'Home'),
('A0033', '223', 'Jalan Merdeka', 'Kuantan', 'Pahang', 25000, 'Home'),
('A0034', '282', 'Jalan Sentosa', 'Batu Pahat', 'Johor', 83000, 'Office'),
('A0035', '171', 'Persiaran Sutera', 'Alor Gajah', 'Melaka', 78000, 'Home'),
('A0036', '21', 'Lorong Cempaka', 'Batu Pahat', 'Johor', 83000, 'Office'),
('A0037', '186', 'Persiaran Sutera', 'Nilai', 'Negeri Sembilan', 71800, 'Home'),
('A0038', '257', 'Jalan Sentosa', 'Kota Bharu', 'Kelantan', 15000, 'Office'),
('A0039', '197', 'Jalan Aman', 'Petaling Jaya', 'Selangor', 46000, 'Home'),
('A0040', '214', 'Taman Sri Indah', 'Seremban', 'Negeri Sembilan', 70000, 'Home'),
('A0041', '173', 'Jalan Kenanga', 'Melaka', 'Melaka', 75000, 'Home'),
('A0042', '216', 'Persiaran Sutera', 'Seremban', 'Negeri Sembilan', 70000, 'Home'),
('A0043', '281', 'Taman Sri Indah', 'Muar', 'Johor', 84000, 'Home'),
('A0044', '227', 'Lorong Cempaka', 'Petaling Jaya', 'Selangor', 46000, 'Home'),
('A0045', '223', 'Persiaran Sutera', 'Melaka', 'Melaka', 75000, 'Home'),
('A0046', '227', 'Taman Sri Indah', 'Seremban', 'Negeri Sembilan', 70000, 'Home'),
('A0047', '260', 'Lorong Cempaka', 'George Town', 'Pulau Pinang', 10000, 'Home'),
('A0048', '15', 'Taman Jati', 'Johor Bahru', 'Johor', 80000, 'Office'),
('A0049', '207', 'Jalan Merdeka', 'Alor Gajah', 'Melaka', 78000, 'Home'),
('A0050', '32', 'Persiaran Sutera', 'Ipoh', 'Perak', 30000, 'Home');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` varchar(7) NOT NULL,
  `customer_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart_item`
--

CREATE TABLE `cart_item` (
  `cart_id` varchar(7) NOT NULL,
  `product_id` varchar(7) NOT NULL,
  `cart_qty` int(3) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customer_id` varchar(7) NOT NULL,
  `first_name` varchar(30) NOT NULL,
  `last_name` varchar(30) NOT NULL,
  `dob` date NOT NULL,
  `gender` enum('M','F') NOT NULL,
  `email` varchar(50) NOT NULL,
  `contact_no` varchar(12) NOT NULL,
  `password` varchar(50) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL,
  `membership_lvl` enum('Bronze','Gold','Diamond') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customer_id`, `first_name`, `last_name`, `dob`, `gender`, `email`, `contact_no`, `password`, `status`, `membership_lvl`) VALUES
('CUS-001', 'Jia Hui', 'Goh', '1980-11-25', 'M', 'jiahuigoh848@gmail.com', '011-79849754', 'ISAejD2CmO', 'Inactive', 'Diamond'),
('CUS-002', 'Anita', 'Pillai', '1992-02-01', 'M', 'anitapillai380@gmail.com', '013-79253959', 'APw0hHF82R', 'Active', 'Gold'),
('CUS-003', 'Li Hua', 'Tan', '1989-06-13', 'M', 'lihuatan721@gmail.com', '018-03787336', 'ulUhT9OAGg', 'Active', 'Bronze'),
('CUS-004', 'Yu Tong', 'Koh', '1990-01-19', 'F', 'yutongkoh293@gmail.com', '011-25299713', 'oCeV2CLtAO', 'Active', 'Gold'),
('CUS-005', 'Qi Wen', 'Lim', '1999-11-01', 'F', 'qiwenlim293@gmail.com', '014-24804938', 'JoDhDWWxC9', 'Active', 'Bronze'),
('CUS-006', 'Li Hua', 'Ong', '1996-10-02', 'F', 'lihuaong286@gmail.com', '014-62536873', 'EEBXZLpaem', 'Active', 'Bronze'),
('CUS-007', 'Qi Wen', 'Chong', '1999-03-13', 'F', 'qiwenchong787@gmail.com', '011-9751216', 'Hn2gEXFUNx', 'Active', 'Diamond'),
('CUS-008', 'Azlan', 'Binti Hassan', '1979-09-19', 'F', 'azlanbinti hassan780@gmail.com', '010-2258703', 'aAVW8pvdeo', 'Active', 'Diamond'),
('CUS-009', 'Ravi', 'Nair', '2005-02-14', 'F', 'ravinair340@gmail.com', '014-0157248', '2teovhdF6l', 'Active', 'Bronze'),
('CUS-010', 'Ahmad', 'Binti Ahmad', '2000-08-21', 'M', 'ahmadbinti ahmad848@gmail.com', '011-1052875', 'eHgoAbVFvz', 'Active', 'Diamond'),
('CUS-011', 'Hafiz', 'Bin Ali', '2003-09-06', 'F', 'hafizbin ali638@gmail.com', '010-37417131', 'OgnaPdas4e', 'Active', 'Diamond'),
('CUS-012', 'Wei Ming', 'Wong', '1994-12-15', 'F', 'weimingwong982@gmail.com', '016-2538525', 'FN9tca70CR', 'Active', 'Diamond'),
('CUS-013', 'Rashid', 'Bin Hassan', '1991-06-23', 'F', 'rashidbin hassan315@gmail.com', '016-5367995', 'PBkC72ZPwQ', 'Active', 'Diamond'),
('CUS-014', 'Kumar', 'Singh', '1995-12-08', 'F', 'kumarsingh367@gmail.com', '018-2241733', 'fSz6YhOdz9', 'Active', 'Gold'),
('CUS-015', 'Zhi Hao', 'Chong', '1987-05-16', 'F', 'zhihaochong296@gmail.com', '010-8256550', 'l3WQPrZB2Z', 'Active', 'Gold'),
('CUS-016', 'Ahmad', 'Bin Ahmad', '1980-11-12', 'M', 'ahmadbin ahmad29@gmail.com', '019-50296166', 'I6uopU4vS7', 'Active', 'Gold'),
('CUS-017', 'Lakshmi', 'Menon', '2008-05-11', 'F', 'lakshmimenon799@gmail.com', '011-42828926', 'vNzoGTz9l0', 'Active', 'Gold'),
('CUS-018', 'Anita', 'Menon', '2007-07-12', 'F', 'anitamenon783@gmail.com', '012-69019347', 'eMt6BwxAZE', 'Active', 'Bronze'),
('CUS-019', 'Hakim', 'Binti Hassan', '2001-02-24', 'F', 'hakimbinti hassan471@gmail.com', '012-4146816', '1DmmSF4CoR', 'Active', 'Diamond'),
('CUS-020', 'Xin Yi', 'Ong', '2003-10-21', 'M', 'xinyiong734@gmail.com', '010-6913248', '4tioWYM7A6', 'Active', 'Gold'),
('CUS-021', 'Nur', 'Binti Ali', '2002-06-15', 'F', 'nurbinti ali28@gmail.com', '017-4343555', 'wUAITy23Wq', 'Active', 'Diamond'),
('CUS-022', 'Devi', 'Nair', '1998-07-25', 'M', 'devinair776@gmail.com', '010-65793685', '8UKEhl82uP', 'Active', 'Diamond'),
('CUS-023', 'Lakshmi', 'Menon', '1987-06-05', 'M', 'lakshmimenon467@gmail.com', '017-08999791', 'cj2YQ5KeLW', 'Active', 'Diamond'),
('CUS-024', 'Azlan', 'Binti Ahmad', '2001-01-13', 'F', 'azlanbinti ahmad638@gmail.com', '014-5533648', 'dnX9TEMDue', 'Active', 'Bronze'),
('CUS-025', 'Lakshmi', 'Arumugam', '2004-08-11', 'M', 'lakshmiarumugam798@gmail.com', '012-04559838', 'YSZMDNtQIs', 'Inactive', 'Gold'),
('CUS-026', 'Rashid', 'Bin Ali', '2011-08-13', 'M', 'rashidbin ali718@gmail.com', '017-2100633', 'jGZM1k1ioM', 'Active', 'Bronze'),
('CUS-027', 'Lakshmi', 'Pillai', '2008-01-06', 'M', 'lakshmipillai456@gmail.com', '019-81606375', '4kW5Gr87aM', 'Active', 'Diamond'),
('CUS-028', 'Zhi Hao', 'Koh', '2010-11-17', 'M', 'zhihaokoh911@gmail.com', '012-01301521', 'KMQD5Yjlkj', 'Active', 'Bronze'),
('CUS-029', 'Aminah', 'Bin Ali', '2012-06-21', 'F', 'aminahbin ali756@gmail.com', '016-1560231', 'j2Zy8VWBjE', 'Active', 'Gold'),
('CUS-030', 'Anita', 'Nair', '1988-03-15', 'M', 'anitanair14@gmail.com', '013-6305480', 'azcsDn0omt', 'Active', 'Diamond'),
('CUS-031', 'Wei Ming', 'Lee', '1996-01-12', 'M', 'weiminglee682@gmail.com', '010-49065643', 'rwehSuiZ1l', 'Active', 'Gold'),
('CUS-032', 'Rashid', 'Binti Ali', '2002-09-10', 'M', 'rashidbinti ali784@gmail.com', '017-4097992', 'Spvdv6R9ud', 'Active', 'Gold'),
('CUS-033', 'Li Hua', 'Lim', '2000-04-20', 'M', 'lihualim889@gmail.com', '018-1123051', 'LVI2lx739Q', 'Active', 'Bronze'),
('CUS-034', 'Devi', 'Singh', '2005-01-17', 'M', 'devisingh771@gmail.com', '017-7870705', '6PPtyEC9mc', 'Active', 'Bronze'),
('CUS-035', 'Siti', 'Bin Hassan', '2011-07-02', 'M', 'sitibin hassan87@gmail.com', '017-68652826', 'eP060iRq4y', 'Active', 'Diamond'),
('CUS-036', 'Ahmad', 'Bin Ali', '1979-01-14', 'F', 'ahmadbin ali144@gmail.com', '019-5803819', 'VBb4WfMvmo', 'Active', 'Gold'),
('CUS-037', 'Nur', 'Bin Ahmad', '1999-05-10', 'M', 'nurbin ahmad80@gmail.com', '016-4034990', 'f4h38v1x9w', 'Active', 'Bronze'),
('CUS-038', 'Siti', 'Bin Ahmad', '1984-11-06', 'F', 'sitibin ahmad112@gmail.com', '012-7564454', '3HH5wOpHZq', 'Active', 'Gold'),
('CUS-039', 'Nur', 'Bin Ali', '1988-12-12', 'F', 'nurbin ali316@gmail.com', '019-4852438', 'Ogx3M28i6a', 'Active', 'Gold'),
('CUS-040', 'Devi', 'Pillai', '1994-07-26', 'F', 'devipillai326@gmail.com', '016-2792358', 'fDrjf23OXR', 'Active', 'Gold'),
('CUS-041', 'Nur', 'Bin Hassan', '1980-12-11', 'F', 'nurbin hassan291@gmail.com', '011-1195768', 'e8AzjQxrfP', 'Active', 'Bronze'),
('CUS-042', 'Azlan', 'Bin Hassan', '2004-06-14', 'M', 'azlanbin hassan305@gmail.com', '014-9610625', 'QwtsgnVLwe', 'Active', 'Gold'),
('CUS-043', 'Rashid', 'Bin Ahmad', '2011-04-28', 'F', 'rashidbin ahmad508@gmail.com', '014-82836828', 'D3I3T52tek', 'Active', 'Diamond'),
('CUS-044', 'Kumar', 'Raj', '2008-02-22', 'M', 'kumarraj311@gmail.com', '014-9274610', 'qk1MhWGMSc', 'Active', 'Bronze'),
('CUS-045', 'Qi Wen', 'Wong', '2008-08-01', 'M', 'qiwenwong965@gmail.com', '010-8745651', 'N2Ky3a1Acm', 'Active', 'Bronze'),
('CUS-046', 'Qi Wen', 'Koh', '2006-05-02', 'M', 'qiwenkoh270@gmail.com', '017-83250574', 'UhQXhcjZgQ', 'Active', 'Diamond'),
('CUS-047', 'Ravi', 'Nair', '2000-06-25', 'F', 'ravinair115@gmail.com', '014-9912880', 'NZJ1RTk6TL', 'Active', 'Bronze'),
('CUS-048', 'Hakim', 'Bin Ahmad', '1990-04-02', 'F', 'hakimbin ahmad325@gmail.com', '012-0158766', 'gSFL1NKLOV', 'Active', 'Gold'),
('CUS-049', 'Rosmah', 'Bin Hassan', '1999-05-26', 'M', 'rosmahbin hassan57@gmail.com', '016-6967107', 'rdva4yGGxW', 'Active', 'Gold'),
('CUS-050', 'Jun Wei', 'Goh', '1985-07-12', 'M', 'junweigoh456@gmail.com', '012-41335145', '9F67eH4u4c', 'Active', 'Bronze');

-- --------------------------------------------------------

--
-- Table structure for table `customer_address`
--

CREATE TABLE `customer_address` (
  `customer_id` varchar(7) NOT NULL,
  `address_id` varchar(5) NOT NULL,
  `link_status` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_address`
--

INSERT INTO `customer_address` (`customer_id`, `address_id`, `link_status`) VALUES
('CUS-001', 'A0001', 1),
('CUS-002', 'A0002', 1),
('CUS-003', 'A0003', 1),
('CUS-004', 'A0004', 1),
('CUS-005', 'A0005', 1),
('CUS-006', 'A0006', 1),
('CUS-007', 'A0007', 1),
('CUS-008', 'A0008', 1),
('CUS-009', 'A0009', 1),
('CUS-010', 'A0010', 1),
('CUS-011', 'A0011', 1),
('CUS-012', 'A0012', 1),
('CUS-013', 'A0013', 1),
('CUS-014', 'A0014', 1),
('CUS-015', 'A0015', 1),
('CUS-016', 'A0016', 1),
('CUS-017', 'A0017', 1),
('CUS-018', 'A0018', 1),
('CUS-019', 'A0019', 1),
('CUS-020', 'A0020', 1),
('CUS-021', 'A0021', 1),
('CUS-022', 'A0022', 1),
('CUS-023', 'A0023', 1),
('CUS-024', 'A0024', 1),
('CUS-025', 'A0025', 1),
('CUS-026', 'A0026', 1),
('CUS-027', 'A0027', 1),
('CUS-028', 'A0028', 1),
('CUS-029', 'A0029', 1),
('CUS-030', 'A0030', 1),
('CUS-031', 'A0031', 1),
('CUS-032', 'A0032', 1),
('CUS-033', 'A0033', 1),
('CUS-034', 'A0034', 1),
('CUS-035', 'A0035', 1),
('CUS-036', 'A0036', 1),
('CUS-037', 'A0037', 1),
('CUS-038', 'A0038', 1),
('CUS-039', 'A0039', 1),
('CUS-040', 'A0040', 1),
('CUS-041', 'A0041', 1),
('CUS-042', 'A0042', 1),
('CUS-043', 'A0043', 1),
('CUS-044', 'A0044', 1),
('CUS-045', 'A0045', 1),
('CUS-046', 'A0046', 1),
('CUS-047', 'A0047', 1),
('CUS-048', 'A0048', 1),
('CUS-049', 'A0049', 1),
('CUS-050', 'A0050', 1);

-- --------------------------------------------------------

--
-- Table structure for table `e_invoice`
--

CREATE TABLE `e_invoice` (
  `invoice_id` varchar(7) NOT NULL,
  `balance` double(6,2) NOT NULL,
  `invoice_url` varchar(150) NOT NULL,
  `payment_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `image`
--

CREATE TABLE `image` (
  `image_id` varchar(7) NOT NULL,
  `image_url` varchar(150) NOT NULL,
  `alt_text` varchar(100) NOT NULL,
  `product_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `order_id` varchar(7) NOT NULL,
  `date_time` datetime NOT NULL,
  `total_qty` int(4) NOT NULL,
  `total_amount` double(6,2) NOT NULL,
  `cart_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_item`
--

CREATE TABLE `order_item` (
  `order_id` varchar(7) NOT NULL,
  `product_id` varchar(7) NOT NULL,
  `order_qty` int(3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` varchar(7) NOT NULL,
  `method` varchar(18) NOT NULL,
  `status` enum('Successful','Unsuccessful') NOT NULL,
  `order_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` varchar(7) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(150) NOT NULL,
  `price` double(6,2) NOT NULL,
  `audience_type` enum('Male','Female','Kids','Baby') NOT NULL,
  `category` enum('Upperwear','Bottomwear','Dress','Romper','Hat') NOT NULL,
  `date_created` date NOT NULL,
  `product_status` enum('Active','Inactive') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_color`
--

CREATE TABLE `product_color` (
  `color_id` varchar(7) NOT NULL,
  `color_name` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product_variant`
--

CREATE TABLE `product_variant` (
  `variant_id` varchar(7) NOT NULL,
  `sku` varchar(30) NOT NULL,
  `product_qty` int(4) NOT NULL,
  `size` enum('XXS','XS','S','M','L','XL','XXL') NOT NULL,
  `product_id` varchar(7) NOT NULL,
  `color_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `address`
--
ALTER TABLE `address`
  ADD PRIMARY KEY (`address_id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `cart_item`
--
ALTER TABLE `cart_item`
  ADD PRIMARY KEY (`cart_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `customer_address`
--
ALTER TABLE `customer_address`
  ADD PRIMARY KEY (`customer_id`,`address_id`),
  ADD KEY `address_id` (`address_id`);

--
-- Indexes for table `e_invoice`
--
ALTER TABLE `e_invoice`
  ADD PRIMARY KEY (`invoice_id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `image`
--
ALTER TABLE `image`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `cart_id` (`cart_id`);

--
-- Indexes for table `order_item`
--
ALTER TABLE `order_item`
  ADD PRIMARY KEY (`order_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `product_color`
--
ALTER TABLE `product_color`
  ADD PRIMARY KEY (`color_id`);

--
-- Indexes for table `product_variant`
--
ALTER TABLE `product_variant`
  ADD PRIMARY KEY (`variant_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `color_id` (`color_id`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`);

--
-- Constraints for table `cart_item`
--
ALTER TABLE `cart_item`
  ADD CONSTRAINT `cart_item_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`),
  ADD CONSTRAINT `cart_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`);

--
-- Constraints for table `customer_address`
--
ALTER TABLE `customer_address`
  ADD CONSTRAINT `customer_address_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  ADD CONSTRAINT `customer_address_ibfk_2` FOREIGN KEY (`address_id`) REFERENCES `address` (`address_id`);

--
-- Constraints for table `e_invoice`
--
ALTER TABLE `e_invoice`
  ADD CONSTRAINT `e_invoice_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payment` (`payment_id`);

--
-- Constraints for table `image`
--
ALTER TABLE `image`
  ADD CONSTRAINT `image_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`);

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `order_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`);

--
-- Constraints for table `order_item`
--
ALTER TABLE `order_item`
  ADD CONSTRAINT `order_item_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`),
  ADD CONSTRAINT `order_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`);

--
-- Constraints for table `product_variant`
--
ALTER TABLE `product_variant`
  ADD CONSTRAINT `product_variant_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`),
  ADD CONSTRAINT `product_variant_ibfk_2` FOREIGN KEY (`color_id`) REFERENCES `product_color` (`color_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
