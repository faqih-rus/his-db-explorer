# HIS DB Explorer — View-Only Support Tool (Scaffold 4A/4B, DUMMY)

Aplikasi **view-only** untuk investigasi database HIS oleh grup **IT Administrator**, dengan guardrail ketat sesuai dokumen **FROZEN**: PRD v1.2, Security & Performance Review v1.0, DBA Decision Sheet v1.0 (D1–D15).

> ⚠️ **DUMMY ONLY.** Scaffold ini hanya untuk HIS **dummy/non-operasional**. **Jangan** arahkan ke HIS operasional. Otorisasi produksi (D1a) **belum** final — di dummy, auth distub sebagai IT Administrator.

## Mode
- **4A — `mock`** (default): tanpa DB sama sekali. Data dari `data/dummy/schema.php`.
- **4B — `mysqli`**: koneksi terbatas ke HIS **dummy** read-only (mysqli, SELECT-only).

Mode diatur via env `DBX_DATASOURCE` (`mock`|`mysqli`) atau di `config/app.php`.

## Menjalankan 4A (mock, tanpa DB)
```bash
php -S 127.0.0.1:8080 -t public
# buka http://127.0.0.1:8080
```
Tidak perlu DB. Cocok untuk review layout/UX & guardrail logika.

## Menyiapkan 4B (HIS dummy read-only)
1. **Buat user read-only dummy** (jalankan sendiri di phpMyAdmin/terminal dummy; isi password sendiri):
   - `sql/01_create_readonly_user_dummy.sql` (ganti `<SET_STRONG_PASSWORD>` & nama DB).
2. (Opsional) tabel audit dummy: `sql/02_audit_table_dummy.sql`.
3. **Konfig koneksi** — salin & isi **di server** (jangan di chat):
   ```bash
   cp config/connection.example.php config/connection.local.php
   # atau set environment variables DBX_DB_HOST/PORT/USER/PASS/NAME
   ```
4. Aktifkan mode:
   ```bash
   DBX_DATASOURCE=mysqli php -S 127.0.0.1:8080 -t public
   ```
5. **Inventarisasi schema** untuk mengisi `config/whitelist.php`: jalankan query di
   `sql/90_schema_inventory_queries.sql`, lalu isi `allowed_databases`, `blocked_tables`,
   `blocked_columns_tokens`, `masked_columns_tokens`, `big_tables`.

## Guardrail (ditegakkan SERVER-SIDE)
- View-only: hanya `SELECT`; tidak ada Insert/Update/Delete/SQL bebas.
- Whitelist database; blacklist tabel/kolom; masking kolom kontak (alamat/HP/email).
- NIK/NoKA + nama pasien **visible** untuk IT Administrator (diaudit).
- Limit: browse hard cap 100; export 100/500/1.000 (≤1.000); timeout 5 dtk; tanpa `COUNT(*)` penuh.
- Controlled CSV Export: hanya hasil terfilter, wajib Alasan/Keperluan, sanitasi anti formula-injection, BOM UTF-8, nama file `user_timestamp_tabel.csv`.
- Audit **append-only** (`export_attempt` → `export_success`/`export_failed`); di dummy ke file `storage/audit/`.
- Otorisasi **satu level**: keanggotaan IT Administrator. Asal organisasi (`@sismedika.com` → audit) **bukan** hak akses.

## Keamanan operasional
- **Jangan** taruh kredensial di repo/chat. `config.local.php`/`connection.local.php` di-gitignore.
- File CSV berpotensi PII → tidak disimpan di repo (gitignore `*.csv`).
- Sebelum menyentuh DB operasional: butuh keputusan DBA **D1a, D2, D3, D4, D5, D7, D9** (Decision Sheet) + go-live PKS/NDA Sismedika.

## Struktur
```
public/index.php        front controller + router + enforcement export
config/                 app.php, whitelist.php, connection.example.php (+ .local di server)
src/Auth                ItAdminGuard (stub dummy)
src/Audit               AuditLogger (append-only), OrgMapper (domain email → audit)
src/Datasource          DataSource (interface), MockDataSource (4A), MysqliReadOnlyDataSource (4B)
src/Policy              ColumnPolicy (blocked/masked/visible, server-side)
src/Query               IdentifierWhitelist, OperatorAllowlist, SelectBuilder
src/Search              SearchToFilter (Cari → filter; nama prefix)
src/Export              CsvExporter (sanitasi, BOM, filename)
views/                  layout + partials + struktur/index/cari/browse
data/dummy/schema.php   data mock 4A
sql/                    user read-only, tabel audit, inventory queries
tests/acceptance/       skeleton T1–T13
```

## Acceptance test (skeleton)
Lihat `tests/acceptance/`. Smoke test mock:
```bash
bash tests/acceptance/run_acceptance.sh
```
