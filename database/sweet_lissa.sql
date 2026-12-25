-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 24, 2026 at 11:37 AM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sweet_lissa`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id_category` varchar(10) NOT NULL,
  `nama_category` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id_category`, `nama_category`, `deskripsi`) VALUES
('CAT-001', 'Classic', NULL),
('CAT-002', 'Cheese', NULL),
('CAT-003', 'Matcha Series', NULL),
('CAT-004', 'RedVelvet', NULL),
('CAT-005', 'Signature', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id_customer` varchar(10) NOT NULL,
  `nama_customer` varchar(100) NOT NULL,
  `no_telp` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pin_hash` varchar(255) DEFAULT NULL,
  `pin_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `pin_locked_until` datetime DEFAULT NULL,
  `recovery_hash` varchar(255) DEFAULT NULL,
  `recovery_expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id_customer`, `nama_customer`, `no_telp`, `created_at`, `pin_hash`, `pin_attempts`, `pin_locked_until`, `recovery_hash`, `recovery_expires_at`) VALUES
('CUS-001', 'tes', '6286723678263', '2026-09-27 11:47:54', NULL, 0, NULL, NULL, NULL),
('CUS-002', 'Revalia', '6286723678261', '2026-09-27 12:06:36', NULL, 0, NULL, NULL, NULL),
('CUS-003', 'Reva', '628375834795', '2026-10-10 03:44:34', '$2y$10$poaF7QCB05yYgLnpxA.4p.PqMIa6yZQRb1/lyKSntAiVLk8uU8kSq', 0, NULL, NULL, NULL),
('CUS-004', 'Revai', '628375834794', '2026-10-10 03:45:22', NULL, 0, NULL, NULL, NULL),
('CUS-005', 'Revalia', '628589324893', '2026-10-12 15:22:27', '$2y$10$JEZFOpXTZsrFQh4u9iVRkOyZH.nwuSY.Q1rU70NcK6wV.4oMarliW', 0, NULL, NULL, NULL),
('CUS-006', 'rev', '62773473646', '2026-10-18 02:08:34', NULL, 0, NULL, NULL, NULL),
('CUS-007', 'rev', '628748389217', '2026-10-18 02:14:49', NULL, 0, NULL, NULL, NULL),
('CUS-008', 'Syamilah', '6289534217998', '2026-10-20 09:44:53', NULL, 0, NULL, NULL, NULL),
('CUS-009', 'lily', '62854665646798', '2026-10-20 12:07:33', NULL, 0, NULL, NULL, NULL),
('CUS-010', 'louis', '6285674553251', '2026-10-20 13:39:46', NULL, 0, NULL, NULL, NULL),
('CUS-011', 'Ruby', '6281137462743', '2026-10-20 13:43:35', NULL, 0, NULL, NULL, NULL),
('CUS-012', 'Ruby', '6281726835237', '2026-10-20 13:45:54', NULL, 0, NULL, NULL, NULL),
('CUS-013', 'Alda', '6285677434551', '2026-11-10 13:33:23', NULL, 0, NULL, NULL, NULL),
('CUS-014', 'Yuha', '6289764367828', '2026-12-09 08:06:58', NULL, 0, NULL, NULL, NULL),
('CUS-015', 'Jiwoo', '6289675435678', '2026-12-09 13:26:54', NULL, 0, NULL, NULL, NULL),
('CUS-016', 'Carmen', '6281111122222333', '2026-12-23 03:14:59', NULL, 0, NULL, NULL, NULL),
('CUS-017', 'asmar', '62812345678', '2026-12-24 08:38:23', '$2y$10$IsOKUvskSVUEM1KVFxTJk.CFOo3sUNg5z6HDKkHE3IrEwkG9PdES6', 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `customer_tokens`
--

CREATE TABLE `customer_tokens` (
  `selector` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `validator_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `id_customer` varchar(10) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `remember_device` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_tokens`
--

INSERT INTO `customer_tokens` (`selector`, `validator_hash`, `id_customer`, `expires_at`, `created_at`, `remember_device`) VALUES
('18dabecec396289ac2c3f771f88e9dba', 'fd659fddf63b9f7f06c9f87c2f3f95b7417e69f6769795809ab04944be9f9762', 'CUS-017', '2026-12-25 03:38:23', '2026-12-24 08:38:23', 0),
('ad5c4f5af57f9119dad71335c0f4a29a', 'db965d17d5a1213021681d3f2e19e37ee6d6da0c5feaf0b4baf8599ab4bc8733', 'CUS-005', '2026-12-25 03:33:05', '2026-12-24 08:33:05', 0);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id_order` varchar(10) NOT NULL,
  `id_customer` varchar(10) NOT NULL,
  `tgl_order` datetime NOT NULL DEFAULT current_timestamp(),
  `tgl_ready` date DEFAULT NULL,
  `metode_pembayaran` enum('Qris','Tunai') NOT NULL,
  `waktu_bayar` enum('Sekarang','Saat Pengambilan') DEFAULT NULL,
  `status_pembayaran` enum('Belum Dibayar','Menunggu Verifikasi','Lunas') NOT NULL DEFAULT 'Belum Dibayar',
  `bayar_dilaporkan_at` datetime DEFAULT NULL,
  `metode_pengambilan` enum('Self Pickup','Diantar') NOT NULL,
  `alamat_pengantaran` varchar(255) DEFAULT NULL,
  `total_bayar` decimal(12,2) NOT NULL,
  `status_order` enum('Menunggu Konfirmasi','Diproses','Siap','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Konfirmasi',
  `alasan_batal` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id_order`, `id_customer`, `tgl_order`, `tgl_ready`, `metode_pembayaran`, `waktu_bayar`, `status_pembayaran`, `bayar_dilaporkan_at`, `metode_pengambilan`, `alamat_pengantaran`, `total_bayar`, `status_order`, `alasan_batal`) VALUES
('ORD-001', 'CUS-002', '2026-09-27 19:08:36', NULL, 'Qris', 'Sekarang', 'Lunas', NULL, 'Self Pickup', NULL, '565037.00', 'Selesai', NULL),
('ORD-002', 'CUS-004', '2026-10-10 10:48:49', NULL, 'Qris', 'Sekarang', 'Belum Dibayar', NULL, 'Self Pickup', NULL, '138619.00', 'Dibatalkan', NULL),
('ORD-003', 'CUS-004', '2026-10-10 11:11:12', NULL, 'Tunai', NULL, 'Lunas', NULL, 'Self Pickup', NULL, '422376.00', 'Selesai', NULL),
('ORD-004', 'CUS-005', '2026-10-12 22:27:13', NULL, 'Qris', 'Sekarang', 'Belum Dibayar', NULL, 'Self Pickup', NULL, '37000.00', 'Dibatalkan', 'Batas waktu pembayaran habis (30 menit).'),
('ORD-005', 'CUS-002', '2026-10-18 09:17:31', NULL, 'Qris', 'Sekarang', 'Belum Dibayar', NULL, 'Self Pickup', NULL, '37000.00', 'Dibatalkan', 'Batas waktu pembayaran habis (30 menit).'),
('ORD-006', 'CUS-008', '2026-10-20 16:47:37', NULL, 'Tunai', NULL, 'Lunas', NULL, 'Diantar', 'Jl kejora, GG. bintang 1, No. 12, Kel. Galaksi, Kec. Satelit, Semesta Timur, 14659', '54000.00', 'Selesai', NULL),
('ORD-007', 'CUS-009', '2026-10-20 19:10:52', NULL, 'Qris', 'Sekarang', 'Lunas', '2026-10-20 19:11:53', 'Self Pickup', NULL, '57000.00', 'Selesai', NULL),
('ORD-008', 'CUS-010', '2026-10-20 20:40:02', NULL, 'Tunai', NULL, 'Belum Dibayar', NULL, 'Self Pickup', NULL, '32000.00', 'Dibatalkan', 'Dibatalkan oleh customer'),
('ORD-009', 'CUS-011', '2026-10-20 20:44:02', NULL, 'Qris', 'Sekarang', 'Lunas', '2026-10-20 20:44:19', 'Diantar', 'Jl. Kamboja No. 13', '42000.00', 'Selesai', NULL),
('ORD-010', 'CUS-012', '2026-10-20 20:46:27', NULL, 'Qris', 'Sekarang', 'Lunas', '2026-10-20 20:46:43', 'Self Pickup', NULL, '22000.00', 'Dibatalkan', 'Dibatalkan oleh admin'),
('ORD-011', 'CUS-012', '2026-11-11 18:31:56', NULL, 'Qris', 'Sekarang', 'Lunas', '2026-11-11 18:35:40', 'Diantar', 'Jl. Melati, No. 23', '32000.00', 'Selesai', NULL),
('ORD-012', 'CUS-014', '2026-12-09 15:08:12', NULL, 'Qris', 'Sekarang', 'Lunas', '2026-12-09 15:08:47', 'Self Pickup', NULL, '37000.00', 'Selesai', NULL),
('ORD-013', 'CUS-012', '2026-12-09 18:47:36', NULL, 'Tunai', NULL, 'Belum Dibayar', NULL, 'Self Pickup', NULL, '29000.00', 'Dibatalkan', 'Dibatalkan oleh customer'),
('ORD-014', 'CUS-015', '2026-12-09 20:28:16', NULL, 'Qris', 'Sekarang', 'Lunas', '2026-12-09 20:29:02', 'Self Pickup', NULL, '62000.00', 'Selesai', NULL),
('ORD-015', 'CUS-015', '2026-12-09 20:38:15', NULL, 'Qris', 'Sekarang', 'Belum Dibayar', NULL, 'Diantar', 'Jl. Maju, No. 21, Kel. baru, Kec. SM Entertaiment', '20000.00', 'Dibatalkan', 'Dibatalkan oleh customer'),
('ORD-016', 'CUS-016', '2026-12-23 10:23:43', NULL, 'Tunai', NULL, 'Belum Dibayar', NULL, 'Self Pickup', NULL, '42000.00', 'Dibatalkan', 'Dibatalkan oleh customer'),
('ORD-017', 'CUS-016', '2026-12-23 10:25:24', NULL, 'Tunai', NULL, 'Belum Dibayar', NULL, 'Self Pickup', NULL, '37000.00', 'Menunggu Konfirmasi', NULL),
('ORD-018', 'CUS-017', '2026-12-24 15:39:34', NULL, 'Qris', 'Sekarang', 'Lunas', '2026-12-24 15:40:18', 'Diantar', 'Jl. Bahagia', '39000.00', 'Selesai', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `id_detail` varchar(10) NOT NULL,
  `id_order` varchar(10) NOT NULL,
  `id_product` varchar(10) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`id_detail`, `id_order`, `id_product`, `qty`, `harga`, `subtotal`) VALUES
('DTL-001', 'ORD-001', 'PRD-011', 2, '72265.00', '144530.00'),
('DTL-002', 'ORD-001', 'PRD-004', 3, '69044.00', '207132.00'),
('DTL-003', 'ORD-001', 'PRD-009', 3, '71125.00', '213375.00'),
('DTL-004', 'ORD-002', 'PRD-003', 1, '69575.00', '69575.00'),
('DTL-005', 'ORD-002', 'PRD-004', 1, '69044.00', '69044.00'),
('DTL-006', 'ORD-003', 'PRD-006', 2, '72038.00', '144076.00'),
('DTL-007', 'ORD-003', 'PRD-003', 4, '69575.00', '278300.00'),
('DTL-008', 'ORD-004', 'PRD-006', 1, '10000.00', '10000.00'),
('DTL-009', 'ORD-004', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-010', 'ORD-004', 'PRD-004', 1, '7000.00', '7000.00'),
('DTL-011', 'ORD-004', 'PRD-002', 1, '10000.00', '10000.00'),
('DTL-012', 'ORD-005', 'PRD-006', 1, '10000.00', '10000.00'),
('DTL-013', 'ORD-005', 'PRD-011', 1, '10000.00', '10000.00'),
('DTL-014', 'ORD-005', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-015', 'ORD-005', 'PRD-004', 1, '7000.00', '7000.00'),
('DTL-016', 'ORD-006', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-017', 'ORD-006', 'PRD-007', 1, '7000.00', '7000.00'),
('DTL-018', 'ORD-006', 'PRD-002', 1, '10000.00', '10000.00'),
('DTL-019', 'ORD-006', 'PRD-005', 1, '15000.00', '15000.00'),
('DTL-020', 'ORD-006', 'PRD-013', 1, '12000.00', '12000.00'),
('DTL-021', 'ORD-007', 'PRD-006', 1, '10000.00', '10000.00'),
('DTL-022', 'ORD-007', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-023', 'ORD-007', 'PRD-012', 1, '15000.00', '15000.00'),
('DTL-024', 'ORD-007', 'PRD-002', 2, '10000.00', '20000.00'),
('DTL-025', 'ORD-008', 'PRD-006', 1, '10000.00', '10000.00'),
('DTL-026', 'ORD-008', 'PRD-011', 1, '10000.00', '10000.00'),
('DTL-027', 'ORD-008', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-028', 'ORD-009', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-029', 'ORD-009', 'PRD-004', 1, '7000.00', '7000.00'),
('DTL-030', 'ORD-009', 'PRD-008', 1, '10000.00', '10000.00'),
('DTL-031', 'ORD-009', 'PRD-012', 1, '15000.00', '15000.00'),
('DTL-032', 'ORD-010', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-033', 'ORD-010', 'PRD-013', 1, '12000.00', '12000.00'),
('DTL-034', 'ORD-011', 'PRD-011', 1, '10000.00', '10000.00'),
('DTL-035', 'ORD-011', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-036', 'ORD-011', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-037', 'ORD-012', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-038', 'ORD-012', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-039', 'ORD-012', 'PRD-005', 1, '15000.00', '15000.00'),
('DTL-040', 'ORD-013', 'PRD-008', 1, '10000.00', '10000.00'),
('DTL-041', 'ORD-013', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-042', 'ORD-013', 'PRD-007', 1, '7000.00', '7000.00'),
('DTL-043', 'ORD-014', 'PRD-006', 1, '10000.00', '10000.00'),
('DTL-044', 'ORD-014', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-045', 'ORD-014', 'PRD-012', 1, '15000.00', '15000.00'),
('DTL-046', 'ORD-014', 'PRD-002', 1, '10000.00', '10000.00'),
('DTL-047', 'ORD-014', 'PRD-005', 1, '15000.00', '15000.00'),
('DTL-048', 'ORD-015', 'PRD-006', 1, '10000.00', '10000.00'),
('DTL-049', 'ORD-015', 'PRD-011', 1, '10000.00', '10000.00'),
('DTL-050', 'ORD-016', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-051', 'ORD-016', 'PRD-012', 1, '15000.00', '15000.00'),
('DTL-052', 'ORD-016', 'PRD-005', 1, '15000.00', '15000.00'),
('DTL-053', 'ORD-017', 'PRD-003', 1, '10000.00', '10000.00'),
('DTL-054', 'ORD-017', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-055', 'ORD-017', 'PRD-012', 1, '15000.00', '15000.00'),
('DTL-056', 'ORD-018', 'PRD-006', 1, '10000.00', '10000.00'),
('DTL-057', 'ORD-018', 'PRD-011', 1, '10000.00', '10000.00'),
('DTL-058', 'ORD-018', 'PRD-009', 1, '12000.00', '12000.00'),
('DTL-059', 'ORD-018', 'PRD-010', 1, '7000.00', '7000.00');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan_po`
--

CREATE TABLE `pengaturan_po` (
  `id` int(1) NOT NULL DEFAULT 1,
  `status_po` enum('Buka','Tutup') NOT NULL DEFAULT 'Tutup',
  `kuota_total` int(11) NOT NULL DEFAULT 100,
  `periode_mulai` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengaturan_po`
--

INSERT INTO `pengaturan_po` (`id`, `status_po`, `kuota_total`, `periode_mulai`, `updated_at`) VALUES
(1, 'Buka', 20, '2026-12-09 20:10:10', '2026-12-24 08:30:31');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id_product` varchar(10) NOT NULL,
  `nama_product` varchar(100) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `deskripsi` varchar(255) DEFAULT NULL,
  `id_category` varchar(10) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id_product`, `nama_product`, `harga`, `stok`, `deskripsi`, `id_category`, `foto`, `is_active`, `created_at`) VALUES
('PRD-001', 'OG', '7000.00', 100, 'Cookies classic dengan perpaduan aroma vanilla, buttery, dan brown sugar yang khas, dilengkapi chocolate chips, dan chunky dark chocolate.', 'CAT-001', 'classic_og.jpg', 1, '2026-09-26 15:27:01'),
('PRD-002', 'S\'mores', '10000.00', 0, 'Cookies manis yang lembut dihiasi topping marshmallow melimpah dan isian selai cokelat serta lelehan cokelat yang gooey.', 'CAT-005', 'prod_6acb2c9561a030.03715704.png', 1, '2026-10-11 06:28:37'),
('PRD-003', 'Strawbelle', '10000.00', 50, 'Perpaduan unik antara manis gurihnya selai keju dengan kesegaran potongan buah strawberry segar yang renyah dan lembut.', 'CAT-002', 'strawbelle.jpg', 1, '2026-09-26 15:27:01'),
('PRD-004', 'Darkchoco', '7000.00', 97, 'Cookies cokelat pekat bagi pecinta dark chocolate dengan perpaduan cokelat bubuk premium, chocochips, dan lelehan cokelat compound.', 'CAT-001', 'dark_choco.jpg', 1, '2026-09-26 15:27:01'),
('PRD-005', 'Skippy Queen', '15000.00', 0, 'Kombinasi gurih manis selai kacang Skippy, rempahan kacang almond, potongan cokelat Silver Queen chunky, dan adonan cokelat yang kaya rasa.', 'CAT-005', 'skippy_queen.jpg', 1, '2026-09-26 15:27:01'),
('PRD-006', 'Midnight Chijeu', '10000.00', 100, 'Varian cokelat keju dengan adonan cokelat bubuk yang pekat, dipadukan dengan selai keju dan parutan keju cheddar gurih.', 'CAT-002', 'midnight_chijeu.jpg', 1, '2026-09-26 15:27:01'),
('PRD-007', 'Matcha OG', '7000.00', 0, 'Cookies beraroma matcha (teh hijau) khas dengan balutan lelehan cokelat putih (white chocolate) yang manis lembut.', 'CAT-003', 'matcha_og.jpg', 1, '2026-09-26 15:27:01'),
('PRD-008', 'Chase', '10000.00', 0, 'Perpaduan sempurna antara rasa khas bubuk matcha premium dengan gurihnya selai keju dan parutan keju cheddar.', 'CAT-003', 'chase.jpg', 1, '2026-09-26 15:27:01'),
('PRD-009', 'Matcha Berry', '12000.00', 18, 'Kombinasi unik rasa pahit-manis bubuk matcha yang dipadukan dengan manis asamnya selai strawberry.', 'CAT-003', 'matcha_berry.jpg', 1, '2026-09-26 15:27:01'),
('PRD-010', 'Red Velvet OG', '7000.00', 0, 'Cookies red velvet klasik beraroma khas dengan perpaduan cokelat bubuk, chocochips, lelehan cokelat compound, dan cokelat putih.', 'CAT-004', 'red_velvet_og.jpg', 1, '2026-09-26 15:27:01'),
('PRD-011', 'Red Cheese', '10000.00', 98, 'Kombinasi favorit adonan red velvet lembut dipadu dengan selai keju legit dan keju cheddar yang gurih di setiap gigitan.', 'CAT-002', 'red_cheese.jpg', 1, '2026-09-26 15:27:01'),
('PRD-012', 'Red Nutty', '15000.00', 0, 'Cookies red velvet spesial dengan isian Nutella yang lumer dan kerenyahan potongan kacang walnut.', 'CAT-004', 'red_nutty.jpg', 1, '2026-09-26 15:27:01'),
('PRD-013', 'Tiramisu', '12000.00', 80, 'Varian rasa tiramisu yang autentik dengan aroma bubuk kopi pilihan, sentuhan cokelat bubuk, dan kelembutan selai keju.', 'CAT-005', 'tiramisu.jpg', 1, '2026-09-26 15:27:01');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` varchar(10) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `created_at`) VALUES
('USR-001', 'admin', '$2y$10$i.qfzbqTe9i.YJtIUhedretIbppeLf6UJyL/QbEjh.6Z9MabwkYoC', '2026-09-26 15:27:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id_category`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id_customer`),
  ADD UNIQUE KEY `uq_customers_phone` (`no_telp`);

--
-- Indexes for table `customer_tokens`
--
ALTER TABLE `customer_tokens`
  ADD PRIMARY KEY (`selector`),
  ADD KEY `idx_customer_tokens_expiry` (`expires_at`),
  ADD KEY `fk_customer_token_customer` (`id_customer`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id_order`),
  ADD KEY `fk_order_customer` (`id_customer`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_order` (`id_order`),
  ADD KEY `fk_detail_product` (`id_product`);

--
-- Indexes for table `pengaturan_po`
--
ALTER TABLE `pengaturan_po`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id_product`),
  ADD KEY `fk_product_category` (`id_category`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer_tokens`
--
ALTER TABLE `customer_tokens`
  ADD CONSTRAINT `fk_customer_token_customer` FOREIGN KEY (`id_customer`) REFERENCES `customers` (`id_customer`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_order_customer` FOREIGN KEY (`id_customer`) REFERENCES `customers` (`id_customer`) ON UPDATE CASCADE;

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `fk_detail_order` FOREIGN KEY (`id_order`) REFERENCES `orders` (`id_order`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_product` FOREIGN KEY (`id_product`) REFERENCES `products` (`id_product`) ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`id_category`) REFERENCES `categories` (`id_category`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
