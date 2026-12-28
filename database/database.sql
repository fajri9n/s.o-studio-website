-- Database: barbershop_db
-- Platform: MySQL 5.7+ / MariaDB 10.4+ (XAMPP)
-- Brand: S.O Barbershop & Tattoo

CREATE DATABASE IF NOT EXISTS `barbershop_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `barbershop_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `schedules`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `barbers`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `gallery`;
DROP TABLE IF EXISTS `testimonials`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel users (Pelanggan, Admin, Super Admin)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'admin', 'super_admin') NOT NULL DEFAULT 'customer',
  `address` TEXT NULL,
  `email_verified_at` DATETIME NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel barbers (Barber & Tattoo Artist)
CREATE TABLE `barbers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `specialty` VARCHAR(150) NOT NULL,
  `experience_years` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `bio` TEXT NULL,
  `photo` VARCHAR(255) NULL,
  `phone` VARCHAR(25) NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel services (Layanan Barbershop & Tattoo)
CREATE TABLE `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `category` VARCHAR(60) NOT NULL DEFAULT 'Barbershop',
  `description` TEXT NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 45,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel schedules (Jadwal kerja per artist/barber per hari: 1=Senin .. 7=Minggu)
CREATE TABLE `schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `barber_id` INT UNSIGNED NOT NULL,
  `day_of_week` TINYINT UNSIGNED NOT NULL COMMENT '1=Senin, 2=Selasa, 3=Rabu, 4=Kamis, 5=Jumat, 6=Sabtu, 7=Minggu',
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `slot_interval` SMALLINT UNSIGNED NOT NULL DEFAULT 30 COMMENT 'Interval slot dalam menit',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_schedules_barber_day` (`barber_id`, `day_of_week`),
  CONSTRAINT `fk_schedules_barber`
    FOREIGN KEY (`barber_id`) REFERENCES `barbers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel bookings
CREATE TABLE `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `barber_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  `booking_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `total_price` DECIMAL(12,2) NOT NULL,
  `notes` TEXT NULL,
  `status` ENUM('Menunggu', 'Dikonfirmasi', 'Ditolak', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  `admin_note` TEXT NULL,
  `cancelled_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_bookings_code` (`booking_code`),
  KEY `idx_bookings_user` (`user_id`),
  KEY `idx_bookings_barber_date` (`barber_id`, `booking_date`),
  KEY `idx_bookings_service` (`service_id`),
  KEY `idx_bookings_status` (`status`),
  CONSTRAINT `fk_bookings_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_barber`
    FOREIGN KEY (`barber_id`) REFERENCES `barbers` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_service`
    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel payments
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `method` ENUM('Tunai', 'Transfer Bank', 'QRIS') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `proof_image` VARCHAR(255) NULL,
  `sender_name` VARCHAR(100) NULL,
  `payment_note` TEXT NULL,
  `status` ENUM('Belum Dibayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak', 'Dikembalikan') NOT NULL DEFAULT 'Belum Dibayar',
  `verified_by` INT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `admin_note` TEXT NULL,
  `paid_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_payments_booking` (`booking_id`),
  KEY `idx_payments_status` (`status`),
  KEY `idx_payments_verified_by` (`verified_by`),
  CONSTRAINT `fk_payments_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_verifier`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel settings (Pengaturan Website & Pembayaran)
CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel gallery (Foto tempat, hasil haircut & karya tattoo)
CREATE TABLE `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(120) NOT NULL,
  `category` ENUM('tempat', 'haircut', 'tattoo') NOT NULL DEFAULT 'haircut',
  `image_path` VARCHAR(255) NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel testimonials (Ulasan pelanggan)
CREATE TABLE `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_role` VARCHAR(80) NOT NULL DEFAULT 'Pelanggan Setia',
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `comment` TEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_user` (`user_id`),
  CONSTRAINT `fk_testimonials_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL (SEED DATA)
-- Password default akun:
-- Super Admin : superadmin@sobarber.id / superadmin123
-- Admin       : admin@sobarber.id / admin123
-- Pelanggan   : budi@example.com / pelanggan123
-- ============================================================

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `role`, `address`, `email_verified_at`, `is_active`) VALUES
(1, 'Super Admin S.O Studio', 'superadmin@sobarber.id', '081234567890', '$2y$10$2x5c8ckJNfEVPCWM5JnIVutyr8zN5cPCgi5wadJFPXOWlc2mjxukW', 'super_admin', 'Jl. Kemang Raya No. 88, Jakarta Selatan', NOW(), 1),
(2, 'Admin Operasional S.O', 'admin@sobarber.id', '081234567891', '$2y$10$DT5KfzhuCcAk3VB8IPMVReTQA9ltH/su8Uop0k380A0zfR2MK8U9W', 'admin', 'Jl. Kemang Raya No. 88, Jakarta Selatan', NOW(), 1),
(3, 'Budi Santoso', 'budi@example.com', '081298765432', '$2y$10$FDt2mK9DpBkZturVbFjOdOR//CwzhZTWak8dOq40BFSV7cxpovgpK', 'customer', 'Jl. Melati Indah No. 14, Jakarta Selatan', NOW(), 1);

