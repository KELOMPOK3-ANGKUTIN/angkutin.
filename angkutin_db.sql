-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 18 Des 2026 pada 17.32
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `angkutin_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin_password_reset_logs`
--

CREATE TABLE `admin_password_reset_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(11) NOT NULL,
  `target_user_id` int(11) NOT NULL,
  `status_proses` enum('berhasil_dikirim','gagal_kirim','ditolak') NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `admin_password_reset_logs`
--

INSERT INTO `admin_password_reset_logs` (`id`, `admin_id`, `target_user_id`, `status_proses`, `keterangan`, `created_at`) VALUES
(1, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 13:59:37'),
(2, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 13:59:45'),
(3, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 13:59:53'),
(4, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 14:09:01'),
(5, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 14:09:10'),
(6, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 14:27:07'),
(7, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 14:27:15'),
(8, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 14:32:45'),
(9, 1, 9, 'gagal_kirim', 'SMTP belum dikonfigurasi.', '2026-12-18 14:32:54'),
(10, 1, 9, 'berhasil_dikirim', 'Tautan reset 15 menit dikirim ke email akun.', '2026-12-18 14:39:18');

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `purpose` enum('otp','admin_link') NOT NULL DEFAULT 'otp',
  `otp_hash` varchar(255) DEFAULT NULL,
  `token_hash` varchar(255) DEFAULT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `max_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `requested_by_admin_id` int(11) DEFAULT NULL,
  `request_ip` varchar(45) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `otp_verified_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `purpose`, `otp_hash`, `token_hash`, `attempts`, `max_attempts`, `requested_by_admin_id`, `request_ip`, `expires_at`, `otp_verified_at`, `used_at`, `created_at`) VALUES
(1, 9, 'admin_link', NULL, '8492e7723edbadc11531c9186ea649406a843a16288f6b3d14549b756c456439', 0, 5, 1, '::1', '2026-12-18 21:54:03', NULL, '2026-12-18 21:40:36', '2026-12-18 14:39:03'),
(2, 9, 'otp', '$2y$10$3H8sP/bN4xaqMCRz9EDd1.mRbKnje.PM.qz9b63.7ZwPtmBjEmyzm', '65a4490425e5ba3ac06719b99751902f654f950d1346b496fe1c2cdeb6d2008b', 0, 5, NULL, '::1', '2026-12-18 21:50:16', '2026-12-18 21:40:16', '2026-12-18 21:40:36', '2026-12-18 14:39:34'),
(3, 9, 'otp', '$2y$10$ld0C8PHlxzDfDroV55yswOIqq2u.YoiHoCnHnnzCB4H50ysV7fytu', NULL, 0, 5, NULL, '::1', '2026-12-18 21:49:28', NULL, NULL, '2026-12-18 14:44:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `nomor_whatsapp` varchar(20) NOT NULL,
  `alamat_penjemputan` text NOT NULL,
  `alamat_tujuan` text NOT NULL,
  `tanggal_angkut` date NOT NULL,
  `jarak_km` decimal(10,2) NOT NULL,
  `kendaraan` varchar(100) NOT NULL,
  `catatan` text DEFAULT NULL,
  `estimasi_biaya` decimal(12,2) NOT NULL,
  `status_pembayaran` varchar(30) NOT NULL DEFAULT 'menunggu',
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','terkonfirm','diproses','selesai','dibatalkan','ditolak_kurir') NOT NULL DEFAULT 'menunggu',
  `alasan_penolakan` text DEFAULT NULL,
  `dibatalkan_oleh` enum('admin','kurir') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `kurir_id` int(11) DEFAULT NULL,
  `foto_bukti` varchar(255) DEFAULT NULL,
  `selesai_pada` datetime DEFAULT NULL,
  `kurir_lat` decimal(10,7) DEFAULT NULL,
  `kurir_lng` decimal(10,7) DEFAULT NULL,
  `lokasi_diperbarui_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id`, `user_id`, `nama_pelanggan`, `nomor_whatsapp`, `alamat_penjemputan`, `alamat_tujuan`, `tanggal_angkut`, `jarak_km`, `kendaraan`, `catatan`, `estimasi_biaya`, `status_pembayaran`, `bukti_pembayaran`, `status`, `alasan_penolakan`, `dibatalkan_oleh`, `created_at`, `kurir_id`, `foto_bukti`, `selesai_pada`, `kurir_lat`, `kurir_lng`, `lokasi_diperbarui_pada`) VALUES
(2, 3, 'Garou', '087787634289', 'sanding 1', 'sanding 2', '2026-10-14', 1.00, 'Truk Fuso', 'semua barang rumah', 512000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-14 07:30:22', NULL, NULL, NULL, NULL, NULL, NULL),
(3, 2, 'Karyadi', '087776423180', 'Toko mabel', 'Smkn 1 GnPutri', '2026-10-14', 6.00, 'Truk Engkel', 'MEja & kursi', 217000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-14 16:31:00', NULL, NULL, NULL, NULL, NULL, NULL),
(4, 2, 'arya', '089865436278', 'ragunan', 'rumah', '2026-10-14', 12.00, 'Pickup', 'Opet (benda hidup)', 160000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-14 16:38:58', NULL, NULL, NULL, NULL, NULL, NULL),
(5, 2, 'arya', '089865436278', 'ragunan', 'rumah', '2026-10-14', 12.00, 'Pickup', 'Opet (benda hidup)', 160000.00, 'menunggu', NULL, 'dibatalkan', 'Bukti pembayaran tidak valid atau buram.', 'admin', '2026-10-14 16:39:52', 5, NULL, NULL, NULL, NULL, NULL),
(7, 2, 'test2', '08965374738', 'test', 'test', '2026-10-15', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'selesai', NULL, NULL, '2026-10-14 17:13:22', 5, 'uploads/bukti_pesanan/8e4032b3d420020746e9a503f3406501.jpg', '2026-10-19 10:35:51', NULL, NULL, NULL),
(9, 2, 'tets', '089626362787', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 14:55:19', NULL, NULL, NULL, NULL, NULL, NULL),
(10, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 15:01:20', NULL, NULL, NULL, NULL, NULL, NULL),
(11, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 15:01:31', NULL, NULL, NULL, NULL, NULL, NULL),
(12, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 15:01:49', NULL, NULL, NULL, NULL, NULL, NULL),
(13, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 15:01:56', NULL, NULL, NULL, NULL, NULL, NULL),
(14, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 15:02:12', NULL, NULL, NULL, NULL, NULL, NULL),
(15, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Bukti pembayaran tidak valid atau buram.', 'admin', '2026-10-25 15:02:20', 5, NULL, NULL, NULL, NULL, NULL),
(16, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 15:02:26', NULL, NULL, NULL, NULL, NULL, NULL),
(17, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-10-25 15:02:32', NULL, NULL, NULL, NULL, NULL, NULL),
(18, 2, 'test', '082937761722', 'test', 'test', '2026-10-25', 10.00, 'Pickup', 'test', 150000.00, 'menunggu', NULL, 'dibatalkan', 'Bukti pembayaran tidak valid atau buram.', 'admin', '2026-10-25 15:02:38', 5, NULL, NULL, NULL, NULL, NULL),
(20, 2, 'esall', '089631707900', 'jl indocement, gang prihatin, gunungputri selatan, rt 02 rw 02', 'smkn 1', '2026-11-03', 91.00, 'Truk Fuso', 'kaca', 1592000.00, 'menunggu', NULL, 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-11-03 07:38:01', NULL, NULL, NULL, NULL, NULL, NULL),
(21, 2, 'esall', '089631707900', 'jl indocement, gang prihatin, gunungputri selatan, rt 02 rw 02', 'smkn 1', '2026-11-03', 1.00, 'Pickup', 'kaca', 105000.00, 'diunggah', 'uploads/bukti_pembayaran/09b3f8c090eb7539e8c1f18ab9f2f7c0.jpg', 'selesai', NULL, NULL, '2026-11-03 07:41:00', 5, 'uploads/bukti_pesanan/418fdb71559ddacf7b02aaa94525d254.jpg', '2026-11-06 20:04:29', NULL, NULL, NULL),
(22, 2, 'tes', '089631707900', 'Gedung Serbaguna TLV Centre, Jalan Kereta Kencana I, Rawa Mekar Jaya, Serpong, Tangerang Selatan, Banten, 15310, Indonesia', 'RW 09, Pondok Labu, Cilandak, Jakarta Selatan, Daerah Khusus Ibukota Jakarta, 12450, Indonesia', '2026-11-05', 23.40, 'Truk Fuso', '', 780800.00, 'diunggah', 'uploads/bukti_pembayaran/2fc00179dd71aee4a7fcdad55c5b56a3.png', 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-11-05 02:17:52', NULL, NULL, NULL, NULL, NULL, NULL),
(23, 2, 'tets', '089631707900', 'Pasir Angin, Megamendung, Bogor, Jawa Barat, 16770, Indonesia', 'Cikutamahi, Cariu, Bogor, Jawa Barat, 16840, Indonesia', '2026-11-06', 74.10, 'Truk Fuso', 'meja', 1389200.00, 'menunggu', NULL, 'selesai', NULL, NULL, '2026-11-06 13:02:32', 5, 'uploads/bukti_pesanan/9a40ed9142d61059a3d69ad702a8c8a4.png', '2026-11-14 16:51:58', NULL, NULL, NULL),
(24, 2, 'Lukman Nurhidayat', '089631707900', 'Poris Jaya, Batuceper, Tangerang, Banten, 15122, Indonesia', 'Jalan Gunung Sahari Raya, RW 02, Senen, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10460, Indonesia', '2026-11-06', 23.00, 'Pickup', 'lemari', 215000.00, 'diunggah', 'uploads/bukti_pembayaran/d7c63b70d446cdd7fd915c29e48fe056.png', 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-11-06 15:11:38', NULL, NULL, NULL, NULL, NULL, NULL),
(25, 2, 'Lukman Nurhidayat', '089631707900', 'Balaraja, Sukamulya, Kabupaten Tangerang, Banten, 15530, Indonesia', 'Jalan Puri Beta 2, Puri Beta 2, Larangan Utara, Larangan, Tangerang, Banten, 15154, Indonesia', '2026-11-06', 42.10, 'Truk Fuso', 'lemari', 1005200.00, 'diunggah', 'uploads/bukti_pembayaran/13ab5244fb5421aa55468871cebcca32.png', 'selesai', NULL, NULL, '2026-11-06 15:12:43', 5, 'uploads/bukti_pesanan/c2ba0c5d99aeece942f64aa536dd9c44.png', '2026-11-06 22:17:47', NULL, NULL, NULL),
(26, 6, 'Fia', '088726718812', 'Sentul City, Citaringgul, Babakan Madang, Bogor, Jawa Barat, 16810, Indonesia', 'Karadenan, Cibinong, Bogor, Jawa Barat, 16913, Indonesia', '2026-11-07', 12.60, 'Engkel Double', 'kursi', 363400.00, 'diunggah', 'uploads/bukti_pembayaran/4d112a057ad5602fe259641d93ffe5a1.jpg', 'dibatalkan', 'Pesanan gagal: tanggal angkut telah terlewat sebelum pesanan diselesaikan.', NULL, '2026-11-06 23:57:40', 5, NULL, NULL, NULL, NULL, NULL),
(27, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/f9df9cc3ad9d65860ae79e123fe2773e.jpg', 'menunggu', NULL, NULL, '2026-11-24 06:54:05', NULL, NULL, NULL, NULL, NULL, NULL),
(28, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/c05cddd5db7a92eb553c1988d3fc50a1.jpg', 'menunggu', NULL, NULL, '2026-11-24 06:54:05', NULL, NULL, NULL, NULL, NULL, NULL),
(29, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/0fd259fb438b66fb1e83617161a66d82.jpg', 'selesai', NULL, NULL, '2026-11-24 06:54:06', 5, 'uploads/bukti_pesanan/88228b8b9b575d04e73b416c3d275336.jpg', '2026-11-24 13:59:35', NULL, NULL, NULL),
(30, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/fc7d81097e9ce2bddbdd4398ece360f1.jpg', 'dibatalkan', 'Dibatalkan oleh pelanggan', NULL, '2026-11-24 06:54:06', NULL, NULL, NULL, NULL, NULL, NULL),
(31, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/e9d4fa6c9c43edfd2f88f46102d6c0e0.jpg', 'dibatalkan', 'Dibatalkan oleh pelanggan', NULL, '2026-11-24 06:54:06', NULL, NULL, NULL, NULL, NULL, NULL),
(32, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/03e15ed944365e0684d1639b7397574f.jpg', 'menunggu', NULL, NULL, '2026-11-24 06:54:06', NULL, NULL, NULL, NULL, NULL, NULL),
(33, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/e321ca24a741d60079496b3d74637c63.jpg', 'diproses', NULL, NULL, '2026-11-24 06:54:06', 5, NULL, NULL, -6.4720941, 106.8921987, '2026-12-18 23:03:02'),
(34, 6, 'ahmad', '087787345529', 'Gang Yuda, Balonggede, Regol, Kota Bandung, Jawa Barat, 40252, Indonesia', 'Independent Research & Advisory Indonesia, 3, Jalan Cikini Raya, RW 01, Cikini, Menteng, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10330, Indonesia', '2029-02-28', 156.40, 'Pickup', 'pemindahan kekuasaan', 882000.00, 'diunggah', 'uploads/bukti_pembayaran/f9354482a7c2cad98e7f898a624863b7.jpg', 'selesai', NULL, NULL, '2026-11-24 06:54:06', 5, 'uploads/bukti_pesanan/5c8bde86692ba1e0d35bff87babee72a.png', '2026-11-28 16:58:28', -6.4716163, 106.8920794, '2026-11-28 16:58:19'),
(35, 6, 'Lukman', '08928372382921', 'Sukmajaya, Depok, Jawa Barat, 16412, Indonesia', 'Cijayanti, Babakan Madang, Bogor, Jawa Barat, 16810, Indonesia', '2026-11-25', 29.80, 'Pickup', 'Gelas Kaca', 249000.00, 'diunggah', 'uploads/bukti_pembayaran/f00f97cd5c008e8f246defaa061c1962.png', 'selesai', NULL, NULL, '2026-11-25 13:35:39', 5, 'uploads/bukti_pesanan/1146882c8a3d74f97a228cae252052cc.jpg', '2026-11-26 08:34:32', NULL, NULL, NULL),
(36, 6, 'Lukman nur', '0392381923783712', 'Jalan Sasmita, Gerendeng, Karawaci, Tangerang, Banten, 15520, Indonesia', 'RW 11, Kebon Kacang, Tanah Abang, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10240, Indonesia', '2026-11-25', 27.00, 'Pickup', 'televisi', 235000.00, 'diunggah', 'uploads/bukti_pembayaran/53546ccd8f3002f90fc1eb3a793cc3a2.png', 'dibatalkan', 'Pesanan gagal: tanggal angkut telah terlewat sebelum pesanan diselesaikan.', NULL, '2026-11-25 13:38:58', 5, NULL, NULL, NULL, NULL, NULL),
(37, 6, 'alip', '089876543145', 'Jalan Benteng Jaya, Sukarasa, Tangerang, Banten, 15112, Indonesia', 'Jalan Pejambon, RW 01, Gambir, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10110, Indonesia', '2026-11-26', 27.00, 'Truk Fuso', '', 824000.00, 'diunggah', 'uploads/bukti_pembayaran/1d7e9f2a09d6bcb93b38001d17c54afd.png', 'selesai', NULL, NULL, '2026-11-26 14:59:04', 5, 'uploads/bukti_pesanan/5920b50524a5f16767cc87a58a94e3b7.jpg', '2026-11-27 22:19:07', NULL, NULL, NULL),
(38, 6, 'gais', '920381203183', 'Jalan Haji Ridan, Poris Plawad Indah, Cipondoh, Tangerang, Banten, 15119, Indonesia', 'Villa Taman Kartini, Rawasemut, Margahayu, Bekasi, Jawa Barat, 17113, Indonesia', '2026-11-28', 48.60, 'Pickup', 'laptop', 343000.00, 'diunggah', 'uploads/bukti_pembayaran/33bb4845a562a69550fe2a58d79364f8.png', 'selesai', NULL, NULL, '2026-11-28 09:54:09', 5, 'uploads/bukti_pesanan/2f7b6146895dd5fa1984082ae61d245f.png', '2026-11-28 16:58:53', -6.4720876, 106.8921818, '2026-11-28 16:58:40'),
(39, 8, 'arya', '0881677890', 'Jalan Jonggol Dayeuh, Sukasirna, Jonggol, Bogor, Jawa Barat, 16830, Indonesia', 'Proton, 47, Jalan Raya Citayam, Depok, Pancoran Mas, Depok, Jawa Barat, 16439, Indonesia', '2026-11-30', 36.00, 'Truk Fuso', '', 932000.00, 'diunggah', 'uploads/bukti_pembayaran/0d3769618696cac21d18f3f432cd9cd4.jpg', 'dibatalkan', 'Pesanan gagal: tanggal pengangkutan telah terlewat.', NULL, '2026-11-30 01:31:32', NULL, NULL, NULL, NULL, NULL, NULL),
(40, 6, 'rivan', '893092830934', 'Jalan Jenderal Sudirman, Tanah Tinggi, Tangerang, Banten, 15119, Indonesia', 'Villa Taman Kartini, Rawa Panjang, Kayuringinjaya, Bekasi, Jawa Barat, 17113, Indonesia', '2026-12-18', 49.60, 'Truk Engkel', 'sepeda', 522200.00, 'diunggah', 'uploads/bukti_pembayaran/5d45f76c004e20c795f291ee1b6d2958.jpg', 'terkonfirm', NULL, NULL, '2026-12-18 10:27:52', 5, NULL, NULL, NULL, NULL, NULL),
(41, 6, 'ikky', '009809438278237', 'Ratujaya, Cipayung, Depok, Jawa Barat, 16439, Indonesia', 'Gang Haji Mamad, Pamoyanan, Bogor Selatan, Bogor, Jawa Barat, 16136, Indonesia', '2027-01-09', 31.40, 'Truk Engkel', '', 394800.00, 'diunggah', 'uploads/bukti_pembayaran/fc63c7aa1abc1fe0b05d9d6ba5dfd5c9.jpg', 'terkonfirm', NULL, NULL, '2026-12-18 10:29:14', 5, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `ulasan`
--

CREATE TABLE `ulasan` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `pesan` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `ulasan`
--

INSERT INTO `ulasan` (`id`, `user_id`, `rating`, `pesan`, `created_at`) VALUES
(2, 2, 5, 'mantap banget min jasa nya ,,rekomen banget buat yang mau pindah rumah trus barang nya banhyak,jasa nya juga murah anjayyy', '2026-10-19 07:32:59'),
(3, 2, 5, '👌👌👌👌👌', '2026-10-19 07:35:07'),
(4, 2, 5, '🎉🎉🎉🎉🎉', '2026-10-19 07:35:27'),
(5, 6, 5, 'seru banget', '2026-11-24 06:55:46'),
(6, 6, 4, 'halo man', '2026-11-26 01:07:37');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('pelanggan','admin','kurir') NOT NULL DEFAULT 'pelanggan',
  `status_akun` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `bio` text DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `session_version` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `status_akun`, `created_at`, `bio`, `foto_profil`, `session_version`) VALUES
(1, 'Lukman Nurhidayat', 'lukman@gmail.com', '$2y$10$Roxgo3zNC6EoaJGLlLdOA.CE1GmARNwIdOb/35e2uaRbh6V0jEwPa', 'admin', 'aktif', '2026-10-13 23:20:59', 'sungkem ke admin', 'uploads/foto_profil/25dde52874bec5f50b102771b27bb123.jpg', 1),
(2, 'smkn 1', 'skiel@gmail.com', '$2y$10$GjDegJZkembU4z0zw3/YHeew8aSraDtSVgcKwYvhjMnc/Rhln2tTm', 'pelanggan', 'aktif', '2026-10-14 07:21:40', NULL, NULL, 1),
(3, 'Garou', 'iuagfkjsviluzsviu@gmail.com', '$2y$10$6jpe9/miwxqfhM0vypMfC.TsJ2E7bg1cluUGlzA42yrHhzhu0fHTq', 'pelanggan', 'aktif', '2026-10-14 07:28:37', NULL, NULL, 1),
(4, 'suci', 'suci@gmail.com', '$2y$10$jHnzEu3xMX68b/lDQckGOeMUgOkI07BijgNPYKiflp/ggALzNIkNe', 'pelanggan', 'aktif', '2026-10-15 01:16:29', NULL, NULL, 1),
(5, 'Kurir 1', 'kurir@gmail.com', '$2y$10$n3kwDvjS2Wo7zvZsVFkloumXCY9egBlyk0O6NvDEBXZpAOt/Vh99K', 'kurir', 'aktif', '2026-10-19 01:55:40', 'siap melayani', 'uploads/foto_profil/0ba351df421af74db8e02aec9e720640.jpg', 1),
(6, 'Fia', 'Fia@gmail.com', '$2y$10$rIHLsq9ry5gtZz9PALw7Ju6ufSkvGDwhaVOHjwovAMgZthvfw.xW6', 'pelanggan', 'aktif', '2026-11-06 23:45:57', 'yoi', 'uploads/foto_profil/bd8ead0cd78584fa643f9bece0542fb2.png', 1),
(7, 'Rivan', 'rivan@gmail.com', '$2y$10$O/1z.W0ZeB.B7yPq0L8oFOJjQ3NCpbw5AJ6GeIjrKrVp4Nn5PQ.RG', 'pelanggan', 'aktif', '2026-11-14 08:56:08', NULL, NULL, 1),
(8, 'arya', 'arya@gmail.com', '$2y$10$53aQ15HLsfTSTudgjbDUcuvCGXPBVlEwLDSDjfmxWRkZRMy/8eQv6', 'pelanggan', 'aktif', '2026-11-24 07:00:58', NULL, NULL, 1),
(9, 'Gaisan', 'nurhidayatlukman78@gmail.com', '$2y$10$N7irEor147ALUAULqykzjezkfdvJ4y1XiOi2pAICIc8wzjGJ8/tg.', 'pelanggan', 'aktif', '2026-12-18 13:53:59', '', 'uploads/foto_profil/e392a069d6bd05db0179453e78773778.png', 2);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin_password_reset_logs`
--
ALTER TABLE `admin_password_reset_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_aprl_admin` (`admin_id`,`created_at`),
  ADD KEY `idx_aprl_target` (`target_user_id`,`created_at`);

--
-- Indeks untuk tabel `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pr_user_purpose` (`user_id`,`purpose`,`created_at`),
  ADD KEY `idx_pr_token_hash` (`token_hash`),
  ADD KEY `idx_pr_expires_at` (`expires_at`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pesanan_user` (`user_id`);

--
-- Indeks untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ulasan_created_at` (`created_at`),
  ADD KEY `fk_ulasan_user` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin_password_reset_logs`
--
ALTER TABLE `admin_password_reset_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `fk_ulasan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
