# Checklist 4B — Integrasi HIS DUMMY (RSPAD Bermis) — MySQL read-only

> **Dokumen kerja (BUKAN dokumen FROZEN).** Dijalankan **di server dummy** RSPAD Bermis.
> **Jangan** konek operasional. **Jangan** tulis kredensial di chat/repo. Audit tahap awal tetap **file**.

## 0. Tujuan & target
- **Tujuan:** memvalidasi mode 4B (`DBX_DATASOURCE=mysqli`) terhadap **HIS Bermis/dummy**, **bukan operasional**.
- **Target awal:** host **192.168.0.116**, DB name **`rspad23`** (nama sama seperti operasional; struktur mirip, data transaksi tertinggal beberapa bulan).
- **Topologi deployment awal RSPAD Bermis (DITETAPKAN):**
  - Aplikasi DB Explorer dijalankan **langsung di server/PC HIS Bermis `192.168.0.116`**.
  - **MySQL berada di server yang sama** → koneksi memakai **`localhost`**.
  - **User MySQL default 4B:** **`dbexplorer_reader_dummy`@`localhost`** (SELECT-only). **Jangan** `@'%'`.
  - Akses dari browser: **`http://192.168.0.116:8080`** (atau via web server internal yang menunjuk ke folder `public/`).
  - Pola ideal untuk replica/RS lain ke depan: pasang DB Explorer di server replica/app internal, lalu konek MySQL via **`localhost`** bila satu server, atau **`@'IP_APP_SERVER'`** bila beda server.
- **Profil aktif:** `RSPAD_BERMIS` · `environment_type=dummy` · koneksi *Dummy (Read-Only)*.
- **Audit:** tetap **file** (`DBX_AUDIT_DRIVER=file`). **JANGAN** set `DBX_AUDIT_DRIVER=mysqli` (driver itu sengaja **fail-closed** karena belum matang → export akan 503).

## 1. Cek versi MySQL
```sql
SELECT VERSION(), @@version_comment;
```
- MySQL ≥ 5.7.8 → timeout `SET SESSION MAX_EXECUTION_TIME=5000` (ms) dipakai otomatis.
- Bila ternyata MariaDB → app otomatis fallback `SET SESSION max_statement_time=5` (detik).

## 2. User read-only dummy (SELECT-only)
- Jalankan `sql/01_create_readonly_user_dummy.sql` (isi password **di server**, ganti placeholder; DB `rspad23`).
- **Pilih host user sesuai topologi** (samakan antara CREATE USER, GRANT, dan SHOW GRANTS):
  - **App & MySQL di SATU server** → pakai `@'localhost'` (default di `sql/01`).
  - **App & MySQL di server BERBEDA** → buat user khusus `@'IP_APP_SERVER'` (mis. `@'10.0.0.21'` atau subnet `@'10.0.0.%'`), lalu GRANT/SHOW GRANTS untuk host yang sama.
  - **Hindari `@'%'`** (boleh dari mana saja) — hanya boleh sementara untuk dummy, dengan **catatan risiko** (lebih longgar; jangan dibawa ke replica/operasional).
- **Verifikasi privilege (wajib)** — gunakan host yang Anda pakai:
  ```sql
  -- ganti @'localhost' sesuai host yang dibuat:
  SHOW GRANTS FOR 'dbexplorer_reader_dummy'@'localhost';
  -- harus hanya: GRANT SELECT ON `rspad23`.* ... (tanpa INSERT/UPDATE/DELETE/DDL/global)
  ```
- **Uji negatif (harus GAGAL karena PERMISSION, bukan karena tabel/kolom tak ada):**
  1. Dari hasil inventory (§3), pilih **1 tabel nyata** = `<TABEL>` dan **1 kolom nyata** = `<KOLOM>` yang benar-benar ada.
  2. Login sebagai `dbexplorer_reader_dummy`, jalankan (semua pakai `WHERE 1=0` / `SELECT ... WHERE 1=0` agar **tidak** menyentuh data; kegagalan harus murni karena izin):
     ```sql
     UPDATE rspad23.<TABEL> SET <KOLOM> = <KOLOM> WHERE 1=0;
     DELETE FROM rspad23.<TABEL> WHERE 1=0;
     INSERT INTO rspad23.<TABEL> (<KOLOM>) SELECT <KOLOM> FROM rspad23.<TABEL> WHERE 1=0;
     ```
  3. **Ketiganya HARUS** error `command denied to user ... (using password: YES)` (kode 1142), **bukan** error "table/column doesn't exist" (1146/1054). Jika muncul error tabel/kolom, berarti Anda salah pilih `<TABEL>`/`<KOLOM>` — ulangi dengan objek nyata.
  4. Sebagai pembanding positif, `SELECT` harus **berhasil**:
     ```sql
     SELECT <KOLOM> FROM rspad23.<TABEL> WHERE 1=0;
     ```
  - Bila ada perintah tulis yang **berhasil** → **STOP**, perbaiki grant sebelum lanjut.