INSERT INTO `barbers` (`id`, `name`, `specialty`, `experience_years`, `bio`, `photo`, `phone`, `is_featured`, `is_active`) VALUES
(1, 'Raka Pratama', 'Master Barber — Skin Fade, Textured Crop & Hot Towel Shave', 7, 'Master barber berpengalaman lebih dari 7 tahun dengan presisi tinggi pada gaya potongan modern maupun klasik serta perawatan jenggot yang rapi.', 'assets/images/barber-1.jpg', '081311112222', 1, 1),
(2, 'Dimas Prakoso', 'Senior Barber — Classic Pompadour, Scissor Cut & Beard Sculpting', 5, 'Spesialis potongan gunting klasik dan tata rambut executive dengan perhatian penuh pada proporsi wajah dan kenyamanan tamu.', 'assets/images/barber-2.jpg', '081322223333', 1, 1),
(3, 'Kenzou Mahesa', 'Lead Tattoo Artist — Fine Line, Blackwork & Black-Grey Realism', 8, 'Tattoo artist profesional dengan keahlian desain custom fine-line, blackwork geometris, dan realisme monokrom berstandar sterilisasi medis.', 'assets/images/tattoo-artist.jpg', '081333334444', 1, 1);

INSERT INTO `services` (`id`, `name`, `category`, `description`, `price`, `duration_minutes`, `is_featured`, `is_active`) VALUES
(1, 'Signature Haircut & Styling', 'Barbershop', 'Konsultasi gaya rambut personal, potong rambut presisi, keramas premium, pijat relaksasi, dan styling pomade.', 85000.00, 45, 1, 1),
(2, 'Premium Skin Fade & Crop', 'Barbershop', 'Teknik gradasi super halus (zero/skin fade) disesuaikan struktur kepala, lengkap dengan hair wash dan finishing.', 95000.00, 45, 1, 1),
(3, 'Gentleman Cut & Hot Towel Shave', 'Barbershop', 'Paket grooming lengkap: potong rambut signature, cukur jenggot dengan handuk uap hangat, dan soothing balm.', 140000.00, 60, 1, 1),
(4, 'Minimalist & Fine Line Tattoo', 'Tattoo', 'Tattoo minimalis atau fine-line presisi (ukuran kecil hingga 7 cm) dengan jarum cartridge steril sekali pakai dan tinta impor.', 450000.00, 90, 1, 1),
(5, 'Custom Blackwork & Geometric Tattoo', 'Tattoo', 'Karya tattoo custom bergaya blackwork, ornamental, atau geometris (ukuran 8–15 cm) termasuk sesi konsultasi desain.', 850000.00, 120, 1, 1),
(6, 'Black & Grey Realism Session', 'Tattoo', 'Pengerjaan tattoo detail realisme dan gradasi shading mendalam oleh Lead Tattoo Artist di ruang privat steril.', 1500000.00, 180, 1, 1),
(7, 'Beard Sculpt & Hot Towel', 'Grooming', 'Perapihan serta pembentukan garis jenggot dan kumis presisi menggunakan pisau cukur higienis dan terapi handuk hangat.', 60000.00, 30, 0, 1),
(8, 'Scalp Detox & Relaxation', 'Treatment', 'Perawatan kulit kepala menyegarkan untuk membersihkan residu styling dan meredakan ketegangan dengan pijatan bahu.', 95000.00, 45, 0, 1),
(9, 'Tattoo Consultation & Custom Sketch', 'Tattoo', 'Sesi konsultasi konsep desain custom, pengukuran anatomi tubuh, serta estimasi sesi pengerjaan bersama artist.', 150000.00, 45, 0, 1);

