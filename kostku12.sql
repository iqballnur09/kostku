-- KostKu - database "kostku12" (versi dengan foto, booking, galeri)
-- Import: phpMyAdmin > tab Import > pilih file ini > Import. Aman di-import ulang (data kembali ke contoh).
-- Di hosting: hapus 2 baris CREATE DATABASE dan USE, buat database lewat panel hosting, pilih database itu, lalu import.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `kostku12` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `kostku12`;
DROP TABLE IF EXISTS `booking`; DROP TABLE IF EXISTS `foto_kost`; DROP TABLE IF EXISTS `pengaduan`; DROP TABLE IF EXISTS `kost`;
CREATE TABLE `kost` (`id` INT NOT NULL AUTO_INCREMENT, `nama` VARCHAR(100) DEFAULT NULL, `tipe` VARCHAR(10) DEFAULT NULL, `lokasi` VARCHAR(255) DEFAULT NULL, `harga` INT DEFAULT NULL, `kamar_total` INT DEFAULT NULL, `kamar_tersedia` INT DEFAULT NULL, `foto` VARCHAR(500) DEFAULT '', `deskripsi` TEXT, `fasilitas` TEXT, `peraturan` TEXT, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `foto_kost` (`id` INT NOT NULL AUTO_INCREMENT, `kost_id` INT DEFAULT NULL, `file` VARCHAR(255) DEFAULT NULL, PRIMARY KEY (`id`), KEY `kost_id` (`kost_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `pengaduan` (`id` INT NOT NULL AUTO_INCREMENT, `kost_id` INT DEFAULT NULL, `nama` VARCHAR(100) DEFAULT NULL, `kamar` VARCHAR(30) DEFAULT NULL, `judul` VARCHAR(120) DEFAULT NULL, `isi` TEXT, `status` VARCHAR(20) DEFAULT 'Baru', `tanggapan` TEXT, `dibuat` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `selesai_at` DATETIME DEFAULT NULL, `foto` VARCHAR(255) DEFAULT '', PRIMARY KEY (`id`), KEY `kost_id` (`kost_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `booking` (`id` INT NOT NULL AUTO_INCREMENT, `kost_id` INT DEFAULT NULL, `nama` VARCHAR(100) DEFAULT NULL, `hp` VARCHAR(20) DEFAULT NULL, `tanggal_masuk` DATE DEFAULT NULL, `durasi` INT DEFAULT NULL, `catatan` TEXT, `status` VARCHAR(20) DEFAULT 'Baru', `dibuat` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), KEY `kost_id` (`kost_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `kost` (`id`,`nama`,`tipe`,`lokasi`,`harga`,`kamar_total`,`kamar_tersedia`,`foto`,`deskripsi`,`fasilitas`,`peraturan`) VALUES
(1,'Kost Melati','Putri','Jl. Merdeka No. 12, Ungaran',650000,12,3,'','Kost bersih dan tenang, 10 menit dari kampus dan pasar. Cocok untuk mahasiswi dan karyawati.','Kasur,Lemari,WiFi,Kamar mandi dalam,Dapur bersama,Parkir motor','Jam malam 22.00\nTamu tidak boleh menginap\nDilarang merokok di dalam kamar\nBayar kost paling lambat tanggal 5'),
(2,'Kost Anggrek','Putra','Jl. Diponegoro No. 5, Ungaran',550000,8,0,'','Kamar luas dengan sirkulasi udara baik, dekat terminal dan pusat kuliner.','Kasur,Lemari,WiFi,Kamar mandi luar,Parkir motor','Jam malam 23.00\nDilarang membawa hewan peliharaan\nJaga kebersihan area bersama'),
(3,'Kost Cemara','Campur','Jl. Soekarno-Hatta No. 88, Ungaran',900000,20,7,'','Kost modern dengan AC dan kamar mandi dalam, ada area jemur dan ruang santai.','AC,Kasur,Lemari,WiFi,Kamar mandi dalam,Dapur bersama,Parkir mobil & motor,CCTV','Tamu lawan jenis hanya di ruang tamu\nListrik token terpisah\nDilarang membuat kebisingan setelah 22.00');
INSERT INTO `pengaduan` (`id`,`kost_id`,`nama`,`kamar`,`judul`,`isi`,`status`,`tanggapan`,`foto`) VALUES
(1,1,'Contoh Penghuni','A2','Keran kamar mandi bocor','Keran di kamar mandi menetes terus sejak kemarin.','Diproses','Teknisi akan datang besok pagi.',''),
(2,3,'Contoh Penghuni','B5','Lampu lorong mati','Lampu di lorong lantai 2 mati.','Baru',NULL,'');
INSERT INTO `booking` (`id`,`kost_id`,`nama`,`hp`,`tanggal_masuk`,`durasi`,`catatan`,`status`) VALUES
(1,1,'Calon Penghuni Contoh','081234567890',CURDATE() + INTERVAL 14 DAY,6,'Mohon info jam survei kamar.','Baru');
