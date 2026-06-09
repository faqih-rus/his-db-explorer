# PRD — HIS DB Explorer (View-Only)
### Versi: v1.3 — DRAFT-2 KONSOLIDASI (belum di-freeze)

> Status: **DRAFT-2 untuk review.** Revisi minor dari DRAFT (tanpa rewrite besar; policy export & patient name tidak berubah). Dokumen ini tidak mengubah/menghapus dokumen FROZEN lama. Setelah review dan persetujuan, dokumen ini akan difreeze menjadi **v1.3**.

---

## 1. Document control

| Field | Nilai |
|---|---|
| Judul | HIS DB Explorer (View-Only) — Product Requirements Document |
| Versi | v1.3 (DRAFT konsolidasi) |
| Status | DRAFT-2 — menunggu review user sebelum freeze |
| Pemilik produk | Tim IT (IT RS + IT Sismedika), reviewer teknis |
| Audience | Tim IT internal Sismedika + reviewer teknis (sebagian non-DBA) |
| Target environment awal | HIS Bermis/dummy RSPAD — Ubuntu, host `192.168.0.116`, DB `rspad23` |
| Dokumen terkait | CHANGELOG_PRD_v1.3_DRAFT.md, checklist 4B RSPAD Bermis, `sql/91_verify_readonly_privileges_template.sql` |
| Baseline coding | Scaffold 4B selesai (uji dummy), PHP lint OK, acceptance terakhir PASS=38 FAIL=0 |
| Aturan saat konflik | Prioritas: (1) keamanan/fail-closed, (2) view-only, (3) kesederhanaan MVP |

**Catatan versi:** ringkasan perubahan v1.2 → v1.3 ada di `CHANGELOG_PRD_v1.3_DRAFT.md` dan diringkas di Decision log (section 20).

**Freeze criteria v1.3** — dokumen ini dapat difreeze menjadi v1.3 bila seluruh kondisi berikut terpenuhi:
- User menyetujui draft ini.
- Changelog v1.3 disetujui.
- Tidak ada konflik keputusan selain yang dicatat di Open questions (section 21).
- Dokumen FROZEN lama tidak ditimpa.
- Coding baseline tetap merujuk **PASS=38 FAIL=0**.
- Checklist readiness 4B dummy tersedia.

---

## 2. Executive summary

HIS DB Explorer adalah aplikasi web internal **view-only** untuk tim IT Support melakukan investigasi database HIS tanpa harus membuka phpMyAdmin penuh atau melakukan SSH langsung ke server database. Aplikasi memberikan kemampuan investigasi dasar — mencari tabel, melihat struktur dan index, browse isi data, filter terstruktur, dan export CSV terbatas — dengan guardrail keamanan yang jauh lebih ketat daripada phpMyAdmin.

Aplikasi dirancang **fail-closed**: bila ada keraguan keamanan (audit gagal, operator tidak dikenal, kolom diblok, query terlalu berat), aplikasi menolak operasi daripada meneruskannya. Tidak ada raw SQL editor, tidak ada operasi tulis, dan hanya database/tabel/kolom yang masuk whitelist yang dapat diakses.

Target rilis pertama (4B) adalah environment **dummy RSPAD Bermis** untuk validasi end-to-end terhadap MySQL nyata (bukan operasional). Desain tetap mempertimbangkan jalur modernisasi jangka panjang menjadi support portal multi-RS melalui konsep launcher/site profile, namun hal itu **bukan** scope v1.

---

## 3. Background / problem

Tim IT Support secara rutin perlu menyelidiki kondisi data HIS untuk menyelesaikan kasus operasional: registrasi pasien, klaim, farmasi, lab, bridging, dan komplain user. Saat ini investigasi semacam itu dilakukan lewat phpMyAdmin atau akses langsung ke database.

Pendekatan tersebut menimbulkan beberapa masalah:

