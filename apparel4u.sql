-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 24, 2025 at 08:29 PM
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
('A0025', '151', 'Lorong Cempaka', 'Bukit Mertajam', 'Pulau Pinang', 14000, 'Home');

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` varchar(7) NOT NULL,
  `first_name` varchar(30) NOT NULL,
  `last_name` varchar(30) NOT NULL,
  `ic` varchar(14) NOT NULL,
  `dob` date NOT NULL,
  `email` varchar(50) NOT NULL,
  `contact_no` varchar(12) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_pic` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `first_name`, `last_name`, `ic`, `dob`, `email`, `contact_no`, `password`, `profile_pic`) VALUES
('ADMN-01', 'Yee Lin', 'Ong', '900930-02-1678', '1990-09-30', 'yeelin@gmail.com', '011-12347680', '$2y$10$CNWGAQBwok.atTjlw.E3/OBbZKWYFFfu84ko5DyGmPyiUrb4DUYS2', '/Apparel4U/image/user/admin-01.jpg'),
('ADMN-02', 'Zhi Yeng', 'Sew', '901024-03-1282', '1990-10-24', 'zhiyeng@gmail.com', '017-1287391', '$2y$10$zCkF6fd8B0Mo114Vnm43mO5auPcYLXf67dWzJhMFz/T69Zzbmf39i', '/Apparel4U/image/user/admin-02.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` varchar(7) NOT NULL,
  `customer_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `customer_id`) VALUES
('CRT-001', 'CUS-001'),
('CRT-002', 'CUS-002'),
('CRT-003', 'CUS-003'),
('CRT-004', 'CUS-004'),
('CRT-005', 'CUS-005'),
('CRT-006', 'CUS-006'),
('CRT-007', 'CUS-007'),
('CRT-008', 'CUS-008'),
('CRT-009', 'CUS-009'),
('CRT-010', 'CUS-010'),
('CRT-011', 'CUS-011'),
('CRT-012', 'CUS-012'),
('CRT-013', 'CUS-013'),
('CRT-014', 'CUS-014'),
('CRT-015', 'CUS-015'),
('CRT-016', 'CUS-016'),
('CRT-017', 'CUS-017'),
('CRT-018', 'CUS-018'),
('CRT-019', 'CUS-019'),
('CRT-020', 'CUS-020'),
('CRT-021', 'CUS-021'),
('CRT-022', 'CUS-022'),
('CRT-023', 'CUS-023'),
('CRT-024', 'CUS-024'),
('CRT-025', 'CUS-025');

-- --------------------------------------------------------

--
-- Table structure for table `cart_item`
--

CREATE TABLE `cart_item` (
  `cart_id` varchar(7) NOT NULL,
  `product_id` varchar(7) NOT NULL,
  `cart_qty` int(3) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL,
  `variant_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart_item`
--

INSERT INTO `cart_item` (`cart_id`, `product_id`, `cart_qty`, `status`, `variant_id`) VALUES
('CRT-001', 'PDT-001', 1, 'Inactive', 'VAR-011'),
('CRT-001', 'PDT-002', 2, 'Inactive', 'VAR-023'),
('CRT-002', 'PDT-003', 1, 'Inactive', 'VAR-029'),
('CRT-003', 'PDT-004', 1, 'Active', 'VAR-035'),
('CRT-003', 'PDT-016', 1, 'Active', 'VAR-102'),
('CRT-004', 'PDT-005', 1, 'Inactive', 'VAR-039'),
('CRT-004', 'PDT-006', 1, 'Inactive', 'VAR-050'),
('CRT-005', 'PDT-014', 2, 'Active', 'VAR-093'),
('CRT-006', 'PDT-007', 1, 'Inactive', 'VAR-053'),
('CRT-007', 'PDT-008', 1, 'Inactive', 'VAR-058'),
('CRT-008', 'PDT-009', 2, 'Inactive', 'VAR-067'),
('CRT-009', 'PDT-010', 1, 'Inactive', 'VAR-072'),
('CRT-010', 'PDT-011', 1, 'Inactive', 'VAR-075'),
('CRT-011', 'PDT-012', 1, 'Inactive', 'VAR-083'),
('CRT-012', 'PDT-013', 1, 'Inactive', 'VAR-091'),
('CRT-013', 'PDT-014', 3, 'Inactive', 'VAR-095'),
('CRT-014', 'PDT-015', 1, 'Inactive', 'VAR-100'),
('CRT-015', 'PDT-016', 1, 'Inactive', 'VAR-102'),
('CRT-016', 'PDT-001', 1, 'Active', 'VAR-006'),
('CRT-017', 'PDT-003', 1, 'Active', 'VAR-030'),
('CRT-018', 'PDT-005', 2, 'Active', 'VAR-041'),
('CRT-019', 'PDT-002', 1, 'Active', 'VAR-025'),
('CRT-020', 'PDT-004', 1, 'Active', 'VAR-037'),
('CRT-021', 'PDT-006', 1, 'Active', 'VAR-049'),
('CRT-022', 'PDT-008', 1, 'Active', 'VAR-062'),
('CRT-023', 'PDT-010', 1, 'Active', 'VAR-072'),
('CRT-024', 'PDT-012', 1, 'Active', 'VAR-084'),
('CRT-025', 'PDT-017', 2, 'Active', 'VAR-110');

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
  `password` varchar(255) NOT NULL,
  `status` enum('Active','Inactive') NOT NULL,
  `membership_lvl` enum('Bronze','Silver','Gold','Diamond') NOT NULL,
  `profile_pic` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customer_id`, `first_name`, `last_name`, `dob`, `gender`, `email`, `contact_no`, `password`, `status`, `membership_lvl`, `profile_pic`) VALUES
