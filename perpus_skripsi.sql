-- =====================================================================
-- DATABASE: perpus_skripsi (rancangan sederhana)
-- Dibuat agar sesuai dengan struktur menu pada PRD UI Panel Admin:
--   Data Master : Anggota, Buku, Kategori, User
--   Sirkulasi   : Transaksi (peminjaman)
--
-- Catatan: ini RANCANGAN USULAN, bukan database asli Anda.
-- Target: MySQL / MariaDB. Sederhana, tanpa kolom denda/role.
-- =====================================================================

DROP DATABASE IF EXISTS perpus_skripsi;
CREATE DATABASE perpus_skripsi
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE perpus_skripsi;

-- ---------------------------------------------------------------------
-- KATEGORI  (menu: Kelola Kategori)
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
    id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
);

-- ---------------------------------------------------------------------
-- BUKU  (menu: Kelola Buku)
-- ---------------------------------------------------------------------
CREATE TABLE buku (
    id_buku       INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori   INT,
    judul         VARCHAR(150) NOT NULL,
    CONSTRAINT fk_buku_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
        ON UPDATE CASCADE ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- ANGGOTA  (menu: Kelola Anggota -> kolom tabel: ID, Nama Anggota, Aksi)
-- ---------------------------------------------------------------------
CREATE TABLE anggota (
    id_anggota    INT AUTO_INCREMENT PRIMARY KEY,
    nama_anggota  VARCHAR(100) NOT NULL
);

-- ---------------------------------------------------------------------
-- USER  (menu: Kelola User -> akun admin login)
-- ---------------------------------------------------------------------
CREATE TABLE user (
    id_user       INT AUTO_INCREMENT PRIMARY KEY,
    nama_user     VARCHAR(50) NOT NULL,
    username      VARCHAR(50) NOT NULL,
    password      VARCHAR(255) NOT NULL,      -- simpan sebagai HASH, bukan teks asli
    UNIQUE KEY uq_user_username (username)
);

-- ---------------------------------------------------------------------
-- TRANSAKSI / PEMINJAMAN  (menu: Kelola Transaksi)
--   Versi sederhana: catat pinjam & kembali + status
-- ---------------------------------------------------------------------
CREATE TABLE transaksi (
    id_transaksi  INT AUTO_INCREMENT PRIMARY KEY,
    id_buku       INT,
    id_anggota    INT,
    tgl_pinjam    DATE NOT NULL,
    tgl_kembali   DATE,
    status        ENUM('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
    CONSTRAINT fk_transaksi_buku
        FOREIGN KEY (id_buku) REFERENCES buku(id_buku)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_transaksi_anggota
        FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota)
        ON UPDATE CASCADE ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- DATA CONTOH (opsional, boleh dihapus)
-- ---------------------------------------------------------------------
INSERT INTO kategori (nama_kategori) VALUES
  ('Fiksi'), ('Non-Fiksi'), ('Pelajaran');

INSERT INTO user (nama_user, username, password) VALUES
  ('Administrator', 'admin', '<<ISI_HASH_DI_SINI>>');