- **Risiko keamanan tinggi** — phpMyAdmin memberi akses raw SQL penuh, termasuk kemampuan menulis/menghapus data dan mengubah skema, yang berlebihan untuk kebutuhan investigasi support.
- **Risiko terhadap data pasien (PHI)** — tidak ada masking, blocked-column policy, atau audit terstruktur yang melekat pada pekerjaan support.
- **Beban server produksi** — query tanpa limit/timeout bisa membebani database rumah sakit.
- **Jejak audit lemah** — tidak ada catatan terstruktur siapa mengakses data apa, kapan, dan untuk alasan apa.

HIS DB Explorer menutup gap ini: memberi kemampuan investigasi yang **cukup** untuk support, tetapi membungkusnya dengan guardrail view-only, whitelist, masking, limit/timeout, dan audit append-only.

---

## 4. Goals

- Menyediakan kemampuan investigasi database HIS yang **view-only** dan aman untuk tim IT Support.
- Meniru workflow investigasi dasar yang biasa dilakukan di phpMyAdmin (cari tabel, lihat struktur/index, browse data, filter), tanpa raw SQL dan tanpa operasi tulis.
- Membatasi akses hanya ke database/tabel/kolom yang di-whitelist.
- Melindungi kolom sensitif melalui blocked-column dan masking policy.
- Menyediakan export CSV terbatas yang terkendali (limit, reason, audit, masking).
- Menjamin tidak membebani server produksi melalui limit baris dan timeout query.
- Menyediakan audit append-only yang fail-closed untuk setiap akses dan export.
- Melekat ke session/login dan role support HIS existing (pada 4B dummy boleh memakai IT Administrator stub; integrasi session produksi belum final — lihat User roles).
- Mendukung metadata environment/site agar user selalu tahu environment mana yang sedang diakses (dummy vs operasional).

---

## 5. Non-goals

Hal-hal berikut **bukan** tujuan v1 dan tidak boleh diimplementasikan. Daftar larangan teknis lengkap diperlakukan sebagai **hard constraint** (lihat juga Scope v1, section 8) dan tidak diulang di section lain:

- Raw SQL editor / query bebas.
- JOIN bebas, UNION, atau subquery.
- Operasi tulis apa pun: INSERT, UPDATE, DELETE, DROP, ALTER, TRUNCATE.
- Tool DBA: backup/restore, migration, schema change.
- Release manager, release log, rsync, backup/rollback release, config viewer (sudah ditangani DBA/administrator).
- Dropdown DB mentah / hot-switch koneksi multi-RS di halaman Explorer.
- Approval workflow.
- Audit ke DB mysqli untuk produksi (driver belum matang, sengaja dinonaktifkan).
- Export XLSX.
- Query berat tanpa filter.
- Operational production release pada tahap awal.

---

## 6. Stakeholders

| Stakeholder | Peran terhadap produk |
|---|---|
| Tim IT Support (IT RS + IT Sismedika) | Pengguna utama; melakukan investigasi data untuk menyelesaikan kasus. |
| DBA / administrator | Mengelola database, log release, dan menyetujui akses environment operasional (future). Source of truth untuk daftar `big_tables`. |
| Reviewer teknis (sebagian non-DBA) | Mereview PRD, keamanan, dan kesiapan deployment. |
| Manajemen / pemilik kebijakan data pasien | Pihak yang berwenang mengubah patient name policy (lihat Open questions) melalui keputusan manajemen/PKS/NDA. |

---

## 7. User roles

- **IT Administrator** — satu-satunya role aktif di v1. Anggota grup ini memperoleh akses view-only ke aplikasi.
- **Asal organisasi** (IT RS / Sismedika) dicatat sebagai **metadata audit**, bukan pembeda hak akses. Di v1, semua IT Administrator memiliki hak akses yang sama; asal organisasi hanya memengaruhi isi log, tidak pernah menggerbang (gate) akses.
- Untuk produksi, otorisasi definitif (field session otoritatif yang mengonfirmasi keanggotaan IT Administrator) membutuhkan keputusan **D1a/approval** — lihat Open questions.

> Catatan MVP / produksi: pada environment **4B dummy**, auth boleh memakai **IT Administrator stub** untuk keperluan uji. Untuk **produksi/operational**, integrasi session/login HIS existing dan field session otoritatif (D1a) **wajib diputuskan sebelum go-live**. Jangan menganggap integrasi session produksi sudah final pada v1.