('CUS-001', 'Jia Hui', 'Goh', '1980-11-25', 'F', 'jiahuigoh848@gmail.com', '011-79849754', '$2y$10$YaAAXZcUMyahMQ5LEzuNz.990EstK1s803OBYBFpGpf.aTuc.3h3i', 'Inactive', 'Diamond', '/Apparel4U/image/user/user-01.jpeg'),
('CUS-002', 'Anita', 'Pillai', '1992-02-01', 'F', 'anitapillai380@gmail.com', '013-79253959', '$2y$10$YrImPHgDiaJ5mhqmjlyK7ebdmDj2hH3.6X8TF24SPBQWfGZPG/sxK', 'Active', 'Gold', '/Apparel4U/image/user/user-02.jpeg'),
('CUS-003', 'Li Hua', 'Tan', '1989-06-13', 'F', 'lihuatan721@gmail.com', '018-03787336', '$2y$10$oRBV26akZrIMRE/CCUqq0OTHYSQkmHyAp/cpAZM22gML32iMjH7L6', 'Active', 'Bronze', '/Apparel4U/image/user/user-03.jpeg'),
('CUS-004', 'Yu Tong', 'Koh', '1990-01-19', 'F', 'yutongkoh293@gmail.com', '011-25299713', '$2y$10$qE5g6K23/3vCJyRR7Vg4hOy1m5AtbMxc/o7Z7zNffqpc3KvlN3OEu', 'Active', 'Gold', '/Apparel4U/image/user/user-04.jpeg'),
('CUS-005', 'Qi Wen', 'Lim', '1999-11-01', 'F', 'qiwenlim293@gmail.com', '014-24804938', '$2y$10$b7B6i6H/iJ467XZZ6Aht/ezUnRk3toef.bjHr1aYMnMXnNTOgQKBy', 'Active', 'Bronze', '/Apparel4U/image/user/user-05.jpeg'),
('CUS-006', 'Azlan', 'Binti Hassan', '1979-09-19', 'F', 'azlanbinti-hassan780@gmail.com', '010-2258703', '$2y$10$zEMdzj0/6p3dOSUOtSyPSebpx7TFIRqSnZ3jLvfeveDCTXN7Te/8.', 'Active', 'Diamond', '/Apparel4U/image/user/user-06.jpeg'),
('CUS-007', 'Ravi', 'Nair', '2005-02-14', 'M', 'ravinair340@gmail.com', '014-0157248', '$2y$10$Nt8bCE7qQ0vJj5ZYHG60ueNutd5400iQD5AjFQhqif6KfqAAnMQKS', 'Active', 'Bronze', '/Apparel4U/image/user/user-07.jpeg'),
('CUS-008', 'Hafiz', 'Bin Ali', '2003-09-06', 'F', 'hafizbin-ali638@gmail.com', '010-37417131', '$2y$10$dgDVqbFxUSIcAAqIkOZ2WurtEtxXkw2tD9qrn8N9wf1MkVl008f.W', 'Active', 'Diamond', ''),
('CUS-009', 'Wei Ming', 'Wong', '1994-12-15', 'F', 'weimingwong982@gmail.com', '016-2538525', '$2y$10$ufLqZJYQDF0tZjc2Zt6hTOABsMO3jzCqZ8kJZ2wGT4eBiO.H.pI7W', 'Active', 'Diamond', '/Apparel4U/image/user/user-09.jpeg'),
('CUS-010', 'Rashid', 'Bin Hassan', '1991-06-23', 'F', 'rashidbin-hassan315@gmail.com', '016-5367995', '$2y$10$tmLwwTJLsgmwfpNEFxXAHO86qwgJG7Uek3d6J4T9RQ2Ejk4wJhEv6', 'Active', 'Diamond', '/Apparel4U/image/user/user-10.jpeg'),
('CUS-011', 'Kumar', 'Singh', '1995-12-08', 'F', 'kumarsingh367@gmail.com', '018-2241733', '$2y$10$CFi3x7tX4WU2O7o21Deem.r1YWKjceek/onXV4vp6yHw8KPtz0e.a', 'Active', 'Gold', ''),
('CUS-012', 'Zhi Hao', 'Chong', '1987-05-16', 'F', 'zhihaochong296@gmail.com', '010-8256550', '$2y$10$.EHkC58ZxltPiVGHV9zFM./IRBnUFEJpyTM/JmmugYPJHUt8cHU/S', 'Active', 'Gold', ''),
('CUS-013', 'Lakshmi', 'Menon', '2008-05-11', 'F', 'lakshmimenon799@gmail.com', '011-42828926', '$2y$10$k8JsmPDY.EIIiCu.LwiLXuZMCf/TlpIyo3blpDIdHElMZajcMEKGe', 'Active', 'Gold', '/Apparel4U/image/user/user-13.jpeg'),
('CUS-014', 'Anita', 'Menon', '2007-07-12', 'F', 'anitamenon783@gmail.com', '012-69019347', '$2y$10$0No29sN0OxRDebD.MKn/vO3PTewiXQOsvWhA7kMxQNG70Qt/W0N22', 'Active', 'Bronze', ''),
('CUS-015', 'Xin Yi', 'Ong', '2003-10-21', 'M', 'xinyiong734@gmail.com', '010-6913248', '$2y$10$bjeWSt3PO.jmVQnsavMeY.G0.L2S3hJlWsrMrBK6Zd42iFbiV2BB.', 'Active', 'Gold', '/Apparel4U/image/user/user-15.jpeg'),
('CUS-016', 'Nur', 'Binti Ali', '2002-06-15', 'F', 'nurbinti-ali28@gmail.com', '017-4343555', '$2y$10$LdNwKjvzix4pJaDU8/AjmeFND5MPdHAcnaJAgrOI0h6G/P6AlAEFe', 'Active', 'Diamond', '/Apparel4U/image/user/user-16.jpeg'),
('CUS-017', 'Devi', 'Nair', '1998-07-25', 'M', 'devinair776@gmail.com', '010-65793685', '$2y$10$BtFnNsLaWTiMK7Wkt95VZ.60cXI9.fQ2EaRVqlz7ys5MuPeSgTnsW', 'Active', 'Diamond', '/Apparel4U/image/user/user-17.jpeg'),
('CUS-018', 'Lakshmi', 'Arumugam', '2004-08-11', 'M', 'lakshmiarumugam798@gmail.com', '012-04559838', '$2y$10$jpQUa0QiSmw7aM1bJQ7WdeMpL4lpm1Xv2FT0Syinls0MGgxMdm1ke', 'Inactive', 'Gold', '/Apparel4U/image/user/user-18.jpeg'),
('CUS-019', 'Zhi Hao', 'Koh', '2010-11-17', 'M', 'zhihaokoh911@gmail.com', '012-01301521', '$2y$10$PL1ICibY/VsEOniULTB04eklJUrlSRHEO5iuOckmr3wf2aITNE.xC', 'Active', 'Bronze', '/Apparel4U/image/user/user-19.jpeg'),
('CUS-020', 'Aminah', 'Bin Ali', '2012-06-21', 'F', 'aminahbin-ali756@gmail.com', '016-1560231', '$2y$10$798gIdgTI9V4HGxU8daAkeI9olRtrAEPSlMNCQhgllbkZPYvBVtbi', 'Active', 'Gold', '/Apparel4U/image/user/user-20.jpeg'),
('CUS-021', 'Devi', 'Singh', '2005-01-17', 'M', 'devisingh771@gmail.com', '017-7870705', '$2y$10$IySOU1XK8hwgc6tCgZICp.Wv.0UM7vp/v0286hwHaJ8R0.3AvNHfG', 'Active', 'Bronze', '/Apparel4U/image/user/user-21.jpeg'),
('CUS-022', 'Siti', 'Bin Hassan', '2011-07-02', 'M', 'sitibin-hassan87@gmail.com', '017-68652826', '$2y$10$LavI5DilVIHbskXFC/cQMeOQhogYte9f52RrgL6ATTImJCqyeFrj6', 'Active', 'Diamond', '/Apparel4U/image/user/user-22.jpeg'),
('CUS-023', 'Kumar', 'Raj', '2008-02-22', 'M', 'kumarraj311@gmail.com', '014-9274610', '$2y$10$IjRVjG8Zm3vH1Yz96jxwKeqTLbCQDFjW4yJAMDzznvmdq1V0R3hFe', 'Active', 'Bronze', '/Apparel4U/image/user/user-23.jpeg'),
('CUS-024', 'Rosmah', 'Bin Hassan', '1999-05-26', 'M', 'rosmahbin-hassan57@gmail.com', '016-6967107', '$2y$10$k3FjcKOgpKKEAH32dEwMeelncOGDNnHH2/eknAYtmoF/NRFGn.BH.', 'Active', 'Gold', ''),
('CUS-025', 'Jun Wei', 'Goh', '1985-07-12', 'M', 'junweigoh456@gmail.com', '012-41335145', '$2y$10$fQZM848B7roMLNc8bp6uo.iVweVsHJ9D6WWmvbpdPYFrVrYsrvlJS', 'Active', 'Bronze', '/Apparel4U/image/user/user-25.jpeg');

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
('CUS-025', 'A0025', 1);

-- --------------------------------------------------------

--
-- Table structure for table `customer_verifications`
--

