-- =========================
-- DATABASE: pinjam_aset
-- =========================

-- USERS (login)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- DIVISI
CREATE TABLE divisi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_divisi VARCHAR(100) NOT NULL
);

-- KATEGORI ASET
CREATE TABLE kategori_aset (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(100) NOT NULL
);

-- ASET
CREATE TABLE aset (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_aset VARCHAR(50) NOT NULL UNIQUE,
  nama_aset VARCHAR(100) NOT NULL,
  kategori_id INT,
  kondisi_awal TEXT,
  status ENUM('tersedia','dipinjam','bermasalah') DEFAULT 'tersedia',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kategori_id) REFERENCES kategori_aset(id)
);

-- PEMINJAMAN
CREATE TABLE peminjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  aset_id INT NOT NULL,
  user_id INT NOT NULL,
  alasan TEXT,
  tgl_pinjam DATE,
  tgl_estimasi_kembali DATE,
  status ENUM('dipinjam','dikembalikan') DEFAULT 'dipinjam',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (aset_id) REFERENCES aset(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- FOTO PEMINJAMAN
CREATE TABLE peminjaman_foto (
  id INT AUTO_INCREMENT PRIMARY KEY,
  peminjaman_id INT NOT NULL,
  tipe ENUM('awal','akhir','jaminan') NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id)
);