---

## 8. Scope v1

**Termasuk dalam v1:**

- Cari/daftar tabel pada database yang di-whitelist.
- Lihat struktur tabel (kolom, tipe) dan index.
- Browse isi data dengan hard cap 100 baris per request.
- Filter terstruktur (bukan raw SQL) menggunakan operator allowlist.
- Pencarian sederhana (Tab Cari) sebagai pembungkus UX di atas structured filter; hasil diarahkan ke tab Browse.
- Export CSV terbatas (100/500/1.000 baris) dengan reason, audit, masking, dan guardrail.
- Banner environment/site dan metadata profile.
- Audit append-only berbasis file.

**Tidak termasuk:** lihat Non-goals (section 5). Daftar tersebut adalah hard constraint.

---

## 9. User workflow

Alur investigasi dirancang semirip mungkin dengan kebutuhan support di phpMyAdmin, tetapi dengan guardrail:

1. **Login** — user masuk melalui session/login HIS existing; keanggotaan IT Administrator diverifikasi.
2. **Konteks environment** — aplikasi menampilkan banner environment (dummy/replica = informatif; operational = peringatan merah besar). Topbar dan banner harus konsisten.
3. **Pilih tabel** — user mencari/memilih tabel dari daftar whitelist.
4. **Lihat struktur/index** — user dapat memeriksa kolom, tipe, dan index tabel. Kolom blocked tidak ditampilkan.
5. **Browse data** — user melihat isi tabel hingga 100 baris. Kolom masked tampil dalam bentuk masked; kolom blocked tidak pernah muncul.
6. **Filter / Cari** — user membangun filter terstruktur (kolom whitelist + operator allowlist + nilai). Tab Cari membungkus mekanisme yang sama dan mengarahkan hasil ke Browse. Tidak ada input SQL mentah.
7. **Export (opsional)** — user memilih jumlah baris (100/500/1.000), mengisi **reason**, dan men-submit dengan CSRF valid. Sistem menjalankan guardrail (filter sesuai environment, masking, blocked-column, limit, timeout) lalu menulis audit; CSV hanya dikirim jika audit berhasil ditulis.

---

## 10. Functional requirements

- **FR-1** Menampilkan daftar tabel pada database yang di-whitelist saja.
- **FR-2** Menampilkan struktur tabel (nama kolom, tipe) dan index untuk tabel whitelist.
- **FR-3** Browse data tabel dengan hard cap **100 baris per request** pada layar.
- **FR-4** Filter terstruktur: identifier database/tabel/kolom wajib whitelist; operator wajib allowlist.
- **FR-5** Tab Cari berfungsi sebagai pembungkus UX di atas structured filter; tidak ada engine query baru, tidak ada raw SQL.
- **FR-6** Export CSV dengan pilihan 100/500/1.000 baris; tidak boleh melebihi 1.000.
- **FR-7** Setiap export wajib menyertakan reason dan CSRF valid.
- **FR-8** Menampilkan banner environment dan metadata site/connection profile pada UI.
- **FR-9** Kolom blocked tidak boleh muncul di Browse/Search/Export/Audit dan tidak boleh ikut dalam SELECT.
- **FR-10** Kolom masked tampil dalam bentuk masked di UI maupun CSV.
- **FR-11** Nama pasien diperlakukan sebagai **visible but audited patient identifier**: boleh tampil di Browse/Search dan boleh ikut CSV export selama bukan blocked column dan mengikuti guardrail (lihat section 14).
- **FR-12** Operator filter yang tidak valid ditolak dengan **HTTP 422**.
- **FR-13** Kolom blocked yang dipaksa via URL/POST ditolak dengan **HTTP 422**.

---

## 11. Security requirements

Prinsip utama: **fail-closed**. Bila terjadi keraguan keamanan, operasi ditolak, bukan diteruskan.

