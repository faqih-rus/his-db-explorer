# CHANGELOG — PRD HIS DB Explorer (View-Only)
### v1.3 (DRAFT-2)

> Status: **DRAFT-2.** Mendampingi `PRD_HIS_DB_EXPLORER_VIEW_ONLY_v1.3_DRAFT.md`. Belum di-freeze. Tidak mengubah/menghapus dokumen FROZEN lama.

---

## Ringkasan

v1.3 mengkonsolidasikan keputusan final pasca scaffold 4B (uji dummy): finalisasi export matrix per-environment, penambahan metadata site/connection profile, penegasan banner environment, penetapan target 4B RSPAD Bermis, penegasan audit driver=file (mysqli sengaja fail-closed), penegasan `big_tables` manual sebagai source of truth, penambahan guardrail query + defense-in-depth, readiness 4B, pembaruan acceptance baseline, dan penetapan patient name policy sebagai *visible but audited patient identifier*.

---

## Delta v1.2 → v1.3

### Export & filter
- **Finalisasi export matrix per environment:**
  - dummy/Bermis: small table boleh export tanpa filter; big table wajib filter.
  - replica: small table boleh export tanpa filter; big table wajib filter.
  - operational: **semua** export wajib filter (termasuk small table).

### Site / environment
- **Penambahan metadata site/connection profile:** `site_code`, `site_name`, `environment_type`, `connection_label`, `is_operational`.
- **Penegasan UI environment banner:** dummy/replica informatif; operational merah/peringatan besar; topbar dan banner tidak boleh kontradiktif.

### Multi-RS
- **Keputusan tidak membuat dropdown DB mentah / hot-switch koneksi multi-RS di MVP.**
- **Multi-RS diarahkan ke konsep launcher/site profile di roadmap**, bukan switching koneksi langsung di halaman Explorer.

### Target 4B
- **Penetapan target 4B RSPAD Bermis:** host `192.168.0.116`; Ubuntu; DB `rspad23`; aplikasi dan MySQL satu server; koneksi `localhost`; user `dbexplorer_reader_dummy`@`localhost`.

### Audit
- **Penegasan audit driver:** tahap awal memakai file audit; `DBX_AUDIT_DRIVER=mysqli` belum dipakai dan sengaja fail-closed.
- **Penegasan audit fail-closed:** jika audit gagal tulis, export gagal **503** dan CSV tidak dikirim.

### Big tables
- **Penegasan `big_tables` manual sebagai source of truth** karena `information_schema.TABLES.TABLE_ROWS` InnoDB hanya estimasi.

### Guardrail query
- **Penambahan guardrail query:**
  - invalid operator → HTTP 422.
  - blocked column jika dipaksa → HTTP 422.
  - blocked column tidak ikut SELECT.
  - LIKE leading wildcard pada big table ditolak.
- **Penambahan defense-in-depth:** layer bawah `SelectBuilder` dan `MockDataSource` melempar (throw) untuk operator invalid.

### Readiness 4B
- **Penambahan helper/readiness 4B:**
  - checklist 4B RSPAD Bermis.
  - `sql/91_verify_readonly_privileges_template.sql`.
  - verifikasi read-only: SELECT berhasil; UPDATE/DELETE/INSERT harus gagal error **1142**.

### Acceptance baseline
- **Acceptance baseline diperbarui:** PHP lint OK; acceptance test terakhir **PASS=38 FAIL=0**.

### Patient name policy
- **Patient name policy ditetapkan:** nama pasien **visible** untuk IT Administrator berwenang, tetapi tetap sensitif (PHI), diaudit, wajib reason untuk export, dan **tidak disimpan mentah** di audit `filter_summary`. Berlaku sampai ada keputusan manajemen/PKS/NDA yang mengubahnya.

---

## Delta DRAFT → DRAFT-2 (revisi minor)

Tanpa rewrite besar; policy export, patient name policy, dan scope tidak berubah.

- Menambahkan **audit retention/log rotation policy** dengan retention **minimal 90 hari** (penyimpanan `storage/audit/`, tidak world-readable, rotasi per tanggal/ukuran, tidak boleh dihapus tanpa mekanisme yang disetujui; CSV export tidak disimpan permanen).
- Menambahkan **CSV formula-injection sanitization requirement** (EP-7) untuk nilai berawalan `=`, `+`, `-`, `@`, tab, dan karakter formula-risk lain.
- Memperjelas **auth dummy vs production D1a** (4B dummy boleh IT Administrator stub; produksi/operational wajib memutuskan integrasi session HIS + field otoritatif D1a sebelum go-live; integrasi session produksi belum final).
- Menambahkan **freeze criteria v1.3** di Document control.
- Memperjelas **audit logging vs audit viewer UI** (v1 mencakup logging, belum viewer UI; review sementara via file log oleh admin server/DBA; OQ-3 dipertahankan).

---

## Catatan

- Tidak ada konflik keputusan yang tidak terselesaikan terdeteksi pada draft ini. Bila muncul saat review, akan dicatat di Open Questions PRD tanpa mengarang resolusi (prioritas: keamanan/fail-closed → view-only → kesederhanaan MVP).
- Out of scope v1 diperlakukan sebagai hard constraint dan dicatat satu tempat di PRD (Non-goals / Scope v1), tidak diulang.
