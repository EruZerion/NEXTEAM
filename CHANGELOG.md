# CHANGELOG
## 0.1.4 — 2026-12-16 (modul Laporan, penguatan regresi, dokumentasi repo)
- Modul **Laporan** (`/reports`): ringkasan kelengkapan penilaian per proyek, ekspor data
  kandidat/penilaian/hasil TOPSIS/komposisi tim/eksperimen ke **XLSX** atau **CSV**, impor massal
  kandidat & penilaian (CSV/TSV/TXT/XLSX), serta unduh template. Tanpa dependency composer baru
  (XLSX ditulis/dibaca via `ZipArchive` + XML).
- Impor divalidasi per baris: baris tidak valid dilewati dan dilaporkan dengan nomor baris serta
  alasannya (tidak pernah 500). Upsert kandidat berdasarkan NIM/kode; header ekspor dikenali
  kembali oleh importer (roundtrip).
- RBAC impor: hanya `admin` dan `dosen`; `user` read-only (403).
- Regresi & ketahanan: hapus kandidat dalam transaksi + pengaman bila terpakai tim/TOPSIS,
  penanganan penilaian yatim, validasi kandidat/kriteria kadaluarsa, anti anggota tim ganda,
  pemetaan id kandidat pada duplikasi eksperimen, dan `busy_timeout` SQLite 5000 ms.
- 7 tes regresi (`StabilityRegressionTest`) + 7 tes Laporan (`ReportsTest`): total
  **49 tes / 269 assertion** lulus.
- Dokumentasi repo: README bergaya proyek open-source, LICENSE (MIT), CONTRIBUTING,
  CODE_OF_CONDUCT, SECURITY, template issue/PR, CI GitHub Actions, Dependabot, dan
  `docs/` (panduan pengguna, presentasi, laporan implementasi, arsitektur, cara publikasi repo).
- `PRESENTASI.md`, `USER_GUIDE.md`, `IMPLEMENTATION_REPORT.md` dipindah ke `docs/`.

## 0.1.3 — (lanjutan: RBAC route-level, bugfix duplikasi eksperimen)
- RBAC di level route: middleware `role` (`app/Http/Middleware/EnsureUserHasRole.php`, alias di `bootstrap/app.php`).
  Model peran: **admin** (akses penuh + operasi destruktif reset/hapus eksperimen), **dosen** (tulis data & keputusan,
  tanpa operasi destruktif), **user** (read-only; default untuk akun hasil registrasi Breeze).
- `routes/web.php` direstrukturisasi: GET (halaman) untuk semua role terautentikasi; operasi tulis & keputusan
  (CRUD kandidat/proyek, bobot, penilaian, TOPSIS run, tim, buat/duplikasi eksperimen) di bawah `role:admin,dosen`;
  operasi destruktif (reset/hapus eksperimen) di bawah `role:admin`.
- Bugfix: duplikasi eksperimen dari proyek yang memiliki kandidat melempar 500 — relation
  `Project::candidates()` (`hasMany` FK `candidate_id`) tidak ada di schema dan membuat Eloquent INSERT kolom
  `candidate_id` ke tabel `candidates`. Perbaikan: salin kandidat via `Candidate::create()` di `ExperimentService`,
  relation rusak dihapus & didokumentasikan di model.
- `UserFactory`: state `admin()` & `dosen()`.
- `tests/Feature/RbacTest.php` (4 tes): admin akses penuh; dosen tulis OK + destruktif 403; user read-only
  (baca 200 / tulis semua 403, data tidak berubah); regresi duplikasi dengan kandidat+penilaian (302).
- Uji suite penuh: **35 tests / 209 assertions PASS** (2 deprecation brick/math diketahui, non-fatal).
- Smoke HTTP nyata (SQLite, `artisan serve`): siswa `user` -> POST /candidates 403, GET 200; dosen -> POST /candidates
  302, POST /experiments/{id}/reset 403, duplicate 302; admin -> reset 302. Data uji dibersihkan; run simulasi
  dipulihkan (golden C > F > B > A > D > E kembali terverifikasi).
- `USER_GUIDE.md`: bagian peran (RBAC) ditambahkan; catatan "RBAC belum diterapkan" dihapus.

## 0.1.2 — 2026-11-10 (lanjutan penyelesaian: Breeze aktif, rute NEXTEAM, alur tes terverifikasi)
- Bootstrap/merge Laravel 11.57.1 via FlyEnv (PHP 8.5.12, Composer 2.10.3, Node v26.12.1, MySQL bins 26.10.0; DB verifikasi SQLite).
- Migrasi + seed OK (7 migrasi, CriteriaSeeder, SimulationSeeder).
- `routes/web.php` dipulihkan: root -> auth/login, modul NEXTEAM (dashboard, candidates, projects, criteria, assessments, topsis, teams) di bawah middleware `auth`; profile Breeze.
- Breeze: controller/auth, views, components, routes/auth, Vite assets sudah ada & terpasang; login/logout diverifikasi via feature test + HTTP (login 200, / 302).
- `tests/TestCase.php` ditambahkan (base untuk Breeze tests).
- `tests/Feature/NexteamFlowTest.php`: 6 tests / 76 assertions -> **PASS** (guest protection, login/logout, CRUD kandidat+proyek, bobot validation, TOPSIS E2E + snapshot, tim manual).
- Screenshot real: `storage/app/preview/shots/*.png`; dashboard dikonfirmasi ter-render via vision (Ringkasan NEXTEAM, metric cards, warning banner, tabel Proses TOPSIS Terbaru + Detail).

## 0.1.1 — 2026-11-10 (bootstrap FlyEnv, verifikasi awal)
- Audit FlyEnv (read-only), backup, bootstrap, merge, migrate/seed, golden TOPSIS DB ALL_MATCH, TopsisServiceTest PASS (2/2, 33 assertions), serve HTTP 302/200.

## 0.1.0 — 2026-11-09 (scaffold + application layer)
- Kode aplikasi-layer TOPSIS/migrasi/model/seeder/controller/view/test + docs (belum dieksekusi runtime saat itu).