- **SR-1 View-only mutlak** — tidak ada operasi tulis; aplikasi terhubung ke database memakai user MySQL read-only.
- **SR-2 Tanpa raw SQL** — query dibangun hanya dari structured filter; tanpa JOIN/UNION/subquery di v1.
- **SR-3 Whitelist identifier** — database/tabel/kolom wajib di-whitelist; identifier di luar whitelist ditolak.
- **SR-4 Operator allowlist** — operator filter wajib berasal dari allowlist tunggal sebagai single source of truth; operator invalid → HTTP 422.
- **SR-5 Blocked column** — kolom kelas blocked tidak pernah masuk SELECT dan tidak pernah tampil; upaya memaksa via parameter ditolak HTTP 422.
- **SR-6 Pesan error generik** — penolakan untuk kolom blocked/tidak dikenal menggunakan pesan generik agar tidak membocorkan/enumerasi skema internal.
- **SR-7 Prepared statement** — semua query memakai prepared statement.
- **SR-8 LIKE leading wildcard** — pola `%term%` pada big table ditolak; `term%` diperbolehkan.
- **SR-9 Limit & timeout** — setiap query dibatasi jumlah baris dan timeout (detail di Appendix).
- **SR-10 CSRF** — semua aksi export memerlukan token CSRF valid.
- **SR-11 Audit fail-closed** — bila audit gagal ditulis, export gagal dan CSV tidak dikirim (lihat section 13).
- **SR-12 Defense-in-depth** — layer bawah (`SelectBuilder`, `MockDataSource`) tetap melempar (throw) untuk operator invalid, sehingga validasi tidak hanya bergantung pada layer atas.
- **SR-13 Pemisahan otorisasi & metadata audit** — asal organisasi (`user_origin`/`organization_type`) hanya untuk audit, tidak pernah menggerbang hak akses.
- **SR-14 Perlindungan kredensial** — kredensial disimpan di konfigurasi lokal/env, tidak pernah di repo maupun di komunikasi/chat.

---

## 12. Performance requirements

- **PR-1** Browse layar dibatasi 100 baris per request.
- **PR-2** Export dibatasi maksimal 1.000 baris.
- **PR-3** Timeout query ditegakkan di sisi server (target 5 detik; mekanisme di Appendix).
- **PR-4** Big table wajib filter di semua environment untuk mencegah scan berat.
- **PR-5** Daftar `big_tables` dipelihara secara manual sebagai **source of truth**, karena estimasi baris dari `information_schema` (InnoDB) tidak akurat (lihat Appendix).
- **PR-6** Aplikasi tidak boleh menjalankan query berat tanpa filter (hard constraint).

---

## 13. Audit requirements

- **AR-1 Driver audit** — tahap awal memakai **file audit** (`DBX_AUDIT_DRIVER=file`). Driver `mysqli` belum dipakai dan sengaja dibiarkan fail-closed; tidak boleh diaktifkan untuk produksi pada v1.
- **AR-2 Append-only** — audit bersifat append-only; tidak ada UPDATE terhadap record audit.
- **AR-3 Field yang dicatat** — user, role, IP, database, table, columns, ringkasan filter yang aman, limit, export_count, reason, dan metadata site (site_code, site_name, environment_type, connection_label, db_name, datasource).
- **AR-4 Siklus event export** — setiap export dicatat sebagai `export_attempt` → `export_success` / `export_failed` sebagai event terpisah.
- **AR-5 Fail-closed** — jika audit gagal ditulis, export gagal dengan **HTTP 503** dan CSV **tidak** dikirim.
- **AR-6 Tidak menyimpan nilai mentah sensitif** — audit tidak menyimpan nilai mentah kolom sensitif. Khusus **nama pasien**: jika dipakai sebagai filter/search term, ringkasan audit harus dalam bentuk aman/masked/hash pendek — **bukan** nama pasien mentah (lihat section 14).
- **AR-7 Penyimpanan & permission file audit** — audit file disimpan di `storage/audit/`. Permission hanya untuk user aplikasi/web dan admin server; file audit **tidak boleh world-readable**.
- **AR-8 Rotasi & retention** — audit dirotasi berdasarkan tanggal atau ukuran. Retention audit log ditetapkan **minimal 90 hari**. Setelah 90 hari, audit boleh diarsipkan/dirotasi sesuai kebijakan RS/admin server. Audit **tidak boleh dihapus** tanpa mekanisme yang disetujui.
- **AR-9 CSV tidak persisten** — file CSV hasil export tidak disimpan permanen oleh aplikasi.
- **AR-10 Cakupan audit v1** — v1 mencakup audit **logging**, tetapi **belum** mencakup audit viewer UI. Review audit sementara dilakukan melalui file log oleh admin server/DBA sampai mekanisme audit viewer diputuskan (lihat Open questions OQ-3).

