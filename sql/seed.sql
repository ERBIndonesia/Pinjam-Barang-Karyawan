-- USER ADMIN AWAL
INSERT INTO users (nama, username, password, role)
VALUES (
  'Administrator',
  'admin',
  MD5('admin123'),
  'admin'
);

-- DIVISI AWAL
INSERT INTO divisi (nama_divisi) VALUES
('IT'),
('Operasional'),
('Keuangan');

-- KATEGORI ASET
INSERT INTO kategori_aset (nama_kategori) VALUES
('Elektronik'),
('Kendaraan'),
('Peralatan Kantor');

-- CONTOH ASET
INSERT INTO aset (kode_aset, nama_aset, kategori_id, kondisi_awal)
VALUES
('AST-001', 'Laptop Asus', 1, 'Baik'),
('AST-002', 'Proyektor Epson', 1, 'Baik');