-- Jadwal kerja tim (1=Senin .. 7=Minggu)
INSERT INTO `schedules` (`barber_id`, `day_of_week`, `start_time`, `end_time`, `slot_interval`, `is_active`) VALUES
(1, 1, '10:00:00', '21:00:00', 30, 1),
(1, 2, '10:00:00', '21:00:00', 30, 1),
(1, 3, '10:00:00', '21:00:00', 30, 1),
(1, 4, '10:00:00', '21:00:00', 30, 1),
(1, 5, '13:00:00', '22:00:00', 30, 1),
(1, 6, '10:00:00', '22:00:00', 30, 1),
(1, 7, '10:00:00', '20:00:00', 30, 1),
(2, 1, '10:00:00', '21:00:00', 30, 1),
(2, 2, '10:00:00', '21:00:00', 30, 1),
(2, 3, '10:00:00', '21:00:00', 30, 1),
(2, 4, '10:00:00', '21:00:00', 30, 1),
(2, 5, '13:00:00', '22:00:00', 30, 1),
(2, 6, '10:00:00', '22:00:00', 30, 1),
(3, 1, '11:00:00', '21:00:00', 45, 1),
(3, 2, '11:00:00', '21:00:00', 45, 1),
(3, 3, '11:00:00', '21:00:00', 45, 1),
(3, 4, '11:00:00', '21:00:00', 45, 1),
(3, 5, '13:00:00', '22:00:00', 45, 1),
(3, 6, '11:00:00', '22:00:00', 45, 1),
(3, 7, '11:00:00', '20:00:00', 45, 1);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('shop_name', 'S.O Barbershop & Tattoo'),
('shop_slogan', 'Precision Cuts. Eternal Ink.'),
('shop_short_desc', 'Studio eksklusif yang memadukan seni pangkas rambut presisi dan karya tattoo artistik berstandar sterilisasi medis dalam atmosfer privat yang elegan.'),
('about_profile', 'S.O Barbershop & Tattoo adalah destinasi grooming dan seni rajah tubuh berkonsep modern-luxury. Di bawah satu atap berdesain monokrom-chrome yang tenang dan privat, kami menghadirkan potongan rambut berpresisi tinggi sekaligus karya tattoo custom yang dikerjakan dengan standar higienis tertinggi.'),
('about_history', 'Berangkat dari kecintaan terhadap detail estetika maskulin dan seni visual permanen, S.O Barbershop & Tattoo dibangun sebagai ruang di mana ketajaman pisau barber bertemu dengan kehalusan jarum artist—memberikan pengalaman studio tanpa terburu-buru melalui sistem reservasi terjadwal.'),
('about_vision', 'Menjadi studio Barbershop & Tattoo terdepan yang dikenal atas presisi karya, standar sterilisasi tanpa kompromi, dan pengalaman tamu yang berkelas.'),
('about_mission', '1. Menghadirkan potongan rambut dan desain tattoo custom yang disesuaikan dengan karakter unik setiap klien.\n2. Menjaga sterilisasi peralatan barbershop dan penggunaan jarum cartridge serta tinta tattoo berstandar medis sekali pakai.\n3. Memberikan privasi, kenyamanan lounge, dan kemudahan booking online yang tepat waktu.'),
('address', 'Jl. Kemang Raya No. 88, Bangka, Mampang Prapatan, Jakarta Selatan 12730'),
('whatsapp', '6281234567890'),
('instagram', '@s.o.barbertattoo'),
('tiktok', '@s.o.barbertattoo'),
('email', 'concierge@sobarbertattoo.id'),
('opening_hours', 'Senin - Minggu: 10.00 - 22.00 WIB'),
('maps_embed_url', 'https://www.google.com/maps?q=Kemang+Raya+Jakarta+Selatan&output=embed'),
('bank_name', 'Bank BCA'),
('bank_account_number', '5420889911'),
('bank_account_name', 'S.O Barbershop & Tattoo Studio'),
('qris_image', 'assets/images/qris-placeholder.png'),
('qris_note', 'Scan kode QRIS di atas melalui aplikasi e-wallet atau mobile banking Anda, lalu unggah bukti pembayaran sesuai nominal tagihan.');

INSERT INTO `gallery` (`title`, `category`, `image_path`, `description`, `is_active`) VALUES
('Main Atelier S.O Barbershop & Tattoo', 'tempat', 'assets/images/studio-hero.jpg', 'Ruang studio obsidian beraksen chrome dengan kursi barber kulit dan bilik tattoo privat.', 1),
('Private Lounge & Wash Station', 'tempat', 'assets/images/interior-1.jpg', 'Area tunggu tenang dan wash station ergonomis sebelum sesi grooming atau tattoo.', 1),
('Modern Skin Fade & Textured Crop', 'haircut', 'assets/images/haircut-1.jpg', 'Potongan skin fade rapi dengan tekstur atas natural oleh Master Barber Raka Pratama.', 1),
('Classic Gentleman Pompadour', 'haircut', 'assets/images/haircut-2.jpg', 'Gaya belah samping klasik lengkap dengan perapihan jenggot presisi.', 1),
('Hot Towel Shave Ritual', 'haircut', 'assets/images/haircut-3.jpg', 'Perawatan cukur handuk uap hangat dengan peralatan steril dan aftershave premium.', 1),
('Fine Line & Geometric Blackwork', 'tattoo', 'assets/images/tattoo-work-1.jpg', 'Karya tattoo fine-line dan geometris presisi dengan tinta hitam pekat di area lengan.', 1),
('Custom Black & Grey Studio Session', 'tattoo', 'assets/images/tattoo-work-2.jpg', 'Proses pengerjaan tattoo oleh Lead Artist dengan standar sterilisasi cartridge sekali pakai.', 1);

INSERT INTO `testimonials` (`customer_name`, `customer_role`, `rating`, `comment`, `is_active`) VALUES
('Andi Mahendra', 'Creative Director', 5, 'Konsep tempatnya elegan banget, gelap tapi bersih dan mewah. Sekali datang bisa sekalian skin fade sama konsultasi tattoo custom.', 1),
('Fajar Nugroho', 'Entrepreneur', 5, 'Standar kebersihan ruang tattoo-nya top, jarum dibuka baru di depan kita. Potongan rambutnya juga selalu konsisten rapi.', 1),
('Reza Pahlevi', 'Arsitek', 5, 'Booking online gampang, tinggal pilih barber atau tattoo artist dan jam kosong. Pembayaran QRIS langsung diverifikasi admin.', 1);