---

## 14. Data masking policy

Kolom diklasifikasikan ke dalam empat kelas. Klasifikasi ini menentukan perilaku di Browse, Search, Export, dan Audit.

**1. Blocked** — `password`, `pass`, `token`, `secret`, `api_key`, `credential`, dan pola sejenis.
- Tidak pernah masuk SELECT. Tidak pernah tampil di Browse/Search/Export/Audit. Upaya memaksa ditolak HTTP 422.

**2. Masked** — `alamat`, `no_hp`, `telepon`, `email`, dan pola kontak/detail personal lain.
- Tetap dimasking di UI **dan** CSV.

**3. Identifier (sensitif, visible, audited)** — `RegID`, `NoReg`, `MEDRECID`, `NoRM`, `NIK`, `NoKA`, `BPJS`, `Tanggal`, dan pola identitas penting.
- Boleh tampil untuk IT Administrator berwenang. Namun nilai mentahnya tidak boleh disimpan di ringkasan audit; ringkasan audit menggunakan partial-reveal/HMAC sisi server (catatan di Appendix mengenai risiko brute-force hash pendek untuk identifier terstruktur).

**4. Patient name — visible but audited patient identifier**
- Nama pasien diperlakukan sebagai **visible patient identifier** untuk user berwenang IT Administrator. **Nama pasien tetap dianggap data sensitif/PHI** — bukan data non-sensitif.
- Nama pasien **boleh tampil** di UI Browse/Search dan **boleh ikut** CSV export, selama kolomnya tidak masuk blocked column dan export mengikuti guardrail.
- **Rasionalisasi kebutuhan:** dalam pekerjaan support HIS, nama pasien sering dibutuhkan untuk investigasi registrasi, klaim, farmasi, lab, bridging, komplain user, dan pencocokan case.
- **Perlindungan audit:** audit tidak boleh menyimpan nama pasien mentah di `filter_summary`. Jika nama pasien dipakai sebagai filter/search term, ringkasan audit harus dalam bentuk aman/masked/hash pendek.
- **Kewajiban:** semua akses/export yang melibatkan nama pasien tetap wajib diaudit, wajib reason untuk export, dan mengikuti environment policy.
- **Operational:** mode operational tetap lebih ketat di sisi kewajiban filter export, tetapi patient name policy dasarnya tetap **visible** untuk IT Administrator berwenang sampai ada keputusan manajemen/PKS/NDA yang mengubahnya (lihat Open questions).

---

## 15. Export policy

- **EP-1 Browse layar** — hard cap 100 baris per request.
- **EP-2 Export CSV** — pilihan 100 / 500 / 1.000 baris; tidak boleh melebihi 1.000.
- **EP-3 Wajib untuk semua export** — reason, CSRF valid, audit, masking, blocked-column policy, limit, timeout, dan fail-closed jika audit gagal.
- **EP-4 Matrix filter per environment:**

| Environment | Tabel kecil | Tabel besar (big table) |
|---|---|---|
| Dummy / Bermis | Export boleh **tanpa** filter | **Wajib** filter |
| Replica | Export boleh **tanpa** filter | **Wajib** filter |
| Operational | **Semua** export wajib filter (termasuk tabel kecil) | **Wajib** filter |

- **EP-5 Big table** — di **semua** environment, big table selalu wajib filter.
- **EP-6 Source of truth big table** — daftar `big_tables` manual adalah source of truth (estimasi `information_schema.TABLES.TABLE_ROWS` InnoDB hanya perkiraan).
- **EP-7 Sanitasi formula injection (CSV)** — CSV exporter wajib melakukan sanitasi formula injection. Nilai yang diawali `=`, `+`, `-`, `@`, tab, atau karakter formula-risk lain harus disanitasi agar tidak dieksekusi sebagai formula saat dibuka di aplikasi spreadsheet. Ini bukan fitur baru, melainkan penegasan guardrail export.

