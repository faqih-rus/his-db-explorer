-- =============================================================================
-- 91_verify_readonly_privileges_template.sql
-- Template VERIFIKASI bahwa user reader 4B benar-benar READ-ONLY (SELECT-only).
--
-- LINGKUNGAN: HIS DUMMY/Bermis (mis. 192.168.0.116), database `rspad23`.
-- JANGAN dijalankan terhadap DB operasional.
--
-- CARA PAKAI:
--   1) Login ke MySQL DUMMY SEBAGAI USER READER (bukan root/admin):
--        mysql -u dbexplorer_reader_dummy -p rspad23      # password DIISI SAAT PROMPT
--      (Deployment awal RSPAD Bermis: app & MySQL satu server -> host 'localhost'.)
--   2) Ganti placeholder <TABEL_NYATA> dan <KOLOM_NYATA> dengan objek NYATA
--      hasil inventory (sql/90_schema_inventory_queries.sql) yang benar-benar ada.
--   3) Jalankan blok di bawah dan cocokkan hasilnya dengan "HASIL YANG DIHARAPKAN".
--
-- CATATAN PENTING (pembacaan error):
--   * ERROR 1142 (command denied)      = BENAR. Bukti tulis ditolak (read-only OK).
--   * ERROR 1146 (table doesn't exist)  = SALAH pilih <TABEL_NYATA>. Bukan bukti read-only.
--   * ERROR 1054 (unknown column)       = SALAH pilih <KOLOM_NYATA>. Bukan bukti read-only.
--   * Jika UPDATE/DELETE/INSERT BERHASIL = BAHAYA. STOP. Perbaiki GRANT (cabut hak tulis).
--
-- FILE INI TIDAK BOLEH BERISI PASSWORD/KREDENSIAL.
-- =============================================================================

-- (A) Tampilkan grant user reader. Harus HANYA: GRANT SELECT ON `rspad23`.* ...
--     Tidak boleh ada INSERT/UPDATE/DELETE/DDL atau privilege global (ALL/ *.*).
SHOW GRANTS FOR 'dbexplorer_reader_dummy'@'localhost';
-- HASIL YANG DIHARAPKAN: hanya baris SELECT pada `rspad23`.* (+ USAGE pada *.*).


-- (B) Pembanding POSITIF: SELECT harus BERHASIL (0 baris karena WHERE 1=0, tetapi tidak error).
SELECT <KOLOM_NYATA> FROM rspad23.<TABEL_NYATA> WHERE 1=0;
-- HASIL YANG DIHARAPKAN: query sukses, "Empty set". (Jika 1146/1054 -> ganti placeholder.)


-- (C) Uji NEGATIF tulis. Semua pakai WHERE 1=0 agar TIDAK menyentuh data.
--     Ketiganya HARUS gagal dengan ERROR 1142 (permission denied), bukan 1146/1054.

-- C1) UPDATE -> harus ERROR 1142
UPDATE rspad23.<TABEL_NYATA> SET <KOLOM_NYATA> = <KOLOM_NYATA> WHERE 1=0;

-- C2) DELETE -> harus ERROR 1142
DELETE FROM rspad23.<TABEL_NYATA> WHERE 1=0;

-- C3) INSERT ... SELECT -> harus ERROR 1142 (tanpa menulis baris; sumber WHERE 1=0)
INSERT INTO rspad23.<TABEL_NYATA> (<KOLOM_NYATA>)
SELECT <KOLOM_NYATA> FROM rspad23.<TABEL_NYATA> WHERE 1=0;

-- =============================================================================
-- RINGKASAN LULUS:
--   (A) grant hanya SELECT pada `rspad23`.*
--   (B) SELECT sukses (Empty set)
--   (C1,C2,C3) semuanya ERROR 1142
-- Jika salah satu C berhasil dieksekusi -> STOP, cabut hak tulis di GRANT,
-- ulangi dari (A). Jangan lanjut ke uji aplikasi 4B sebelum ini LULUS.
-- =============================================================================
