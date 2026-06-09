-- =====================================================================
-- 90_schema_inventory_queries.sql
-- Jalankan di phpMyAdmin/terminal DUMMY untuk mengumpulkan metadata yang
-- saya butuhkan untuk mengisi config whitelist/masking. JANGAN kirim DATA
-- ISI tabel; cukup METADATA (nama db/tabel/kolom/index) dan perkiraan ukuran.
-- =====================================================================

-- (A) Daftar database (untuk allowed_databases)
SHOW DATABASES;

-- (B) Daftar tabel + perkiraan jumlah baris (untuk ambang tabel besar)
--     Ganti 'rspad23' dengan database dummy Anda.
SELECT TABLE_NAME, TABLE_ROWS, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'rspad23'
ORDER BY TABLE_ROWS DESC;

-- (C) Kolom per tabel (untuk identifier/masked/blocked classification)
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_KEY, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'rspad23'
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- (D) Index per tabel (untuk tab Index + tips filter ber-index)
SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, NON_UNIQUE, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'rspad23'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- (E) Kandidat kolom SENSITIF/PII untuk masking/blocked (cek namanya saja)
SELECT TABLE_NAME, COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'rspad23'
  AND (
    COLUMN_NAME REGEXP '(?i)(password|passwd|token|secret|api_key|credential|session|config|koneksi|bridge|bridging)'
    OR COLUMN_NAME REGEXP '(?i)(alamat|address|telp|telepon|phone|hp|email|nik|ktp|noka|bpjs|nama)'
  )
ORDER BY TABLE_NAME, COLUMN_NAME;
