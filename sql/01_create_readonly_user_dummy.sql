-- =====================================================================
-- 01_create_readonly_user_dummy.sql
-- Buat MySQL user READ-ONLY khusus lingkungan DUMMY (BUKAN operasional).
-- Jalankan SENDIRI di server/phpMyAdmin DUMMY. JANGAN tulis password asli
-- ke chat/dokumen. Ganti placeholder <SET_STRONG_PASSWORD> dengan password
-- Anda sendiri, dan catat di pengelola rahasia internal (bukan di repo).
--
-- Prinsip: privilege SELECT SAJA, dibatasi ke database dummy yang disepakati.
-- Ganti `rspad23` dengan nama database dummy yang benar.
-- =====================================================================

-- 1) User read-only untuk membaca data (data_reader versi dummy)
CREATE USER IF NOT EXISTS 'dbexplorer_reader_dummy'@'localhost'
  IDENTIFIED BY '<SET_STRONG_PASSWORD>';

-- 2) Hanya SELECT, hanya pada database dummy (scope ketat; JANGAN *.*)
GRANT SELECT ON `rspad23`.* TO 'dbexplorer_reader_dummy'@'localhost';

-- (opsional) bila aplikasi & DB beda host, ganti 'localhost' dengan host app.
-- GRANT SELECT ON `rspad23`.* TO 'dbexplorer_reader_dummy'@'10.0.0.%';

-- 3) Pastikan TIDAK ada privilege tulis/struktur/admin.
--    (CREATE USER di atas default tanpa privilege global, jadi cukup GRANT SELECT.)

FLUSH PRIVILEGES;

-- 4) Verifikasi privilege (harus hanya SELECT pada rspad23.*):
SHOW GRANTS FOR 'dbexplorer_reader_dummy'@'localhost';

-- Catatan: information_schema dapat dibaca user ini untuk inspeksi metadata
-- (kolom/index) tanpa privilege tambahan.