CREATE TABLE `customer_verifications` (
  `customer_id` varchar(10) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `verified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_voucher`
--

CREATE TABLE `customer_voucher` (
  `voucher_id` int(11) NOT NULL,
  `customer_id` varchar(7) NOT NULL,
  `is_use` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_voucher`
--

INSERT INTO `customer_voucher` (`voucher_id`, `customer_id`, `is_use`) VALUES
(1, 'CUS-003', 0),
(1, 'CUS-005', 0),
(1, 'CUS-007', 0),
(1, 'CUS-014', 0),
(1, 'CUS-019', 0),
(1, 'CUS-021', 0),
(1, 'CUS-023', 0),
(1, 'CUS-025', 0),
(3, 'CUS-002', 0),
(3, 'CUS-004', 0),
(3, 'CUS-011', 0),
(3, 'CUS-012', 0),
(3, 'CUS-013', 0),
(3, 'CUS-015', 0),
(3, 'CUS-018', 0),
(3, 'CUS-020', 0),
(3, 'CUS-024', 0),
(4, 'CUS-001', 0),
(4, 'CUS-006', 0),
(4, 'CUS-008', 0),
(4, 'CUS-009', 0),
(4, 'CUS-010', 0),
(4, 'CUS-016', 0),
(4, 'CUS-017', 0),
(4, 'CUS-022', 0),
(6, 'CUS-002', 0),
(6, 'CUS-004', 0),
(6, 'CUS-011', 0),
(6, 'CUS-012', 0),
(6, 'CUS-013', 0),
(6, 'CUS-015', 0),
(6, 'CUS-018', 0),
(6, 'CUS-020', 0),
(6, 'CUS-024', 0),
(7, 'CUS-001', 0),
(7, 'CUS-006', 0),
(7, 'CUS-008', 0),
(7, 'CUS-009', 0),
(7, 'CUS-010', 0),
(7, 'CUS-016', 0),
(7, 'CUS-017', 0),
(7, 'CUS-022', 0);

-- --------------------------------------------------------

--
-- Table structure for table `delivery`
--

CREATE TABLE `delivery` (
  `delivery_id` varchar(7) NOT NULL,
  `delivery_date` date NOT NULL,
  `status` enum('Preparing','Shipping','Completed','Cancelled') NOT NULL,
  `admin_id` varchar(7) NOT NULL,
  `order_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery`
--

INSERT INTO `delivery` (`delivery_id`, `delivery_date`, `status`, `admin_id`, `order_id`) VALUES
('DEL-001', '2025-11-19', 'Completed', 'ADMN-01', 'ORD-001'),
('DEL-002', '2025-11-19', 'Completed', 'ADMN-01', 'ORD-002'),
('DEL-003', '2025-11-25', 'Completed', 'ADMN-02', 'ORD-003'),
('DEL-004', '2025-11-27', 'Completed', 'ADMN-01', 'ORD-004'),
('DEL-005', '2025-11-26', 'Completed', 'ADMN-02', 'ORD-005'),
('DEL-006', '2025-11-26', 'Completed', 'ADMN-02', 'ORD-006'),
('DEL-007', '2025-11-27', 'Completed', 'ADMN-01', 'ORD-007'),
('DEL-008', '2025-12-01', 'Completed', 'ADMN-01', 'ORD-008'),
('DEL-009', '2025-12-03', 'Completed', 'ADMN-02', 'ORD-009'),
('DEL-010', '2025-12-05', 'Completed', 'ADMN-02', 'ORD-010'),
('DEL-011', '2025-12-09', 'Completed', 'ADMN-01', 'ORD-011'),
('DEL-012', '2025-12-14', 'Completed', 'ADMN-01', 'ORD-012'),
('DEL-013', '2025-12-18', 'Cancelled', 'ADMN-02', 'ORD-013');

-- --------------------------------------------------------

--
-- Table structure for table `e_invoice`
--

CREATE TABLE `e_invoice` (
  `invoice_id` varchar(7) NOT NULL,
  `balance` double(6,2) NOT NULL,
  `payment_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `e_invoice`
--

INSERT INTO `e_invoice` (`invoice_id`, `balance`, `payment_id`) VALUES
('INV-001', 96.48, 'PAY-001'),
('INV-002', 65.00, 'PAY-002'),
('INV-003', 93.00, 'PAY-003'),
('INV-004', 15.00, 'PAY-004'),
('INV-005', 40.00, 'PAY-005'),
('INV-006', 56.00, 'PAY-006'),
('INV-007', 32.00, 'PAY-007'),
('INV-008', 85.00, 'PAY-008'),
('INV-009', 45.00, 'PAY-009'),
('INV-010', 52.00, 'PAY-010'),
('INV-011', 75.00, 'PAY-011'),
('INV-012', 44.00, 'PAY-012'),
('INV-013', 35.00, 'PAY-013');

-- --------------------------------------------------------

--
-- Table structure for table `image`
--

CREATE TABLE `image` (
  `image_id` varchar(7) NOT NULL,
  `image_url` varchar(150) NOT NULL,
  `alt_text` varchar(100) NOT NULL,
  `product_id` varchar(7) NOT NULL,
  `color_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `image`
--

INSERT INTO `image` (`image_id`, `image_url`, `alt_text`, `product_id`, `color_id`) VALUES
('IMG-001', '/Apparel4U/image/product/summer-floral-dress-yellow-front.png', 'Summer Floral Dress in Yellow and White', 'PDT-001', 'COL-015'),
('IMG-002', '/Apparel4U/image/product/summer-floral-dress-yellow-back.png', 'Summer Floral Dress in Yellow and White', 'PDT-001', 'COL-015'),
('IMG-003', '/Apparel4U/image/product/summer-floral-dress-yellow-collar.png', 'Summer Floral Dress in Yellow and White', 'PDT-001', 'COL-015'),
('IMG-004', '/Apparel4U/image/product/summer-floral-dress-blue-front.png', 'Summer Floral Dress in Blue and White', 'PDT-001', 'COL-004'),
('IMG-005', '/Apparel4U/image/product/summer-floral-dress-blue-back.png', 'Summer Floral Dress in Blue and White', 'PDT-001', 'COL-004'),
('IMG-006', '/Apparel4U/image/product/summer-floral-dress-blue-collar.png', 'Summer Floral Dress in Blue and White', 'PDT-001', 'COL-004'),
('IMG-007', '/Apparel4U/image/product/summer-floral-dress-pink-front.png', 'Summer Floral Dress in Pink and White', 'PDT-001', 'COL-008'),
('IMG-008', '/Apparel4U/image/product/summer-floral-dress-pink-back.png', 'Summer Floral Dress in Pink and White', 'PDT-001', 'COL-008'),
('IMG-009', '/Apparel4U/image/product/summer-floral-dress-pink-collar.png', 'Summer Floral Dress in Pink and White', 'PDT-001', 'COL-008'),
('IMG-010', '/Apparel4U/image/product/classic-white-crew-white-front.png', 'Classic White Crew Neck T-Shirt', 'PDT-002', 'COL-009'),
('IMG-011', '/Apparel4U/image/product/classic-white-crew-white-back.png', 'Classic White Crew Neck T-Shirt', 'PDT-002', 'COL-009'),
('IMG-012', '/Apparel4U/image/product/classic-white-crew-black-front.png', 'Classic White Crew Neck in Black', 'PDT-002', 'COL-003'),
('IMG-013', '/Apparel4U/image/product/classic-white-crew-black-back.png', 'Classic White Crew Neck in Black', 'PDT-002', 'COL-003'),
('IMG-014', '/Apparel4U/image/product/vintage-denim-jacket-blue-front.png', 'Vintage Denim Jacket in Blue Wash', 'PDT-003', 'COL-004'),
('IMG-015', '/Apparel4U/image/product/vintage-denim-jacket-blue-back.png', 'Vintage Denim Jacket in Blue Wash', 'PDT-003', 'COL-004'),
('IMG-016', '/Apparel4U/image/product/vintage-denim-jacket-black-front.png', 'Vintage Denim Jacket in Black Wash', 'PDT-003', 'COL-003'),
('IMG-017', '/Apparel4U/image/product/vintage-denim-jacket-black-back.png', 'Vintage Denim Jacket in Black Wash', 'PDT-003', 'COL-003'),
('IMG-018', '/Apparel4U/image/product/silk-button-blouse-brown-front.png', 'Silk Button Blouse in Brown', 'PDT-004', 'COL-012'),
('IMG-019', '/Apparel4U/image/product/silk-button-blouse-brown-back.png', 'Silk Button Blouse in Brown', 'PDT-004', 'COL-012'),
('IMG-020', '/Apparel4U/image/product/silk-button-blouse-burgundy-front.png', 'Silk Button Blouse in Burgundy', 'PDT-004', 'COL-002'),
('IMG-021', '/Apparel4U/image/product/silk-button-blouse-burgundy-back.png', 'Silk Button Blouse in Burgundy', 'PDT-004', 'COL-002'),
('IMG-022', '/Apparel4U/image/product/urban-graphic-hoodie-black-front.png', 'Urban Graphic Hoodie in Black', 'PDT-005', 'COL-003'),
('IMG-023', '/Apparel4U/image/product/urban-graphic-hoodie-black-back.png', 'Urban Graphic Hoodie in Black', 'PDT-005', 'COL-003'),
('IMG-024', '/Apparel4U/image/product/urban-graphic-hoodie-grey-front.png', 'Urban Graphic Hoodie in Grey', 'PDT-005', 'COL-016'),
('IMG-025', '/Apparel4U/image/product/urban-graphic-hoodie-grey-back.png', 'Urban Graphic Hoodie in Grey', 'PDT-005', 'COL-016'),
('IMG-026', '/Apparel4U/image/product/urban-graphic-hoodie-white-front.png', 'Urban Graphic Hoodie in White', 'PDT-005', 'COL-009'),
('IMG-027', '/Apparel4U/image/product/urban-graphic-hoodie-white-back.png', 'Urban Graphic Hoodie in White', 'PDT-005', 'COL-009'),
('IMG-028', '/Apparel4U/image/product/linen-resort-shirt-green-front.png', 'Linen Resort Shirt in Green', 'PDT-006', 'COL-013'),
('IMG-029', '/Apparel4U/image/product/linen-resort-shirt-green-back.png', 'Linen Resort Shirt in Green', 'PDT-006', 'COL-013'),
('IMG-030', '/Apparel4U/image/product/linen-resort-shirt-black-front.png', 'Linen Resort Shirt in Black', 'PDT-006', 'COL-003'),
('IMG-031', '/Apparel4U/image/product/linen-resort-shirt-black-back.png', 'Linen Resort Shirt in Black', 'PDT-006', 'COL-003'),
('IMG-032', '/Apparel4U/image/product/linen-resort-shirt-white-front.png', 'Linen Resort Shirt in White', 'PDT-006', 'COL-009'),
('IMG-033', '/Apparel4U/image/product/linen-resort-shirt-white-back.png', 'Linen Resort Shirt in White', 'PDT-006', 'COL-009'),
('IMG-034', '/Apparel4U/image/product/long-sleeve-crop-maroon-front.png', 'Long Sleeve Crop Top in Maroon', 'PDT-007', 'COL-014'),
('IMG-035', '/Apparel4U/image/product/long-sleeve-crop-maroon-back.png', 'Long Sleeve Crop Top in Maroon', 'PDT-007', 'COL-014'),
('IMG-036', '/Apparel4U/image/product/slim-fit-chinos-black-front.png', 'Slim Fit Chinos in Black', 'PDT-008', 'COL-003'),
('IMG-037', '/Apparel4U/image/product/slim-fit-chinos-black-back.png', 'Slim Fit Chinos in Black', 'PDT-008', 'COL-003'),
('IMG-038', '/Apparel4U/image/product/slim-fit-chinos-grey-front.png', 'Slim Fit Chinos in Grey', 'PDT-008', 'COL-016'),
('IMG-039', '/Apparel4U/image/product/slim-fit-chinos-grey-back.png', 'Slim Fit Chinos in Grey', 'PDT-008', 'COL-016'),
('IMG-040', '/Apparel4U/image/product/slim-fit-chinos-blue-front.png', 'Slim Fit Chinos in Blue', 'PDT-008', 'COL-004'),
('IMG-041', '/Apparel4U/image/product/slim-fit-chinos-blue-back.png', 'Slim Fit Chinos in Blue', 'PDT-008', 'COL-004'),
('IMG-042', '/Apparel4U/image/product/distressed-shorts-dark-blue-front.png', 'Distressed Denim Shorts in Dark Blue', 'PDT-009', 'COL-010'),
('IMG-043', '/Apparel4U/image/product/distressed-shorts-dark-blue-back.png', 'Distressed Denim Shorts in Dark Blue', 'PDT-009', 'COL-010'),
('IMG-044', '/Apparel4U/image/product/distressed-shorts-white-front.png', 'Distressed Denim Shorts in White', 'PDT-009', 'COL-009'),
('IMG-045', '/Apparel4U/image/product/distressed-shorts-white-back.png', 'Distressed Denim Shorts in White', 'PDT-009', 'COL-009'),
('IMG-046', '/Apparel4U/image/product/distressed-shorts-light-blue-front.png', 'Distressed Denim Shorts in Light Blue', 'PDT-009', 'COL-011'),
('IMG-047', '/Apparel4U/image/product/distressed-shorts-light-blue-back.png', 'Distressed Denim Shorts in Light Blue', 'PDT-009', 'COL-011'),
('IMG-048', '/Apparel4U/image/product/pleated-midi-skirt-white-front.png', 'Pleated Midi Skirt in White', 'PDT-010', 'COL-009'),
('IMG-049', '/Apparel4U/image/product/pleated-midi-skirt-white-back.png', 'Pleated Midi Skirt in White', 'PDT-010', 'COL-009'),
('IMG-050', '/Apparel4U/image/product/pleated-midi-skirt-burgundy-front.png', 'Pleated Midi Skirt in Burgundy', 'PDT-010', 'COL-002'),
('IMG-051', '/Apparel4U/image/product/pleated-midi-skirt-burgundy-back.png', 'Pleated Midi Skirt in Burgundy', 'PDT-010', 'COL-002'),
('IMG-052', '/Apparel4U/image/product/pleated-midi-skirt-navy-front.png', 'Pleated Midi Skirt in Navy Blue', 'PDT-010', 'COL-005'),
('IMG-053', '/Apparel4U/image/product/pleated-midi-skirt-navy-back.png', 'Pleated Midi Skirt in Navy Blue', 'PDT-010', 'COL-005'),
('IMG-054', '/Apparel4U/image/product/evening-classy-maxi-brown-front.png', 'Evening Classy Maxi Dress in Brown', 'PDT-011', 'COL-012'),
('IMG-055', '/Apparel4U/image/product/evening-classy-maxi-brown-back.png', 'Evening Classy Maxi Dress in Brown', 'PDT-011', 'COL-012'),
('IMG-056', '/Apparel4U/image/product/evening-classy-maxi-black-front.png', 'Evening Classy Maxi Dress in Black', 'PDT-011', 'COL-003'),
('IMG-057', '/Apparel4U/image/product/evening-classy-maxi-black-back.png', 'Evening Classy Maxi Dress in Black', 'PDT-011', 'COL-003'),
('IMG-058', '/Apparel4U/image/product/casual-wrap-dress-black-blue-front.png', 'Casual Wrap Dress in Black and Blue', 'PDT-012', 'COL-004'),
('IMG-059', '/Apparel4U/image/product/casual-wrap-dress-black-blue-back.png', 'Casual Wrap Dress in Black and Blue', 'PDT-012', 'COL-004'),
('IMG-060', '/Apparel4U/image/product/casual-wrap-dress-red-pink-front.png', 'Casual Wrap Dress in Red and Pink', 'PDT-012', 'COL-008'),
('IMG-061', '/Apparel4U/image/product/casual-wrap-dress-red-pink-back.png', 'Casual Wrap Dress in Red and Pink', 'PDT-012', 'COL-008'),
('IMG-062', '/Apparel4U/image/product/casual-wrap-dress-navy-gold-front.png', 'Casual Wrap Dress in Navy and Gold', 'PDT-012', 'COL-007'),
('IMG-063', '/Apparel4U/image/product/casual-wrap-dress-navy-gold-back.png', 'Casual Wrap Dress in Navy and Gold', 'PDT-012', 'COL-007'),
('IMG-064', '/Apparel4U/image/product/utility-denim-romper-blue-front.png', 'Utility Denim Romper in Dark Blue', 'PDT-013', 'COL-010'),
('IMG-065', '/Apparel4U/image/product/utility-denim-romper-blue-back.png', 'Utility Denim Romper in Dark Blue', 'PDT-013', 'COL-010'),
('IMG-066', '/Apparel4U/image/product/baby-bear-romper-burgundy-front.png', 'Baby Bear Embroidery Romper in Burgundy', 'PDT-014', 'COL-002'),
('IMG-067', '/Apparel4U/image/product/baby-bear-romper-burgundy-back.png', 'Baby Bear Embroidery Romper in Burgundy', 'PDT-014', 'COL-002'),
('IMG-068', '/Apparel4U/image/product/baby-bear-romper-burgundy-button.png', 'Baby Bear Embroidery Romper in Burgundy', 'PDT-014', 'COL-002'),
('IMG-069', '/Apparel4U/image/product/baby-bear-romper-beige-front.png', 'Baby Bear Embroidery Romper in Beige', 'PDT-014', 'COL-001'),
('IMG-070', '/Apparel4U/image/product/baby-bear-romper-beige-back.png', 'Baby Bear Embroidery Romper in Beige', 'PDT-014', 'COL-001'),
('IMG-071', '/Apparel4U/image/product/baby-bear-romper-beige-button.png', 'Baby Bear Embroidery Romper in Beige', 'PDT-014', 'COL-001'),
('IMG-072', '/Apparel4U/image/product/round-neck-dress-pink-front.png', 'Round Neck Long Sleeve Dress in Pink', 'PDT-015', 'COL-008'),
('IMG-073', '/Apparel4U/image/product/round-neck-dress-pink-back.png', 'Round Neck Long Sleeve Dress in Pink', 'PDT-015', 'COL-008'),
('IMG-074', '/Apparel4U/image/product/round-neck-dress-red-front.png', 'Round Neck Long Sleeve Dress in Red', 'PDT-015', 'COL-007'),
('IMG-075', '/Apparel4U/image/product/round-neck-dress-red-back.png', 'Round Neck Long Sleeve Dress in Red', 'PDT-015', 'COL-007'),
('IMG-076', '/Apparel4U/image/product/classic-wool-fedora-burgundy.png', 'Classic Wool Fedora in Burgundy', 'PDT-016', 'COL-002'),
('IMG-077', '/Apparel4U/image/product/classic-wool-fedora-black.png', 'Classic Wool Fedora in Black', 'PDT-016', 'COL-003'),
('IMG-078', '/Apparel4U/image/product/classic-wool-fedora-beige.png', 'Classic Wool Fedora in Beige', 'PDT-016', 'COL-001'),
('IMG-079', '/Apparel4U/image/product/reversible-bear-hat-black.png', 'Reversible Bear Wool Hat in Black', 'PDT-017', 'COL-003'),
('IMG-080', '/Apparel4U/image/product/reversible-bear-hat-brown.png', 'Reversible Bear Wool Hat in Brown', 'PDT-017', 'COL-012'),
('IMG-081', '/Apparel4U/image/product/reversible-bear-hat-beige.png', 'Reversible Bear Wool Hat in Beige', 'PDT-017', 'COL-001'),
('IMG-082', '/Apparel4U/image/product/oversized-knit-cardigan-brown-front.png', 'Oversized Knit Cardigan in Brown Front View', 'PDT-018', 'COL-012'),
('IMG-083', '/Apparel4U/image/product/oversized-knit-cardigan-brown-back.png', 'Oversized Knit Cardigan in Brown Back View', 'PDT-018', 'COL-012'),
('IMG-084', '/Apparel4U/image/product/oversized-knit-cardigan-navy-front.png', 'Oversized Knit Cardigan in Navy Front View', 'PDT-018', 'COL-005'),
('IMG-085', '/Apparel4U/image/product/oversized-knit-cardigan-navy-back.png', 'Oversized Knit Cardigan in Navy Back View', 'PDT-018', 'COL-005'),
('IMG-086', '/Apparel4U/image/product/classic-pique-polo-black-front.png', 'Classic Pique Polo in Black Front View', 'PDT-019', 'COL-003'),
('IMG-087', '/Apparel4U/image/product/classic-pique-polo-black-back.png', 'Classic Pique Polo in Black Back View', 'PDT-019', 'COL-003'),
('IMG-088', '/Apparel4U/image/product/classic-pique-polo-burgundy-front.png', 'Classic Pique Polo in Burgundy Front View', 'PDT-019', 'COL-002'),
('IMG-089', '/Apparel4U/image/product/classic-pique-polo-burgundy-back.png', 'Classic Pique Polo in Burgundy Back View', 'PDT-019', 'COL-002'),
('IMG-090', '/Apparel4U/image/product/soft-cotton-leggings-black-front.png', 'Soft Cotton Leggings in Black Front View', 'PDT-020', 'COL-003'),
('IMG-091', '/Apparel4U/image/product/soft-cotton-leggings-black-back.png', 'Soft Cotton Leggings in Black Back View', 'PDT-020', 'COL-003'),
('IMG-092', '/Apparel4U/image/product/soft-cotton-leggings-pink-front.png', 'Soft Cotton Leggings in Pink Front View', 'PDT-020', 'COL-008'),
('IMG-093', '/Apparel4U/image/product/soft-cotton-leggings-pink-back.png', 'Soft Cotton Leggings in Pink Back View', 'PDT-020', 'COL-008'),
('IMG-094', '/Apparel4U/image/product/dino-graphic-tee-green-front.png', 'Dino Graphic Tee in Green Front View', 'PDT-021', 'COL-013'),
('IMG-095', '/Apparel4U/image/product/dino-graphic-tee-green-back.png', 'Dino Graphic Tee in Green Back View', 'PDT-021', 'COL-013'),
('IMG-096', '/Apparel4U/image/product/denim-pinafore-dress-navy-front.png', 'Denim Pinafore Dress in Navy Front View', 'PDT-022', 'COL-005'),
('IMG-097', '/Apparel4U/image/product/denim-pinafore-dress-navy-back.png', 'Denim Pinafore Dress in Navy Back View', 'PDT-022', 'COL-005');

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

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`order_id`, `date_time`, `total_qty`, `total_amount`, `cart_id`) VALUES
('ORD-001', '2025-11-15 18:57:03', 3, 96.48, 'CRT-001'),
('ORD-002', '2025-11-15 19:02:47', 1, 65.00, 'CRT-002'),
('ORD-003', '2025-11-21 11:21:00', 2, 93.00, 'CRT-004'),
('ORD-004', '2025-11-22 09:38:10', 1, 15.00, 'CRT-006'),
('ORD-005', '2025-11-22 12:34:00', 1, 40.00, 'CRT-007'),
('ORD-006', '2025-11-23 13:14:34', 2, 56.00, 'CRT-008'),
('ORD-007', '2025-11-24 10:19:53', 1, 32.00, 'CRT-009'),
('ORD-008', '2025-11-27 15:55:23', 1, 85.00, 'CRT-010'),
('ORD-009', '2025-11-29 08:23:44', 1, 45.00, 'CRT-011'),
('ORD-010', '2025-11-30 20:17:12', 1, 52.00, 'CRT-012'),
('ORD-011', '2025-12-03 18:37:23', 3, 75.00, 'CRT-013'),
('ORD-012', '2025-12-10 22:18:19', 1, 44.00, 'CRT-014'),
('ORD-013', '2025-12-14 15:23:37', 1, 35.00, 'CRT-015');

-- --------------------------------------------------------

--
-- Table structure for table `order_item`
--

CREATE TABLE `order_item` (
  `order_id` varchar(7) NOT NULL,
  `product_id` varchar(7) NOT NULL,
  `order_qty` int(3) NOT NULL,
  `variant_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_item`
--

INSERT INTO `order_item` (`order_id`, `product_id`, `order_qty`, `variant_id`) VALUES
('ORD-001', 'PDT-001', 1, 'VAR-011'),
('ORD-001', 'PDT-002', 2, 'VAR-023'),
('ORD-002', 'PDT-003', 1, 'VAR-029'),
('ORD-003', 'PDT-005', 1, 'VAR-039'),
('ORD-003', 'PDT-006', 1, 'VAR-050'),
('ORD-004', 'PDT-007', 1, 'VAR-053'),
('ORD-005', 'PDT-008', 1, 'VAR-058'),
('ORD-006', 'PDT-009', 2, 'VAR-067'),
('ORD-007', 'PDT-010', 1, 'VAR-072'),
('ORD-008', 'PDT-011', 1, 'VAR-075'),
('ORD-009', 'PDT-012', 1, 'VAR-083'),
('ORD-010', 'PDT-013', 1, 'VAR-091'),
('ORD-011', 'PDT-014', 3, 'VAR-095'),
('ORD-012', 'PDT-015', 1, 'VAR-100'),
('ORD-013', 'PDT-016', 1, 'VAR-102');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(50) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `user_type` enum('admin','customer') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` varchar(7) NOT NULL,
  `method` varchar(18) NOT NULL,
  `status` enum('Successful','Unsuccessful') NOT NULL,
  `order_id` varchar(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `method`, `status`, `order_id`) VALUES
('PAY-001', 'Credit Card', 'Successful', 'ORD-001'),
('PAY-002', 'TNG E-Wallet', 'Successful', 'ORD-002'),
('PAY-003', 'FPX', 'Successful', 'ORD-003'),
('PAY-004', 'Credit Card', 'Successful', 'ORD-004'),
('PAY-005', 'TNG E-Wallet', 'Successful', 'ORD-005'),
('PAY-006', 'Credit Card', 'Successful', 'ORD-006'),
('PAY-007', 'FPX', 'Successful', 'ORD-007'),
('PAY-008', 'TNG E-Wallet', 'Successful', 'ORD-008'),
('PAY-009', 'Credit Card', 'Successful', 'ORD-009'),
('PAY-010', 'FPX', 'Successful', 'ORD-010'),
('PAY-011', 'TNG E-Wallet', 'Successful', 'ORD-011'),
('PAY-012', 'Credit Card', 'Successful', 'ORD-012'),
('PAY-013', 'FPX', 'Unsuccessful', 'ORD-013');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` varchar(7) NOT NULL,
  `name` varchar(50) NOT NULL,
  `product_code` varchar(5) NOT NULL,
  `description` varchar(1000) NOT NULL,
  `price` double(6,2) NOT NULL,
  `audience_type` enum('Male','Female','Kids','Baby') NOT NULL,
  `category` enum('Upperwear','Bottomwear','Dress','Romper','Hat') NOT NULL,
  `date_created` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_id`, `name`, `product_code`, `description`, `price`, `audience_type`, `category`, `date_created`) VALUES
('PDT-001', 'Summer Floral Dress', 'SFM', 'Stay cool and stylish with our Summer Floral Cotton Dress, made from soft, breathable cotton for warm days. Its vibrant floral print, gentle waistline, and flowy skirt create a flattering, feminine look. Perfect for picnics, strolls, or casual outings, this easy-to-wear dress is a light, comfortable seasonal essential.', 56.50, 'Female', 'Dress', '2025-01-30'),
('PDT-002', 'Classic White Crew Neck', 'CWC', 'Essential white t-shirt made from premium organic cotton. Features a durable ribbed neckline and a relaxed fit suitable for everyday wear. A wardrobe staple that pairs with everything.', 19.99, 'Female', 'Upperwear', '2025-01-30'),
('PDT-003', 'Vintage Denim Jacket', 'VDJ', 'Rugged denim jacket with a vintage wash finish. Includes copper buttons and double chest pockets. Designed to layer perfectly over hoodies or tees for a timeless look.', 65.00, 'Male', 'Upperwear', '2025-01-30'),
('PDT-004', 'Silk Button Blouse', 'SBB', 'Elegant silk blouse with a smooth finish and pearl buttons. Perfect for office wear or formal dinners. Lightweight and breathable fabric ensures comfort all day.', 45.50, 'Female', 'Upperwear', '2025-01-30'),
('PDT-005', 'Urban Graphic Hoodie', 'UGH', 'Streetwear inspired hoodie featuring bold back graphics and a kangaroo pocket. Made from heavy fleece blend to keep you warm during chilly evenings.', 55.00, 'Male', 'Upperwear', '2025-01-30'),
('PDT-006', 'Linen Resort Shirt', 'LRS', 'Breathable linen shirt with a camp collar. Ideal for tropical vacations or summer parties. The relaxed fit allows for maximum airflow.', 38.00, 'Male', 'Upperwear', '2025-01-30'),
('PDT-007', 'Long Sleeve Crop Top', 'LSCT', 'Stretch-fit ribbed crop top with a scoop neckline. Great for layering or athletic activities. The fabric wicks moisture and moves with you.', 15.00, 'Female', 'Upperwear', '2025-01-30'),
('PDT-008', 'Slim Fit Chinos', 'SFC', 'Tailored chino trousers offering a sleek silhouette without sacrificing comfort. Made with elastane for stretch. Ideal for smart-casual office environments.', 40.00, 'Male', 'Bottomwear', '2025-01-30'),
('PDT-009', 'Distressed Denim Shorts', 'DDS', 'Casual denim shorts with frayed hems and distressed detailing. Classic 5-pocket styling. Perfect for beach days and summer festivals.', 28.00, 'Female', 'Bottomwear', '2025-01-30'),
('PDT-010', 'Pleated Midi Skirt', 'PMS', 'Flowy midi skirt with permanent pleats. Features an elastic waistband for comfort. Elegant enough for work but casual enough for weekend brunches.', 32.00, 'Female', 'Bottomwear', '2025-01-30'),
('PDT-011', 'Evening Classy Maxi', 'ECM', 'Luxurious velvet maxi dress with a side slit. Soft to the touch and drapes beautifully for formal occasions.', 85.00, 'Female', 'Dress', '2025-01-30'),
('PDT-012', 'Casual Wrap Dress', 'CWD', 'Flattering wrap dress with a floral print and tie-waist. Long flutter sleeves make it perfect for spring afternoons.', 45.00, 'Female', 'Dress', '2025-01-30'),
('PDT-013', 'Utility Denim Romper', 'UDR', 'Short sleeve denim romper with a belted waist and button-down front. Durable yet stylish, suitable for casual day trips.', 52.00, 'Female', 'Romper', '2025-01-30'),
('PDT-014', 'Baby Bear Embroidery Pocket', 'BBEP', 'This cozy Romper offers a relaxed fit and features a unique baby bear embroidery on the chest pocket. Easy button closures and soft breathable fabric make it an essential, cute outfit.', 25.00, 'Baby', 'Romper', '2025-01-30'),
('PDT-015', 'Round Neck Long Sleeve', 'RNLS', 'Keep your baby cozy in this Round Neck Long Sleeve Dress. Crafted from soft, breathable fabric gentle on delicate skin. Features a relaxed fit for easy movement and changing. Perfect for cooler days.', 44.00, 'Baby', 'Dress', '2025-01-30'),
('PDT-016', 'Classic Wool Fedora', 'CWF', 'Timeless structured fedora made from wool felt. Adds a sharp, polished touch to any autumn or winter outfit.', 35.00, 'Female', 'Hat', '2025-01-30'),
('PDT-017', 'Reversible Bear Wool Hat', 'RBW', 'Keep your baby warm with this Reversible Bear Wool Hat. Made from soft, cozy wool with adorable bear ears. The reversible design offers two cute looks in one. Gentle on skin and perfect for chilly outdoor adventures.', 20.00, 'Baby', 'Hat', '2025-01-30'),
('PDT-018', 'Oversized Knit Cardigan', 'OKC', 'Wrap yourself in comfort with our Oversized Knit Cardigan. Made from a soft wool blend, it features dropped shoulders and large buttons for a relaxed, cozy look. Perfect for layering over tees or dresses on cooler days.', 48.00, 'Female', 'Upperwear', '2025-01-30'),
('PDT-019', 'Classic Pique Polo', 'CPP', 'Upgrade your casual wardrobe with this Classic Pique Polo. Crafted from breathable cotton mesh, it features a structured collar and a regular fit. Versatile enough for the golf course or weekend brunch.', 24.50, 'Male', 'Upperwear', '2025-01-30'),
('PDT-020', 'Soft Cotton Leggings', 'SCL', 'Keep your little one comfortable in these Soft Cotton Leggings. Featuring a gentle elastic waistband and stretchy fabric that moves with your baby. Ideal for crawling, playing, or napping.', 12.00, 'Baby', 'Bottomwear', '2025-01-30'),
('PDT-021', 'Dino Graphic Tee', 'DGT', 'Spark imagination with our Dino Graphic Tee. Made from durable, soft cotton that withstands rough play. Features a fun, colorful dinosaur print that kids will love wearing to school or the park.', 18.00, 'Kids', 'Upperwear', '2025-01-30'),
('PDT-022', 'Denim Pinafore Dress', 'DPD', 'Adorable Denim Pinafore Dress with adjustable straps and metal buckles. Designed for durability and style, it pairs perfectly with a long-sleeve tee or sweater. Features front pockets for storing little treasures.', 30.00, 'Kids', 'Dress', '2025-01-30');

-- --------------------------------------------------------

--
-- Table structure for table `product_color`
--

CREATE TABLE `product_color` (
  `color_id` varchar(7) NOT NULL,
  `color_name` varchar(30) NOT NULL,
  `color_code` varchar(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_color`
--

INSERT INTO `product_color` (`color_id`, `color_name`, `color_code`) VALUES
('COL-001', 'Beige', 'BEI'),
('COL-002', 'Burgundy', 'BURG'),
('COL-003', 'Black', 'BLK'),
('COL-004', 'Blue', 'BLUE'),
('COL-005', 'Navy', 'NAVY'),
('COL-006', 'Gold', 'GOLD'),
('COL-007', 'Red', 'RED'),
('COL-008', 'Pink', 'PINK'),
('COL-009', 'White', 'WHT'),
('COL-010', 'Dark Blue', 'DKBL'),
('COL-011', 'Light Blue', 'LTBL'),
('COL-012', 'Brown', 'BRN'),
('COL-013', 'Green', 'GRN'),
('COL-014', 'Maroon', 'MAR'),
('COL-015', 'Yellow', 'YEL'),
('COL-016', 'Grey', 'GRY');

-- --------------------------------------------------------

--
-- Table structure for table `product_variant`
--

CREATE TABLE `product_variant` (
  `variant_id` varchar(7) NOT NULL,
  `sku` varchar(30) NOT NULL,
  `product_qty` int(4) NOT NULL,
  `size` enum('XXS','XS','S','M','L','XL','XXL') NOT NULL,
  `product_status` enum('Active','Inactive') NOT NULL,
  `product_id` varchar(7) NOT NULL,
  `color_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_variant`
--

INSERT INTO `product_variant` (`variant_id`, `sku`, `product_qty`, `size`, `product_status`, `product_id`, `color_id`) VALUES
('VAR-001', 'SFM-BLUE-XXS', 25, 'XXS', 'Active', 'PDT-001', 'COL-004'),
('VAR-002', 'SFM-BLUE-XS', 25, 'XS', 'Inactive', 'PDT-001', 'COL-004'),
('VAR-003', 'SFM-BLUE-S', 25, 'S', 'Active', 'PDT-001', 'COL-004'),
('VAR-004', 'SFM-BLUE-M', 25, 'M', 'Active', 'PDT-001', 'COL-004'),
('VAR-005', 'SFM-BLUE-L', 25, 'L', 'Inactive', 'PDT-001', 'COL-004'),
('VAR-006', 'SFM-BLUE-XL', 25, 'XL', 'Active', 'PDT-001', 'COL-004'),
('VAR-007', 'SFM-BLUE-XXL', 25, 'XXL', 'Active', 'PDT-001', 'COL-004'),
('VAR-008', 'SFM-PINK-XXS', 25, 'XXS', 'Inactive', 'PDT-001', 'COL-008'),
('VAR-009', 'SFM-PINK-XS', 25, 'XS', 'Active', 'PDT-001', 'COL-008'),
('VAR-010', 'SFM-PINK-S', 25, 'S', 'Active', 'PDT-001', 'COL-008'),
('VAR-011', 'SFM-PINK-M', 25, 'M', 'Inactive', 'PDT-001', 'COL-008'),
('VAR-012', 'SFM-PINK-L', 25, 'L', 'Active', 'PDT-001', 'COL-008'),
('VAR-013', 'SFM-PINK-XL', 25, 'XL', 'Inactive', 'PDT-001', 'COL-008'),
('VAR-014', 'SFM-PINK-XXL', 25, 'XXL', 'Active', 'PDT-001', 'COL-008'),
('VAR-015', 'SFM-YEL-XXS', 25, 'XXS', 'Active', 'PDT-001', 'COL-015'),
('VAR-016', 'SFM-YEL-XS', 25, 'XS', 'Inactive', 'PDT-001', 'COL-015'),
('VAR-017', 'SFM-YEL-S', 25, 'S', 'Active', 'PDT-001', 'COL-015'),
('VAR-018', 'SFM-YEL-M', 25, 'M', 'Active', 'PDT-001', 'COL-015'),
('VAR-019', 'SFM-YEL-L', 25, 'L', 'Inactive', 'PDT-001', 'COL-015'),
('VAR-020', 'SFM-YEL-XL', 25, 'XL', 'Active', 'PDT-001', 'COL-015'),
('VAR-021', 'SFM-YEL-XXL', 25, 'XXL', 'Inactive', 'PDT-001', 'COL-015'),
('VAR-022', 'CWC-BLK-S', 92, 'S', 'Active', 'PDT-002', 'COL-003'),
('VAR-023', 'CWC-BLK-M', 92, 'M', 'Inactive', 'PDT-002', 'COL-003'),
('VAR-024', 'CWC-BLK-L', 92, 'L', 'Active', 'PDT-002', 'COL-003'),
('VAR-025', 'CWC-WHT-S', 92, 'S', 'Active', 'PDT-002', 'COL-009'),
('VAR-026', 'CWC-WHT-M', 91, 'M', 'Inactive', 'PDT-002', 'COL-009'),
('VAR-027', 'CWC-WHT-L', 91, 'L', 'Active', 'PDT-002', 'COL-009'),
('VAR-028', 'VDJ-BLK-S', 28, 'S', 'Active', 'PDT-003', 'COL-003'),
('VAR-029', 'VDJ-BLK-M', 28, 'M', 'Inactive', 'PDT-003', 'COL-003'),
('VAR-030', 'VDJ-BLK-L', 28, 'L', 'Active', 'PDT-003', 'COL-003'),
('VAR-031', 'VDJ-BLUE-S', 27, 'S', 'Inactive', 'PDT-003', 'COL-004'),
('VAR-032', 'VDJ-BLUE-M', 27, 'M', 'Active', 'PDT-003', 'COL-004'),
('VAR-033', 'VDJ-BLUE-L', 27, 'L', 'Active', 'PDT-003', 'COL-004'),
('VAR-034', 'SBB-BRN-S', 18, 'S', 'Inactive', 'PDT-004', 'COL-012'),
('VAR-035', 'SBB-BRN-M', 18, 'M', 'Active', 'PDT-004', 'COL-012'),
('VAR-036', 'SBB-BURG-S', 17, 'S', 'Active', 'PDT-004', 'COL-002'),
('VAR-037', 'SBB-BURG-M', 17, 'M', 'Inactive', 'PDT-004', 'COL-002'),
('VAR-038', 'UGH-BLK-L', 38, 'L', 'Active', 'PDT-005', 'COL-003'),
('VAR-039', 'UGH-BLK-XL', 38, 'XL', 'Inactive', 'PDT-005', 'COL-003'),
('VAR-040', 'UGH-GRY-L', 38, 'L', 'Active', 'PDT-005', 'COL-016'),
('VAR-041', 'UGH-GRY-XL', 37, 'XL', 'Active', 'PDT-005', 'COL-016'),
('VAR-042', 'UGH-WHT-L', 37, 'L', 'Inactive', 'PDT-005', 'COL-009'),
('VAR-043', 'UGH-WHT-XL', 37, 'XL', 'Active', 'PDT-005', 'COL-009'),
('VAR-044', 'LRS-BLK-S', 50, 'S', 'Active', 'PDT-006', 'COL-003'),
('VAR-045', 'LRS-BLK-M', 50, 'M', 'Inactive', 'PDT-006', 'COL-003'),
('VAR-046', 'LRS-BLK-L', 50, 'L', 'Active', 'PDT-006', 'COL-003'),
('VAR-047', 'LRS-GRN-S', 50, 'S', 'Inactive', 'PDT-006', 'COL-013'),
('VAR-048', 'LRS-GRN-M', 50, 'M', 'Active', 'PDT-006', 'COL-013'),
('VAR-049', 'LRS-GRN-L', 50, 'L', 'Active', 'PDT-006', 'COL-013'),
('VAR-050', 'LRS-WHT-S', 50, 'S', 'Inactive', 'PDT-006', 'COL-009'),
('VAR-051', 'LRS-WHT-M', 50, 'M', 'Active', 'PDT-006', 'COL-009'),
('VAR-052', 'LRS-WHT-L', 50, 'L', 'Active', 'PDT-006', 'COL-009'),
('VAR-053', 'LSCT-MAR-S', 60, 'S', 'Active', 'PDT-007', 'COL-014'),
('VAR-054', 'LSCT-MAR-M', 60, 'M', 'Inactive', 'PDT-007', 'COL-014'),
('VAR-055', 'LSCT-MAR-L', 60, 'L', 'Active', 'PDT-007', 'COL-014'),
('VAR-056', 'SFC-BLK-S', 42, 'S', 'Active', 'PDT-008', 'COL-003'),
('VAR-057', 'SFC-BLK-M', 42, 'M', 'Inactive', 'PDT-008', 'COL-003'),
('VAR-058', 'SFC-BLK-L', 42, 'L', 'Active', 'PDT-008', 'COL-003'),
('VAR-059', 'SFC-BLUE-S', 42, 'S', 'Inactive', 'PDT-008', 'COL-004'),
('VAR-060', 'SFC-BLUE-M', 42, 'M', 'Active', 'PDT-008', 'COL-004'),
('VAR-061', 'SFC-BLUE-L', 42, 'L', 'Active', 'PDT-008', 'COL-004'),
('VAR-062', 'SFC-GRY-S', 41, 'S', 'Active', 'PDT-008', 'COL-016'),
('VAR-063', 'SFC-GRY-M', 41, 'M', 'Inactive', 'PDT-008', 'COL-016'),
('VAR-064', 'SFC-GRY-L', 41, 'L', 'Active', 'PDT-008', 'COL-016'),
('VAR-065', 'DDS-DKBL-M', 48, 'M', 'Active', 'PDT-009', 'COL-010'),
('VAR-066', 'DDS-DKBL-L', 48, 'L', 'Inactive', 'PDT-009', 'COL-010'),
('VAR-067', 'DDS-LTBL-M', 48, 'M', 'Active', 'PDT-009', 'COL-011'),
('VAR-068', 'DDS-LTBL-L', 47, 'L', 'Inactive', 'PDT-009', 'COL-011'),
('VAR-069', 'DDS-WHT-M', 47, 'M', 'Active', 'PDT-009', 'COL-009'),
('VAR-070', 'DDS-WHT-L', 47, 'L', 'Active', 'PDT-009', 'COL-009'),
('VAR-071', 'PMS-BURG-M', 35, 'M', 'Inactive', 'PDT-010', 'COL-002'),
('VAR-072', 'PMS-NAVY-M', 35, 'M', 'Active', 'PDT-010', 'COL-005'),
('VAR-073', 'PMS-WHT-M', 35, 'M', 'Active', 'PDT-010', 'COL-009'),
('VAR-074', 'ECM-BLK-S', 23, 'S', 'Inactive', 'PDT-011', 'COL-003'),
('VAR-075', 'ECM-BLK-M', 23, 'M', 'Active', 'PDT-011', 'COL-003'),
('VAR-076', 'ECM-BRN-S', 22, 'S', 'Active', 'PDT-011', 'COL-012'),
('VAR-077', 'ECM-BRN-M', 22, 'M', 'Inactive', 'PDT-011', 'COL-012'),
('VAR-078', 'CWD-BLUE-S', 34, 'S', 'Active', 'PDT-012', 'COL-004'),
('VAR-079', 'CWD-BLUE-M', 34, 'M', 'Inactive', 'PDT-012', 'COL-004'),
('VAR-080', 'CWD-BLUE-L', 34, 'L', 'Active', 'PDT-012', 'COL-004'),
('VAR-081', 'CWD-BLUE-XL', 34, 'XL', 'Active', 'PDT-012', 'COL-004'),
('VAR-082', 'CWD-PINK-S', 34, 'S', 'Inactive', 'PDT-012', 'COL-008'),
('VAR-083', 'CWD-PINK-M', 34, 'M', 'Active', 'PDT-012', 'COL-008'),
('VAR-084', 'CWD-PINK-L', 34, 'L', 'Active', 'PDT-012', 'COL-008'),
('VAR-085', 'CWD-PINK-XL', 34, 'XL', 'Inactive', 'PDT-012', 'COL-008'),
('VAR-086', 'CWD-RED-S', 33, 'S', 'Active', 'PDT-012', 'COL-007'),
('VAR-087', 'CWD-RED-M', 33, 'M', 'Inactive', 'PDT-012', 'COL-007'),
('VAR-088', 'CWD-RED-L', 33, 'L', 'Active', 'PDT-012', 'COL-007'),
('VAR-089', 'CWD-RED-XL', 34, 'XL', 'Active', 'PDT-012', 'COL-007'),
('VAR-090', 'UDR-DKBL-XXS', 29, 'XXS', 'Inactive', 'PDT-013', 'COL-010'),
('VAR-091', 'UDR-DKBL-M', 29, 'M', 'Active', 'PDT-013', 'COL-010'),
('VAR-092', 'BBEP-BEI-S', 40, 'S', 'Active', 'PDT-014', 'COL-001'),
('VAR-093', 'BBEP-BEI-M', 40, 'M', 'Inactive', 'PDT-014', 'COL-001'),
('VAR-094', 'BBEP-BEI-L', 40, 'L', 'Active', 'PDT-014', 'COL-001'),
('VAR-095', 'BBEP-BEI-XL', 40, 'XL', 'Active', 'PDT-014', 'COL-001'),
('VAR-096', 'BBEP-BURG-S', 40, 'S', 'Inactive', 'PDT-014', 'COL-002'),
('VAR-097', 'BBEP-BURG-M', 40, 'M', 'Active', 'PDT-014', 'COL-002'),
('VAR-098', 'BBEP-BURG-L', 40, 'L', 'Active', 'PDT-014', 'COL-002'),
('VAR-099', 'BBEP-BURG-XL', 40, 'XL', 'Inactive', 'PDT-014', 'COL-002'),
('VAR-100', 'RNLS-PINK-M', 22, 'M', 'Active', 'PDT-015', 'COL-008'),
('VAR-101', 'RNLS-RED-M', 22, 'M', 'Inactive', 'PDT-015', 'COL-007'),
('VAR-102', 'CWF-BEI-M', 25, 'M', 'Active', 'PDT-016', 'COL-001'),
('VAR-103', 'CWF-BLK-M', 25, 'M', 'Active', 'PDT-016', 'COL-003'),
('VAR-104', 'CWF-BURG-M', 25, 'M', 'Inactive', 'PDT-016', 'COL-002'),
('VAR-105', 'RBW-BEI-S', 12, 'S', 'Active', 'PDT-017', 'COL-001'),
('VAR-106', 'RBW-BEI-M', 12, 'M', 'Inactive', 'PDT-017', 'COL-001'),
('VAR-107', 'RBW-BEI-L', 12, 'L', 'Active', 'PDT-017', 'COL-001'),
('VAR-108', 'RBW-BLK-S', 12, 'S', 'Active', 'PDT-017', 'COL-003'),
('VAR-109', 'RBW-BLK-M', 12, 'M', 'Inactive', 'PDT-017', 'COL-003'),
('VAR-110', 'RBW-BLK-L', 12, 'L', 'Active', 'PDT-017', 'COL-003'),
('VAR-111', 'RBW-BRN-S', 11, 'S', 'Inactive', 'PDT-017', 'COL-012'),
('VAR-112', 'RBW-BRN-M', 11, 'M', 'Active', 'PDT-017', 'COL-012'),
('VAR-113', 'RBW-BRN-L', 11, 'L', 'Active', 'PDT-017', 'COL-012'),
('VAR-114', 'OKC-BRN-S', 30, 'S', 'Active', 'PDT-018', 'COL-012'),
('VAR-115', 'OKC-BRN-M', 30, 'M', 'Inactive', 'PDT-018', 'COL-012'),
('VAR-116', 'OKC-BRN-L', 30, 'L', 'Active', 'PDT-018', 'COL-012'),
('VAR-117', 'OKC-NAVY-S', 30, 'S', 'Inactive', 'PDT-018', 'COL-005'),
('VAR-118', 'OKC-NAVY-M', 30, 'M', 'Active', 'PDT-018', 'COL-005'),
('VAR-119', 'OKC-NAVY-L', 30, 'L', 'Active', 'PDT-018', 'COL-005'),
('VAR-120', 'CPP-BLK-S', 40, 'S', 'Active', 'PDT-019', 'COL-003'),
('VAR-121', 'CPP-BLK-M', 40, 'M', 'Inactive', 'PDT-019', 'COL-003'),
('VAR-122', 'CPP-BLK-L', 40, 'L', 'Active', 'PDT-019', 'COL-003'),
('VAR-123', 'CPP-BLK-XL', 40, 'XL', 'Active', 'PDT-019', 'COL-003'),
('VAR-124', 'CPP-BURG-S', 40, 'S', 'Inactive', 'PDT-019', 'COL-002'),
('VAR-125', 'CPP-BURG-M', 40, 'M', 'Active', 'PDT-019', 'COL-002'),
('VAR-126', 'CPP-BURG-L', 40, 'L', 'Active', 'PDT-019', 'COL-002'),
('VAR-127', 'CPP-BURG-XL', 40, 'XL', 'Inactive', 'PDT-019', 'COL-002'),
('VAR-128', 'SCL-BLK-S', 50, 'S', 'Active', 'PDT-020', 'COL-003'),
('VAR-129', 'SCL-BLK-M', 50, 'M', 'Inactive', 'PDT-020', 'COL-003'),
('VAR-130', 'SCL-BLK-L', 50, 'L', 'Active', 'PDT-020', 'COL-003'),
('VAR-131', 'SCL-PINK-S', 50, 'S', 'Active', 'PDT-020', 'COL-008'),
('VAR-132', 'SCL-PINK-M', 50, 'M', 'Inactive', 'PDT-020', 'COL-008'),
('VAR-133', 'SCL-PINK-L', 50, 'L', 'Active', 'PDT-020', 'COL-008'),
('VAR-134', 'DGT-GRN-S', 45, 'S', 'Active', 'PDT-021', 'COL-013'),
('VAR-135', 'DGT-GRN-M', 45, 'M', 'Inactive', 'PDT-021', 'COL-013'),
('VAR-136', 'DGT-GRN-L', 45, 'L', 'Active', 'PDT-021', 'COL-013'),
('VAR-137', 'DGT-GRN-XL', 45, 'XL', 'Active', 'PDT-021', 'COL-013'),
('VAR-138', 'DPD-NAVY-S', 35, 'S', 'Inactive', 'PDT-022', 'COL-005'),
('VAR-139', 'DPD-NAVY-M', 35, 'M', 'Active', 'PDT-022', 'COL-005'),
('VAR-140', 'DPD-NAVY-L', 35, 'L', 'Active', 'PDT-022', 'COL-005');

-- --------------------------------------------------------

--
-- Table structure for table `voucher`
--

CREATE TABLE `voucher` (
  `voucher_id` int(11) NOT NULL,
  `voucher_type` enum('Cash','Percentage-Off') NOT NULL,
  `discount_value` double(6,2) NOT NULL,
  `minimum_spend` double(6,2) NOT NULL,
  `required_lvl` enum('Bronze','Silver','Gold','Diamond') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `voucher`
--

INSERT INTO `voucher` (`voucher_id`, `voucher_type`, `discount_value`, `minimum_spend`, `required_lvl`) VALUES
(1, 'Cash', 5.00, 40.00, 'Bronze'),
(2, 'Cash', 10.00, 40.00, 'Silver'),
(3, 'Cash', 15.00, 40.00, 'Gold'),
(4, 'Cash', 20.00, 40.00, 'Diamond'),
(5, 'Percentage-Off', 0.05, 40.00, 'Silver'),
(6, 'Percentage-Off', 0.10, 40.00, 'Gold'),
(7, 'Percentage-Off', 0.15, 40.00, 'Diamond');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `wishlist_id` int(11) NOT NULL,
  `created_at` date NOT NULL DEFAULT current_timestamp(),
  `customer_id` varchar(7) NOT NULL,
  `product_id` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`wishlist_id`, `created_at`, `customer_id`, `product_id`) VALUES
(1, '2025-11-20', 'CUS-001', 'PDT-011'),
(2, '2025-11-20', 'CUS-001', 'PDT-012'),
(3, '2025-11-25', 'CUS-001', 'PDT-004'),
(4, '2025-11-28', 'CUS-002', 'PDT-016'),
(5, '2025-12-01', 'CUS-003', 'PDT-001'),
(6, '2025-12-02', 'CUS-003', 'PDT-007'),
(7, '2025-12-02', 'CUS-004', 'PDT-010'),
(8, '2025-12-05', 'CUS-007', 'PDT-005'),
(9, '2025-12-06', 'CUS-007', 'PDT-003'),
(10, '2025-12-08', 'CUS-009', 'PDT-013'),
(11, '2025-12-09', 'CUS-010', 'PDT-008'),
(12, '2025-12-10', 'CUS-012', 'PDT-020'),
(13, '2025-12-11', 'CUS-013', 'PDT-021'),
(14, '2025-12-12', 'CUS-014', 'PDT-006'),
(15, '2025-12-14', 'CUS-014', 'PDT-002'),
(16, '2025-12-15', 'CUS-017', 'PDT-019'),
(17, '2025-12-16', 'CUS-020', 'PDT-014'),
(18, '2025-12-16', 'CUS-020', 'PDT-017'),
(19, '2025-12-17', 'CUS-021', 'PDT-005'),
(20, '2025-12-18', 'CUS-022', 'PDT-009'),
(21, '2025-12-19', 'CUS-023', 'PDT-021'),
(22, '2025-12-19', 'CUS-024', 'PDT-003'),
(23, '2025-12-20', 'CUS-025', 'PDT-008');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `address`
--
ALTER TABLE `address`
  ADD PRIMARY KEY (`address_id`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`);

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
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`);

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
-- Indexes for table `customer_verifications`
--
ALTER TABLE `customer_verifications`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `customer_voucher`
--
ALTER TABLE `customer_voucher`
  ADD PRIMARY KEY (`voucher_id`,`customer_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `delivery`
--
ALTER TABLE `delivery`
  ADD PRIMARY KEY (`delivery_id`),
  ADD KEY `delivery_ibfk_1` (`admin_id`),
  ADD KEY `order_id` (`order_id`);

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
  ADD KEY `product_id` (`product_id`),
  ADD KEY `color_id` (`color_id`);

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
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `voucher`
--
ALTER TABLE `voucher`
  ADD PRIMARY KEY (`voucher_id`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `voucher`
--
ALTER TABLE `voucher`
  MODIFY `voucher_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `wishlist_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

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
  ADD CONSTRAINT `cart_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`),
  ADD CONSTRAINT `cart_item_ibfk_3` FOREIGN KEY (`variant_id`) REFERENCES `product_variant` (`variant_id`);

--
-- Constraints for table `customer_address`
--
ALTER TABLE `customer_address`
  ADD CONSTRAINT `customer_address_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  ADD CONSTRAINT `customer_address_ibfk_2` FOREIGN KEY (`address_id`) REFERENCES `address` (`address_id`);

--
-- Constraints for table `customer_verifications`
--
ALTER TABLE `customer_verifications`
  ADD CONSTRAINT `customer_verifications_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`);

--
-- Constraints for table `customer_voucher`
--
ALTER TABLE `customer_voucher`
  ADD CONSTRAINT `customer_voucher_ibfk_1` FOREIGN KEY (`voucher_id`) REFERENCES `voucher` (`voucher_id`),
  ADD CONSTRAINT `customer_voucher_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`);

--
-- Constraints for table `delivery`
--
ALTER TABLE `delivery`
  ADD CONSTRAINT `delivery_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`),
  ADD CONSTRAINT `delivery_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`);

--
-- Constraints for table `e_invoice`
--
ALTER TABLE `e_invoice`
  ADD CONSTRAINT `e_invoice_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payment` (`payment_id`);

--
-- Constraints for table `image`
--
ALTER TABLE `image`
  ADD CONSTRAINT `image_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`),
  ADD CONSTRAINT `image_ibfk_2` FOREIGN KEY (`color_id`) REFERENCES `product_color` (`color_id`);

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
  ADD CONSTRAINT `order_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`),
  ADD CONSTRAINT `order_item_ibfk_3` FOREIGN KEY (`variant_id`) REFERENCES `product_variant` (`variant_id`);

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

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
