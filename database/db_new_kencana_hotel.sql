-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Oct 31, 2026 at 12:36 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_new_kencana_hotel`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_admin`
--

CREATE TABLE `tb_admin` (
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_admin`
--

INSERT INTO `tb_admin` (`id_admin`, `nama`, `username`, `password`, `peran`) VALUES
('1', 'Naila Rizki', '12', '$2y$10$5kMyV5//8rXkFyMx9MFJaurMKFT.ftMR9e6ib.qHCvfIgCwQhF82.', 'Admin1'),
('2', 'Naura Syafiqa Putri', 'Naura Sy', '$2y$10$eIUeonN5xKJCEiQITGxCWu95N6tI.llDrODnzuFksgBbtbTWfO3XG', 'Admin');

-- --------------------------------------------------------

--
-- Table structure for table `tb_denda`
--

CREATE TABLE `tb_denda` (
  `id_denda` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pemesanan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_denda` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal_denda` int NOT NULL,
  `tgl_denda` date NOT NULL,
  `status_denda` enum('Unpaid','Paid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unpaid',
  `keterangan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_detail_pemesanan`
--

CREATE TABLE `tb_detail_pemesanan` (
  `id_detail` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pemesanan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_tipe` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kamar` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_per_malam` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_detail_pemesanan`
--

INSERT INTO `tb_detail_pemesanan` (`id_detail`, `id_pemesanan`, `id_tipe`, `id_kamar`, `harga_per_malam`) VALUES
('DT-001', 'BK-001', 'STN-T', 'STN-12', 250000);

-- --------------------------------------------------------

--
-- Table structure for table `tb_fasilitas`
--

CREATE TABLE `tb_fasilitas` (
  `id_fasilitas` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_fasilitas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_fasilitas_kamar`
--

CREATE TABLE `tb_fasilitas_kamar` (
  `id_fasilitas_kamar` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_fasilitas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_fasilitas_kamar`
--

INSERT INTO `tb_fasilitas_kamar` (`id_fasilitas_kamar`, `nama_fasilitas`) VALUES
('FK-01', 'AC'),
('FK-03', 'Kamar mandi + closet'),
('FK-02', 'TV'),
('FK-04', 'Water Heater');

-- --------------------------------------------------------

--
-- Table structure for table `tb_galeri`
--

CREATE TABLE `tb_galeri` (
  `id_foto` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_berkas` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` int NOT NULL DEFAULT '0',
  `jenis` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_kamar`
--

CREATE TABLE `tb_kamar` (
  `id_kamar` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_tipe` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_kamar` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lantai` tinyint DEFAULT NULL,
  `status_kamar` enum('Available','Occupied','Maintenance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Available',
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_kamar`
--

INSERT INTO `tb_kamar` (`id_kamar`, `id_tipe`, `id_admin`, `nomor_kamar`, `lantai`, `status_kamar`, `catatan`) VALUES
('STN-12', 'STN-T', '2', '12', NULL, 'Available', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tb_kategori_kamar`
--

CREATE TABLE `tb_kategori_kamar` (
  `id_kategori` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kategori` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bisa_dipesan_online` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_kategori_kamar`
--

INSERT INTO `tb_kategori_kamar` (`id_kategori`, `id_admin`, `nama_kategori`, `deskripsi`, `foto`, `bisa_dipesan_online`) VALUES
('DLX', '2', 'Deluxe Room', NULL, NULL, 1),
('SMT', '2', 'Smart Room', NULL, NULL, 1),
('STD', '2', 'Standard Room', NULL, NULL, 0),
('SUP', '2', 'Superior Room', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `tb_konten`
--

CREATE TABLE `tb_konten` (
  `kunci_konten` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi` text COLLATE utf8mb4_unicode_ci,
  `tgl_ubah` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_kritik_saran`
--

CREATE TABLE `tb_kritik_saran` (
  `id_kritik` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pemesanan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi_kritik` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` int NOT NULL,
  `tanggal` date NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `tb_log_aktivitas`
--

CREATE TABLE `tb_log_aktivitas` (
  `id_log` bigint NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `aksi` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_tabel` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_data` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_notifikasi_email`
--

CREATE TABLE `tb_notifikasi_email` (
  `id_notifikasi` bigint NOT NULL,
  `id_pemesanan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_tujuan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('Konfirmasi Booking','Pembayaran','Pembatalan','Pengingat') COLLATE utf8mb4_unicode_ci NOT NULL,
  `subjek` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_kirim` enum('Pending','Sent','Failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `tgl_kirim` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_pembatalan`
--

CREATE TABLE `tb_pembatalan` (
  `id_pembatalan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pemesanan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_pengajuan` date NOT NULL,
  `alasan` text COLLATE utf8mb4_unicode_ci,
  `status_pembatalan` enum('Requested','Approved','Rejected','Completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Requested',
  `persen_refund` int DEFAULT NULL,
  `nominal_refund` int DEFAULT NULL,
  `nama_bank` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_rekening` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `atas_nama` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_proses` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_pembayaran`
--

CREATE TABLE `tb_pembayaran` (
  `id_pembayaran` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pemesanan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metode_bayar` enum('Cash','Transfer','QRIS','E-Wallet') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int NOT NULL,
  `bukti_bayar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_bayar` enum('Pending','Success','Failed','Expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `batas_bayar` datetime DEFAULT NULL,
  `tgl_bayar` datetime DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci
) ;

--
-- Dumping data for table `tb_pembayaran`
--

INSERT INTO `tb_pembayaran` (`id_pembayaran`, `id_pemesanan`, `id_admin`, `metode_bayar`, `jumlah`, `bukti_bayar`, `status_bayar`, `batas_bayar`, `tgl_bayar`, `catatan`) VALUES
('PY-001', 'BK-001', '2', 'Transfer', 500000, NULL, 'Success', '2026-10-20 21:50:00', '2026-10-19 21:55:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tb_pemesanan`
--

CREATE TABLE `tb_pemesanan` (
  `id_pemesanan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_tamu` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sumber` enum('Online','On The Spot') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Online',
  `tgl_pesan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tgl_checkin` date NOT NULL,
  `tgl_checkout` date NOT NULL,
  `jumlah_dewasa` int NOT NULL DEFAULT '1',
  `jumlah_anak` int NOT NULL DEFAULT '0',
  `permintaan_khusus` text COLLATE utf8mb4_unicode_ci,
  `status_pesanan` enum('Pending','Confirmed','Checked-in','Completed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending'
) ;

--
-- Dumping data for table `tb_pemesanan`
--

INSERT INTO `tb_pemesanan` (`id_pemesanan`, `id_tamu`, `id_admin`, `sumber`, `tgl_pesan`, `tgl_checkin`, `tgl_checkout`, `jumlah_dewasa`, `jumlah_anak`, `permintaan_khusus`, `status_pesanan`) VALUES
('BK-001', 'TM-001', '2', 'On The Spot', '2026-10-19 21:50:00', '2026-10-25', '2026-10-27', 2, 0, 'Request sarapan: nasi goreng dan teh hangat', 'Confirmed');

-- --------------------------------------------------------

--
-- Table structure for table `tb_pengaturan`
--

CREATE TABLE `tb_pengaturan` (
  `nama_pengaturan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_pengaturan`
--

INSERT INTO `tb_pengaturan` (`nama_pengaturan`, `id_admin`, `nilai`) VALUES
('batas_bayar_jam', '1', '24'),
('jam_checkin', '1', '14:00'),
('jam_checkout', '1', '12:00'),
('refund_h1_persen', '1', '0'),
('refund_h3_persen', '1', '50'),
('refund_h7_persen', '1', '100');

-- --------------------------------------------------------

--
-- Table structure for table `tb_pengumuman`
--

CREATE TABLE `tb_pengumuman` (
  `id_pengumuman` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tampil` tinyint(1) NOT NULL DEFAULT '1',
  `tgl_buat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_tamu`
--

CREATE TABLE `tb_tamu` (
  `id_tamu` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_identitas` enum('KTP','SIM','Paspor') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'KTP',
  `no_identitas` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_daftar` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_tamu`
--

INSERT INTO `tb_tamu` (`id_tamu`, `nama`, `email`, `no_hp`, `jenis_identitas`, `no_identitas`, `tgl_daftar`) VALUES
('TM-001', 'Budi Santoso', 'budi.santoso@example.com', '081234567890', 'KTP', '3374010101010001', '2026-10-29 04:30:01');

-- --------------------------------------------------------

--
-- Table structure for table `tb_tipe_fasilitas`
--

CREATE TABLE `tb_tipe_fasilitas` (
  `id_tipe` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_fasilitas_kamar` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_tipe_fasilitas`
--

INSERT INTO `tb_tipe_fasilitas` (`id_tipe`, `id_fasilitas_kamar`) VALUES
('STN-T', 'FK-01'),
('STN-T', 'FK-02'),
('STN-T', 'FK-03'),
('STN-T', 'FK-04');

-- --------------------------------------------------------

--
-- Table structure for table `tb_tipe_kamar`
--

CREATE TABLE `tb_tipe_kamar` (
  `id_tipe` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kategori` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_tempat_tidur` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '-',
  `ukuran` int NOT NULL DEFAULT '0',
  `kapasitas` int NOT NULL DEFAULT '2',
  `harga` int NOT NULL DEFAULT '0'
) ;

--
-- Dumping data for table `tb_tipe_kamar`
--

INSERT INTO `tb_tipe_kamar` (`id_tipe`, `id_kategori`, `id_admin`, `jenis_tempat_tidur`, `ukuran`, `kapasitas`, `harga`) VALUES
('STN-T', 'STD', '2', 'Twin Bed', 18, 2, 250000);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_total_pemesanan`
-- (See below for the actual view)
--
CREATE TABLE `v_total_pemesanan` (
`id_pemesanan` varchar(10)
,`id_tamu` varchar(10)
,`sumber` enum('Online','On The Spot')
,`status_pesanan` enum('Pending','Confirmed','Checked-in','Completed','Cancelled')
,`tgl_checkin` date
,`tgl_checkout` date
,`malam` int
,`jumlah_kamar` bigint
,`total_biaya` decimal(40,0)
,`total_dibayar` decimal(32,0)
,`sisa_tagihan` decimal(41,0)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_unit_per_tipe`
-- (See below for the actual view)
--
CREATE TABLE `v_unit_per_tipe` (
`id_tipe` varchar(10)
,`nama_kategori` varchar(50)
,`jenis_tempat_tidur` varchar(50)
,`harga` int
,`bisa_dipesan_online` tinyint(1)
,`total_unit` bigint
,`unit_maintenance` decimal(23,0)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_admin`
--
ALTER TABLE `tb_admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `uq_admin_username` (`username`);

--
-- Indexes for table `tb_denda`
--
ALTER TABLE `tb_denda`
  ADD PRIMARY KEY (`id_denda`),
  ADD KEY `fk_denda_pemesanan` (`id_pemesanan`),
  ADD KEY `fk_denda_admin` (`id_admin`);

--
-- Indexes for table `tb_detail_pemesanan`
--
ALTER TABLE `tb_detail_pemesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_detail` (`id_pemesanan`,`id_kamar`),
  ADD KEY `fk_detail_tipe` (`id_tipe`),
  ADD KEY `fk_detail_kamar` (`id_kamar`);

--
-- Indexes for table `tb_fasilitas`
--
ALTER TABLE `tb_fasilitas`
  ADD PRIMARY KEY (`id_fasilitas`),
  ADD KEY `fk_fasilitas_admin` (`id_admin`);

--
-- Indexes for table `tb_fasilitas_kamar`
--
ALTER TABLE `tb_fasilitas_kamar`
  ADD PRIMARY KEY (`id_fasilitas_kamar`),
  ADD UNIQUE KEY `uq_fasilitas_kamar_nama` (`nama_fasilitas`);

--
-- Indexes for table `tb_galeri`
--
ALTER TABLE `tb_galeri`
  ADD PRIMARY KEY (`id_foto`),
  ADD KEY `fk_galeri_admin` (`id_admin`);

--
-- Indexes for table `tb_kamar`
--
ALTER TABLE `tb_kamar`
  ADD PRIMARY KEY (`id_kamar`),
  ADD UNIQUE KEY `uq_kamar_nomor` (`nomor_kamar`),
  ADD KEY `fk_kamar_tipe` (`id_tipe`),
  ADD KEY `fk_kamar_admin` (`id_admin`);

--
-- Indexes for table `tb_kategori_kamar`
--
ALTER TABLE `tb_kategori_kamar`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`),
  ADD KEY `fk_kategori_admin` (`id_admin`);

--
-- Indexes for table `tb_konten`
--
ALTER TABLE `tb_konten`
  ADD PRIMARY KEY (`kunci_konten`),
  ADD KEY `fk_konten_admin` (`id_admin`);

--
-- Indexes for table `tb_kritik_saran`
--
ALTER TABLE `tb_kritik_saran`
  ADD PRIMARY KEY (`id_kritik`),
  ADD UNIQUE KEY `uq_kritik_pemesanan` (`id_pemesanan`);

--
-- Indexes for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_admin` (`id_admin`),
  ADD KEY `idx_log_waktu` (`waktu`);

--
-- Indexes for table `tb_notifikasi_email`
--
ALTER TABLE `tb_notifikasi_email`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `fk_notif_pemesanan` (`id_pemesanan`);

--
-- Indexes for table `tb_pembatalan`
--
ALTER TABLE `tb_pembatalan`
  ADD PRIMARY KEY (`id_pembatalan`),
  ADD UNIQUE KEY `uq_pembatalan_pemesanan` (`id_pemesanan`),
  ADD KEY `fk_pembatalan_admin` (`id_admin`);

--
-- Indexes for table `tb_pembayaran`
--
ALTER TABLE `tb_pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `fk_bayar_pemesanan` (`id_pemesanan`),
  ADD KEY `fk_bayar_admin` (`id_admin`);

--
-- Indexes for table `tb_pemesanan`
--
ALTER TABLE `tb_pemesanan`
  ADD PRIMARY KEY (`id_pemesanan`),
  ADD KEY `fk_pemesanan_tamu` (`id_tamu`),
  ADD KEY `fk_pemesanan_admin` (`id_admin`),
  ADD KEY `idx_pemesanan_tanggal` (`tgl_checkin`,`tgl_checkout`),
  ADD KEY `idx_pemesanan_status` (`status_pesanan`);

--
-- Indexes for table `tb_pengaturan`
--
ALTER TABLE `tb_pengaturan`
  ADD PRIMARY KEY (`nama_pengaturan`),
  ADD KEY `fk_pengaturan_admin` (`id_admin`);

--
-- Indexes for table `tb_pengumuman`
--
ALTER TABLE `tb_pengumuman`
  ADD PRIMARY KEY (`id_pengumuman`),
  ADD KEY `fk_pengumuman_admin` (`id_admin`);

--
-- Indexes for table `tb_tamu`
--
ALTER TABLE `tb_tamu`
  ADD PRIMARY KEY (`id_tamu`),
  ADD UNIQUE KEY `uq_tamu_identitas` (`jenis_identitas`,`no_identitas`),
  ADD KEY `idx_tamu_email` (`email`);

--
-- Indexes for table `tb_tipe_fasilitas`
--
ALTER TABLE `tb_tipe_fasilitas`
  ADD PRIMARY KEY (`id_tipe`,`id_fasilitas_kamar`),
  ADD KEY `fk_tf_fasilitas` (`id_fasilitas_kamar`);

--
-- Indexes for table `tb_tipe_kamar`
--
ALTER TABLE `tb_tipe_kamar`
  ADD PRIMARY KEY (`id_tipe`),
  ADD UNIQUE KEY `uq_tipe_kategori` (`id_kategori`,`jenis_tempat_tidur`),
  ADD KEY `fk_tipe_admin` (`id_admin`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  MODIFY `id_log` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_notifikasi_email`
--
ALTER TABLE `tb_notifikasi_email`
  MODIFY `id_notifikasi` bigint NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Structure for view `v_total_pemesanan`
--
DROP TABLE IF EXISTS `v_total_pemesanan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_total_pemesanan`  AS SELECT `x`.`id_pemesanan` AS `id_pemesanan`, `x`.`id_tamu` AS `id_tamu`, `x`.`sumber` AS `sumber`, `x`.`status_pesanan` AS `status_pesanan`, `x`.`tgl_checkin` AS `tgl_checkin`, `x`.`tgl_checkout` AS `tgl_checkout`, `x`.`malam` AS `malam`, `x`.`jumlah_kamar` AS `jumlah_kamar`, `x`.`total_biaya` AS `total_biaya`, `x`.`total_dibayar` AS `total_dibayar`, (`x`.`total_biaya` - `x`.`total_dibayar`) AS `sisa_tagihan` FROM (select `p`.`id_pemesanan` AS `id_pemesanan`,`p`.`id_tamu` AS `id_tamu`,`p`.`sumber` AS `sumber`,`p`.`status_pesanan` AS `status_pesanan`,`p`.`tgl_checkin` AS `tgl_checkin`,`p`.`tgl_checkout` AS `tgl_checkout`,(to_days(`p`.`tgl_checkout`) - to_days(`p`.`tgl_checkin`)) AS `malam`,count(`d`.`id_detail`) AS `jumlah_kamar`,(coalesce(sum(`d`.`harga_per_malam`),0) * (to_days(`p`.`tgl_checkout`) - to_days(`p`.`tgl_checkin`))) AS `total_biaya`,(select coalesce(sum(`b`.`jumlah`),0) from `tb_pembayaran` `b` where ((`b`.`id_pemesanan` = `p`.`id_pemesanan`) and (`b`.`status_bayar` = 'Success'))) AS `total_dibayar` from (`tb_pemesanan` `p` left join `tb_detail_pemesanan` `d` on((`d`.`id_pemesanan` = `p`.`id_pemesanan`))) group by `p`.`id_pemesanan`,`p`.`id_tamu`,`p`.`sumber`,`p`.`status_pesanan`,`p`.`tgl_checkin`,`p`.`tgl_checkout`) AS `x` ;

-- --------------------------------------------------------

--
-- Structure for view `v_unit_per_tipe`
--
DROP TABLE IF EXISTS `v_unit_per_tipe`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY INVOKER VIEW `v_unit_per_tipe`  AS SELECT `t`.`id_tipe` AS `id_tipe`, `k`.`nama_kategori` AS `nama_kategori`, `t`.`jenis_tempat_tidur` AS `jenis_tempat_tidur`, `t`.`harga` AS `harga`, `k`.`bisa_dipesan_online` AS `bisa_dipesan_online`, count(`m`.`id_kamar`) AS `total_unit`, coalesce(sum((`m`.`status_kamar` = 'Maintenance')),0) AS `unit_maintenance` FROM ((`tb_tipe_kamar` `t` join `tb_kategori_kamar` `k` on((`k`.`id_kategori` = `t`.`id_kategori`))) left join `tb_kamar` `m` on((`m`.`id_tipe` = `t`.`id_tipe`))) GROUP BY `t`.`id_tipe`, `k`.`nama_kategori`, `t`.`jenis_tempat_tidur`, `t`.`harga`, `k`.`bisa_dipesan_online` ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_denda`
--
ALTER TABLE `tb_denda`
  ADD CONSTRAINT `fk_denda_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_denda_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `tb_pemesanan` (`id_pemesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_detail_pemesanan`
--
ALTER TABLE `tb_detail_pemesanan`
  ADD CONSTRAINT `fk_detail_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `tb_kamar` (`id_kamar`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `tb_pemesanan` (`id_pemesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_tipe` FOREIGN KEY (`id_tipe`) REFERENCES `tb_tipe_kamar` (`id_tipe`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_fasilitas`
--
ALTER TABLE `tb_fasilitas`
  ADD CONSTRAINT `fk_fasilitas_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_galeri`
--
ALTER TABLE `tb_galeri`
  ADD CONSTRAINT `fk_galeri_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_kamar`
--
ALTER TABLE `tb_kamar`
  ADD CONSTRAINT `fk_kamar_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kamar_tipe` FOREIGN KEY (`id_tipe`) REFERENCES `tb_tipe_kamar` (`id_tipe`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_kategori_kamar`
--
ALTER TABLE `tb_kategori_kamar`
  ADD CONSTRAINT `fk_kategori_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_konten`
--
ALTER TABLE `tb_konten`
  ADD CONSTRAINT `fk_konten_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_kritik_saran`
--
ALTER TABLE `tb_kritik_saran`
  ADD CONSTRAINT `fk_kritik_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `tb_pemesanan` (`id_pemesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tb_log_aktivitas`
--
ALTER TABLE `tb_log_aktivitas`
  ADD CONSTRAINT `fk_log_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `tb_notifikasi_email`
--
ALTER TABLE `tb_notifikasi_email`
  ADD CONSTRAINT `fk_notif_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `tb_pemesanan` (`id_pemesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tb_pembatalan`
--
ALTER TABLE `tb_pembatalan`
  ADD CONSTRAINT `fk_pembatalan_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembatalan_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `tb_pemesanan` (`id_pemesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_pembayaran`
--
ALTER TABLE `tb_pembayaran`
  ADD CONSTRAINT `fk_bayar_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bayar_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `tb_pemesanan` (`id_pemesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_pemesanan`
--
ALTER TABLE `tb_pemesanan`
  ADD CONSTRAINT `fk_pemesanan_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pemesanan_tamu` FOREIGN KEY (`id_tamu`) REFERENCES `tb_tamu` (`id_tamu`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_pengaturan`
--
ALTER TABLE `tb_pengaturan`
  ADD CONSTRAINT `fk_pengaturan_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_pengumuman`
--
ALTER TABLE `tb_pengumuman`
  ADD CONSTRAINT `fk_pengumuman_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE;

--
-- Constraints for table `tb_tipe_fasilitas`
--
ALTER TABLE `tb_tipe_fasilitas`
  ADD CONSTRAINT `fk_tf_fasilitas` FOREIGN KEY (`id_fasilitas_kamar`) REFERENCES `tb_fasilitas_kamar` (`id_fasilitas_kamar`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tf_tipe` FOREIGN KEY (`id_tipe`) REFERENCES `tb_tipe_kamar` (`id_tipe`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tb_tipe_kamar`
--
ALTER TABLE `tb_tipe_kamar`
  ADD CONSTRAINT `fk_tipe_admin` FOREIGN KEY (`id_admin`) REFERENCES `tb_admin` (`id_admin`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tipe_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `tb_kategori_kamar` (`id_kategori`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