---

## 16. Environment / deployment policy

**Metadata site/connection profile (per profile):**
- `site_code`, `site_name`, `environment_type` (`dummy` | `replica` | `operational`), `connection_label`, `is_operational`.
- Default 4B: `RSPAD_BERMIS` / "RSPAD Gatot Soebroto - HIS Bermis" / `dummy` / "RSPAD HIS Bermis / Dummy - 192.168.0.116".

**Banner environment:**
- Dummy/replica → banner **informatif**.
- Operational → banner **merah/peringatan besar**.
- Label topbar dan banner tidak boleh kontradiktif.

**Konsep multi-RS:**
- MVP: **tidak ada** dropdown DB mentah dan **tidak ada** hot-switch koneksi di halaman Explorer.
- Future: tiap RS = site/connection profile sendiri, dipilih dari launcher. Pindah RS berarti kembali ke launcher dan membuka profile lain. Tiap profile punya koneksi, whitelist, `big_tables`, environment policy, dan audit context sendiri.
- RS lain (Primaya Cikini, Primaya Betang Pambelum) idealnya dipasang di server replica/app internal masing-masing.
- Environment operational hanya fallback terakhir, butuh policy lebih ketat + approval.

**Target deployment 4B (RSPAD Bermis):**
- Ubuntu, host `192.168.0.116`; aplikasi satu server dengan MySQL; koneksi via `localhost`.
- DB `rspad23` (nama sama seperti operasional, tetapi environment = dummy karena data transaksi tertinggal beberapa bulan).
- User MySQL: `dbexplorer_reader_dummy`@`localhost` (jangan `@'%'`).
- Akses awal: `http://192.168.0.116:8080`.
- Kredensial di `connection.local.php` atau env lokal — **jangan** di repo/chat.

---

## 17. 4B runbook reference

Langkah deployment 4B (ringkas; checklist lengkap di dokumen checklist 4B RSPAD Bermis):

1. Cek PHP → install dependency bila perlu.
2. Create read-only user.
3. Verify read-only privilege (lihat section 18 & Appendix).
4. Inventory schema.
5. Isi whitelist.
6. Isi `big_tables` manual.
7. Jalankan `DBX_DATASOURCE=mysqli`.
8. Uji browse / search / export / audit.

Referensi verifikasi privilege: `sql/91_verify_readonly_privileges_template.sql`.

---

## 18. Acceptance criteria

Berdasarkan test terakhir (PHP lint OK, **PASS=38 FAIL=0**):

- 4A mock tetap jalan.
- Browse/Search tanpa Warning/Notice/Fatal.
- Blocked filter ditolak **422**; export blocked condition ditolak; invalid operator **422**.
- Big table `LIKE %term%` ditolak; `LIKE term%` diperbolehkan.
- Dummy small table export tanpa filter → **200**; dummy big table tanpa filter → **422**.
- Operational small table tanpa filter → **422**; operational export dengan filter valid → **200**.
- Audit fail-closed → **503** tanpa CSV.
- Audit mencatat metadata site.
- Layer bawah melempar (throw) untuk operator invalid.
- **Read-only verification:** SELECT berhasil; UPDATE/DELETE/INSERT gagal dengan **error 1142**. Catatan: error 1146/1054 berarti salah tabel/kolom, **bukan** bukti read-only. Jika perintah tulis berhasil → STOP & perbaiki grant.

---

## 19. Risks & mitigations

