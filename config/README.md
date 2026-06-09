# Config

- `app.php` — limit, timeout, page size, datasource toggle, export, csv, audit. Tanpa credential.
- `whitelist.php` — allowed_databases, blocked_tables/columns, masked_columns, identifier, big_tables. Isi dari hasil inventory.
- `connection.example.php` — TEMPLATE. Salin ke `connection.local.php` di server dummy dan isi via environment variable. **Jangan commit** `connection.local.php`.

## Datasource
- `mock` (default, Tahap 4A): tanpa DB. Data dari `data/dummy/schema.php`.
- `mysqli` (Tahap 4B): koneksi read-only ke HIS **dummy** memakai `dbexplorer_reader_dummy` (SELECT-only).

Aktifkan 4B (di server dummy) lewat env:
```
export DBX_DATASOURCE=mysqli
export DBX_DB_HOST=127.0.0.1 DBX_DB_NAME=rspad23
export DBX_DB_USER=dbexplorer_reader_dummy DBX_DB_PASS='***'
```