- **Helper otomatis:** gunakan **`sql/91_verify_readonly_privileges_template.sql`** sebagai panduan langkah (A) grant, (B) SELECT positif, (C) uji negatif tulis — tinggal ganti `<TABEL_NYATA>`/`<KOLOM_NYATA>` dari inventory. File template ini **tanpa kredensial**.

## 3. Inventory schema
- Jalankan query di `sql/90_schema_inventory_queries.sql`.
- Kumpulkan: daftar tabel, kolom (untuk blocked/masked/identifier), index, dan estimasi baris.

## 4. Isi `config/whitelist.php` dari hasil inventory
- `allowed_databases` → `['rspad23']` (atau via `DBX_DB_NAME`).
- `blocked_tables` → tabel kredensial/config/koneksi/session/key bridging (nama nyata `rspad23.*`).
- `blocked_columns_tokens` → `password`,`pass`,`token`,`secret`,`api_key`,`credential`,…
- `masked_columns_tokens` → `alamat`,`no_hp`,`telepon`,`email`,…
- `identifier_columns` → `RegID`,`NoReg`,`MEDRECID`,`NoRM`,`NIK`,`NoKA`,`BPJS`,`Tanggal`,…
- `patient_name_columns` + `patient_name_policy`.

## 5. `big_tables` — MANUAL = source of truth
- Isi `big_tables` manual dari inventory (mis. `rspad23.transaksi`, dan tabel transaksi besar lain).
- **Penting:** `information_schema.TABLES.TABLE_ROWS` untuk InnoDB hanya **estimasi** (bisa `NULL`/meleset). Karena itu **daftar `big_tables` manual yang menentukan** sebuah tabel "besar" → **wajib filter** saat export. Jangan bergantung pada TABLE_ROWS saja.

## 6. Konfigurasi koneksi & environment (di server, bukan di chat)
```bash
cp config/connection.example.php config/connection.local.php   # lalu isi kredensial DI SERVER
export DBX_DATASOURCE=mysqli
export DBX_DB_NAME=rspad23
export DBX_SITE_CODE=RSPAD_BERMIS
export DBX_ENV_TYPE=dummy            # JANGAN 'operational' untuk dummy
export DBX_AUDIT_DRIVER=file         # JANGAN 'mysqli'
```
- Kredensial **hanya** di `connection.local.php`/env lokal (di-gitignore). **Tidak** di repo/chat.

## 7. Jalankan aplikasi di server dummy
```bash
php -S 0.0.0.0:8080 -t public
# atau via web server existing yang mengarah ke folder public/
```

## 8. Uji fungsional (browse/search/export/audit)
- **Browse** tabel kecil & besar → render normal, hard cap 100 baris.
- **Search (Cari)** Quick identitas + Lanjutan; nama pakai **awalan** `term%`.
- **Masked column** (alamat/HP/email) → tetap tersamar di Browse **dan** CSV.
- **Blocked column** (password/token/…) → **tidak tampil** di Struktur-nilai/Browse/Search; bila **dipaksa** lewat URL/POST → **HTTP 422**.

## 9. Uji policy export (environment = dummy)
- **Small table tanpa filter → BOLEH (200).**
- **Big table tanpa filter → 422.**
- **Big table dengan filter valid/indexed → BOLEH (200).**
- Semua export tetap wajib **reason**, **CSRF valid**, **limit ≤1.000**, **timeout**, masking, blocked policy.

## 10. Uji audit
- Setiap export mencatat **`export_attempt`** lalu **`export_success`** atau **`export_failed`** (append-only).
- Audit memuat: `site_code`, `site_name`, `environment_type`, `connection_label`, `db_name`, `datasource`.
- **Tidak ada nilai sensitif mentah** (NIK/NoKA termask, mis. `3273***`).
- **Fail-closed:** bila file audit gagal ditulis (mis. permission) → export **503**, **tidak** mengirim CSV.

## 11. Uji timeout
- Query berat pada tabel besar tanpa index pada filter → query dibatalkan oleh timeout 5 detik.
- **Aplikasi tidak boleh fatal**; tampilkan pesan generik. (Setting timeout dibungkus try/catch; bila engine tak mendukung, non-fatal.)

## 12. Catatan operational (berbeda policy)
- Bila profil di-set `environment_type=operational` (mis. `DBX_ENV_TYPE=operational`):
  - **Semua export wajib filter** (termasuk tabel kecil) → tanpa filter = 422.
  - Banner **merah** "LINGKUNGAN OPERASIONAL" tampil.
  - Tetap: **jangan** konek operasional pada tahap ini. Mode operational hanya diaktifkan setelah keputusan DBA (D1a dll) & izin.

---
*Pindah ke RS lain (Primaya Cikini / Betang Pambelum) dilakukan via launcher/profile terpisah (future), bukan hot-switch koneksi di halaman Explorer.*