| Risiko | Mitigasi |
|---|---|
| Kebocoran data pasien (PHI) lewat browse/export | Blocked/masked/identifier policy; nama pasien visible tetapi audited; reason wajib; audit append-only; environment policy. |
| Beban berlebih ke server | Limit baris (100 browse / max 1.000 export), timeout query, big table wajib filter. |
| Penyalahgunaan akses | Whitelist ketat, audit lengkap dengan reason, fail-closed bila audit gagal. |
| Enumerasi skema internal lewat pesan error | Pesan error generik untuk kolom blocked/tidak dikenal. |
| Salah environment (mengira dummy padahal operational) | Banner environment + metadata site; operational = peringatan merah; topbar & banner konsisten. |
| Nama pasien tersimpan mentah di audit | `filter_summary` memakai bentuk aman/masked/hash pendek untuk nama pasien. |
| Hash pendek identifier terstruktur (NIK/NoKA) brute-forceable | Partial-reveal/HMAC sisi server untuk identifier terstruktur (catatan Appendix). |
| User read-only ternyata punya privilege tulis | Verifikasi privilege wajib (error 1142 untuk tulis) sebelum go-live. |
| Audit driver mysqli dipakai prematur | Sengaja dinonaktifkan & fail-closed; hanya driver file di v1. |

---

## 20. Decision log

Keputusan kunci v1.3:

- **D-1** Patient name policy = **visible but audited patient identifier**. Nama pasien boleh tampil dan ikut export untuk IT Administrator berwenang, tetap dianggap PHI, wajib audit + reason, dan tidak disimpan mentah di `filter_summary`. Tetap berlaku sampai ada keputusan manajemen/PKS/NDA yang mengubahnya.
- **D-2** Export matrix difinalisasi per environment (dummy/replica: small tanpa filter, big wajib filter; operational: semua wajib filter).
- **D-3** Metadata site/connection profile ditambahkan (`site_code`, `site_name`, `environment_type`, `connection_label`, `is_operational`).
- **D-4** UI environment banner ditegaskan (dummy/replica informatif; operational merah; topbar & banner tidak kontradiktif).
- **D-5** Tidak ada dropdown DB mentah/hot-switch multi-RS di MVP; multi-RS diarahkan ke launcher/site profile di roadmap.
- **D-6** Target 4B = RSPAD Bermis (`192.168.0.116`, Ubuntu, DB `rspad23`, aplikasi+MySQL satu server, koneksi `localhost`, user `dbexplorer_reader_dummy`@`localhost`).
- **D-7** Audit driver = file; `DBX_AUDIT_DRIVER=mysqli` belum dipakai dan sengaja fail-closed.
- **D-8** Audit fail-closed: gagal tulis → export 503, CSV tidak dikirim.
- **D-9** `big_tables` manual = source of truth (TABLE_ROWS InnoDB hanya estimasi).
- **D-10** Guardrail query: invalid operator → 422; blocked column dipaksa → 422; blocked tidak ikut SELECT; LIKE leading wildcard big table ditolak.
- **D-11** Defense-in-depth: layer bawah (`SelectBuilder`, `MockDataSource`) throw untuk operator invalid.
- **D-12** Readiness 4B: checklist 4B RSPAD Bermis + `sql/91_verify_readonly_privileges_template.sql`; verifikasi read-only (SELECT OK, tulis gagal 1142).
- **D-13** Acceptance baseline diperbarui: PHP lint OK, PASS=38 FAIL=0.
- **D-14** Otorisasi v1 = keanggotaan grup IT Administrator saja; asal organisasi hanya metadata audit.
- **D-15** (DRAFT-2) Audit retention/rotation: file audit di `storage/audit/`, tidak world-readable, dirotasi per tanggal/ukuran, retention **minimal 90 hari**, tidak boleh dihapus tanpa mekanisme yang disetujui; CSV export tidak disimpan permanen.
- **D-16** (DRAFT-2) CSV exporter wajib sanitasi formula injection (`=`, `+`, `-`, `@`, tab, karakter formula-risk) — penegasan guardrail, bukan fitur baru.
- **D-17** (DRAFT-2) Auth: 4B dummy boleh IT Administrator stub; produksi/operational wajib memutuskan integrasi session HIS + field otoritatif D1a sebelum go-live.
- **D-18** (DRAFT-2) Freeze criteria v1.3 ditetapkan (lihat section 1).
- **D-19** (DRAFT-2) v1 mencakup audit logging tetapi belum audit viewer UI; review sementara via file log oleh admin server/DBA (OQ-3 tetap).

