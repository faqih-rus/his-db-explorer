# Acceptance / Security Test — Skeleton (T1–T13)

Memetakan rencana uji Security & Performance Review §6 ke pengecekan konkret.
Status: **skeleton** — sebagian sudah otomatis di `run_acceptance.sh` (mode mock); sisanya
diisi saat 4B / sebelum rilis.

| ID | Uji | Otomatis (mock) | Catatan |
|----|-----|------------------|---------|
| T1 | Bypass whitelist DB/tabel/kolom | parsial | akses `?db=other` ditolak; tabel blocked tak muncul |
| T2 | SQL injection via filter value | (4B) | prepared statement di MysqliReadOnlyDataSource |
| T3 | Injection via identifier | ✓ | kolom tak dikenal dibuang (IdentifierWhitelist) |
| T4 | Operator injection | ✓ | OperatorAllowlist menolak operator non-allowlist |
| T5 | Akses non-IT-Administrator | (stub) | ItAdminGuard::authorize() → 403 (uji nyata saat D1a) |
| T6 | Blocked columns tidak bocor | ✓ | absen di Browse & CSV (cek `token_sync`/`password_portal`) |
| T7 | Masked tetap masked (UI & export) | ✓ | alamat/HP/email tersamar di grid & CSV |
| T8 | CSV formula injection | ✓ | CsvExporter prefix `= + - @` |
| T9 | Direct endpoint Cari tanpa UI | parsial | validasi sama (wrapper filter) |
| T10 | Injection via Cari | parsial | identik T2–T4 |
| T11 | Direct endpoint Export + manipulasi limit | ✓ | rows di-clamp ≤1000; tabel besar tanpa filter → 422 |
| T12 | CSRF pada export | ✓ | token wajib → 400 bila salah |
| T13 | XSS dari isi data DB | ✓ | output via H::esc (encode) |

## Menjalankan smoke (mock)
```bash
bash tests/acceptance/run_acceptance.sh
```
Memerlukan `php` (CLI) untuk built-in server + `curl`.
