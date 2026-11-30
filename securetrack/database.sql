CREATE DATABASE IF NOT EXISTS db_securetrack;
USE db_securetrack;

-- 1. Tabel Manajemen Pengguna
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('Administrator', 'Investigator', 'Petugas', 'Viewer') DEFAULT 'Petugas',
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel Security Report
CREATE TABLE laporan_keamanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_laporan VARCHAR(20) UNIQUE NOT NULL,
    judul VARCHAR(150) NOT NULL,
    kronologi TEXT NOT NULL,
    lokasi VARCHAR(100),
    foto VARCHAR(255),
    dokumen VARCHAR(255),
    status ENUM('Diproses', 'Diverifikasi', 'Dalam Proses', 'Selesai') DEFAULT 'Diproses',
    user_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 3. Tabel Investigation Data
CREATE TABLE data_investigasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_kasus VARCHAR(20) UNIQUE NOT NULL,
    judul_kasus VARCHAR(150) NOT NULL,
    investigator VARCHAR(100),
    ringkasan TEXT,
    dokumentasi VARCHAR(255),
    status ENUM('Terbuka', 'Dalam Proses', 'Selesai') DEFAULT 'Dalam Proses',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 4. Tabel Demonstration Data
CREATE TABLE data_demonstrasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_demo VARCHAR(20) UNIQUE NOT NULL,
    nama_aksi VARCHAR(150) NOT NULL,
    lokasi VARCHAR(150),
    estimasi_massa INT,
    dokumentasi VARCHAR(255),
    status ENUM('Terjadwal', 'Berlangsung', 'Diverifikasi', 'Selesai') DEFAULT 'Diverifikasi',
    tanggal_aksi DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 5. Tabel Peringatan Keamanan
CREATE TABLE peringatan_keamanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesan VARCHAR(255) NOT NULL,
    tingkat ENUM('Rendah', 'Sedang', 'Tinggi') DEFAULT 'Tinggi',
    dibaca TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 6. Tabel Pengaturan Sistem
CREATE TABLE pengaturan (
    id INT PRIMARY KEY DEFAULT 1,
    nama_sistem VARCHAR(100) DEFAULT 'SECURETRACK',
    tema_default ENUM('light', 'dark') DEFAULT 'light',
    notifikasi_email TINYINT(1) DEFAULT 1
);

-- Data Awal (Seed Data sesuai tampilan Dashboard)
INSERT INTO users (nama_lengkap, username, password, role) VALUES
('Andi Pratama', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator');

INSERT INTO laporan_keamanan (kode_laporan, judul, kronologi, lokasi, status, user_id) VALUES
('#SR-2025-0042', 'Insiden Keamanan Area Parkir', 'Ditemukan kendaraan tanpa izin masuk area parkir timur.', 'Area Parkir Timur', 'Diproses', 1),
('#SR-2025-0041', 'Security Report Gedung Utama', 'Pengecekan rutin akses pintu utama berjalan aman.', 'Gedung Utama', 'Selesai', 1);

INSERT INTO data_investigasi (kode_kasus, judul_kasus, investigator, status) VALUES
('#IV-2025-0076', 'Investigasi Dugaan Peretasan', 'Tim Cyber Internal', 'Dalam Proses');

INSERT INTO data_demonstrasi (kode_demo, nama_aksi, lokasi, estimasi_massa, status) VALUES
('#DM-2025-0018', 'Aksi Demonstrasi di Pusat Kota', 'Pusat Kota', 350, 'Diverifikasi');

INSERT INTO peringatan_keamanan (pesan, tingkat) VALUES
('Terdeteksi aktivitas mencurigakan pada akun user_123', 'Tinggi');

INSERT INTO pengaturan (id, nama_sistem) VALUES (1, 'SECURETRACK');