---

## 21. Open questions

- **OQ-1 (D1a / RBAC produksi)** — field session otoritatif yang mengonfirmasi keanggotaan IT Administrator untuk produksi belum diputuskan; ini blocking gate sebelum backend produksi. Membutuhkan keputusan/approval DBA/decision-maker.
- **OQ-2 (Manajemen/PKS/NDA untuk patient name)** — patient name policy dasar sudah diputuskan visible-but-audited (D-1), tetapi keputusan manajemen/PKS/NDA yang dapat **mengubah** policy ini (mis. mewajibkan masking di produksi atau membatasi akses Sismedika ke field identitas pasien) belum ada. Sampai ada, D-1 berlaku.
- **OQ-3 (Mekanisme review audit minimum)** — belum ada audit viewer UI di v1; perlu disepakati workaround minimum untuk meninjau log audit, atau secara eksplisit ditunda ke fase berikutnya.

> Catatan aturan konflik: tidak ada konflik keputusan yang tidak terselesaikan terdeteksi pada draft ini. Jika muncul saat review, akan dicatat di sini tanpa mengarang resolusi, mengikuti prioritas (1) keamanan/fail-closed, (2) view-only, (3) kesederhanaan MVP.

---

## 22. Roadmap

- **4A** mock — done.
- **4B** dummy MySQL RSPAD Bermis — next (target rilis ini).
- **4C** whitelist tuning.
- **4D** pilot IT Support.
- **5A** replica deployment.
- **5B** site launcher / profile (konsep multi-RS).
- **5C** operational mode (lebih ketat, setelah DBA approval).
- **5D** central audit storage bila diperlukan.

---

## 23. Appendix (technical notes)

Catatan implementasi murni — di luar level requirement body PRD.

**A. Timeout query (5 detik).**
- MySQL: `SET SESSION MAX_EXECUTION_TIME=5000;`
- MariaDB (fallback): `max_statement_time`.

**B. Estimasi baris vs `big_tables` manual.**
- `information_schema.TABLES.TABLE_ROWS` untuk InnoDB hanya **estimasi** dan bisa jauh meleset. Karena itu daftar `big_tables` dipelihara manual sebagai source of truth untuk penegakan kewajiban filter.

**C. Audit summary untuk identifier sensitif.**
- Hash pendek untuk identifier pemerintah/terstruktur (mis. NIK, NoKA) bersifat **brute-forceable** karena ruang nilainya terstruktur dan terbatas. Untuk kelas Identifier, gunakan partial-reveal (mis. beberapa karakter awal + penanda) atau HMAC sisi server, bukan hash pendek polos.
- Untuk nama pasien (free text, entropi lebih tinggi), bentuk aman/masked/hash pendek dapat dipakai pada `filter_summary`, dengan tetap melarang penyimpanan nilai mentah.

**D. Verifikasi read-only privilege.**
- Acuan: `sql/91_verify_readonly_privileges_template.sql`.
- Hasil yang diharapkan: SELECT berhasil; UPDATE/DELETE/INSERT gagal dengan **error 1142** (akses ditolak).
- Error **1146** (tabel tidak ada) / **1054** (kolom tidak dikenal) **bukan** bukti read-only — itu menandakan tabel/kolom salah.
- Jika operasi tulis berhasil: STOP, perbaiki grant (`GRANT SELECT ON rspad23.* ...`), ulangi verifikasi.

**E. Variabel/flag environment.**
- `DBX_AUDIT_DRIVER=file` (driver `mysqli` sengaja dinonaktifkan/fail-closed di v1).
- `DBX_DATASOURCE=mysqli` (4B) vs sumber mock (4A).
- Kredensial koneksi: `connection.local.php` atau env lokal — tidak pernah di repo/chat.

**F. Operator & kolom.**
- Operator allowlist sebagai single source of truth; operator di luar allowlist → 422 dan throw di layer bawah.
- `ColumnPolicy::classify()` menentukan kelas kolom (blocked/masked/identifier); blocked tidak pernah masuk SELECT.
