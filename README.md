<div align="center">

# NEXTEAM

**Sistem Pendukung Keputusan Pembentukan Tim Proyek Mahasiswa berbasis metode TOPSIS**

*Find the Right Skills. Build the Right Team.*

[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](composer.json)
[![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Livewire](https://img.shields.io/badge/Livewire-3.x-4B275F?logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![SQLite](https://img.shields.io/badge/SQLite-default-003B57?logo=sqlite&logoColor=white)](https://sqlite.org)
[![Tests](https://img.shields.io/badge/tests-49%20passed-brightgreen)](tests)
[![License](https://img.shields.io/badge/license-MIT-blue)](LICENSE)

[Tentang](#tentang) · [Fitur](#fitur) · [Tangkapan Layar](#tangkapan-layar) · [Instalasi](#instalasi) · [Penggunaan](#penggunaan) · [Struktur Proyek](#struktur-proyek) · [Dokumentasi](#dokumentasi)

</div>

---

## Tentang

**NEXTEAM** membantu dosen dan koordinator mata kuliah membentuk tim proyek mahasiswa secara
objektif: setiap kandidat dinilai terhadap kriteria kompetensi berbobot, lalu **TOPSIS**
_(Technique for Order Preference by Similarity to Ideal Solution)_ memberi peringkat kandidat
berdasarkan kedekatannya dengan solusi ideal.

Aplikasi ini menyediakan alur kerja lengkap: kelola kandidat dan proyek, isi penilaian,
jalankan TOPSIS, susun tim secara manual dengan peringkat sebagai referensi, simpan eksperimen,
hingga ekspor/impor data dalam format yang kompatibel dengan Excel.

> **Batas metodologis.** TOPSIS menghasilkan **peringkat kandidat**, bukan optimasi komposisi
> tim secara otomatis. Keputusan akhir penyusunan tim tetap berada pada pengguna. Data contoh
> A–F adalah **simulasi**, bukan data mahasiswa nyata. K1–K5 adalah **kriteria**, bukan kode peran.

### Metodologi singkat

1. **Matriks keputusan** `x_ij` dari skor kandidat `i` pada kriteria `j` (skala 1–5).
2. **Normalisasi vektor**: `r_ij = x_ij / sqrt(Σ x_ij²)`.
3. **Matriks terbobot**: `y_ij = w_j · r_ij`, dengan `Σ w_j = 1`.
4. **Solusi ideal** `A+` dan **anti-ideal** `A−` untuk kriteria benefit.
5. **Jarak** `D+ = sqrt(Σ (y_ij − y_j+)²)` dan `D− = sqrt(Σ (y_ij − y_j−)²)`.
6. **Kedekatan relatif** `Ci = D− / (D+ + D−)` → peringkat tertinggi = `Ci` terbesar.

Setiap eksekusi disimpan sebagai *run* bersama **snapshot** bobot, kriteria, dan hasilnya,
sehingga riwayat perhitungan tidak berubah walau data master diperbarui.

---

## Fitur

| Kategori | Kemampuan |
| --- | --- |
| **Master data** | CRUD kandidat (nama, NIM/kode, email, catatan profil, status aktif), proyek, dan kriteria berbobot |
| **Penilaian** | Skor 1–5 per kandidat × kriteria, validasi kelengkapan sebelum perhitungan |
| **Perhitungan TOPSIS** | Normalisasi, matriks terbobot, `D+`, `D−`, `Ci`, peringkat, grafik, dan snapshot tersimpan |
| **Penyusunan tim** | Komposisi manual dengan peringkat sebagai referensi, peran anggota, catatan, dan pencegahan anggota ganda |
| **Eksperimen** | Duplikasi skenario untuk variasi bobot, reset, dan isolasi data per eksperimen |
| **Laporan** | Ringkasan kelengkapan per proyek + ekspor **Excel (.xlsx)**/CSV dan impor massal kandidat & penilaian |
| **Keamanan akses (RBAC)** | `admin` (penuh), `dosen` (data & keputusan), `user` (read-only) pada level route |
| **Ketahanan data** | Transaksi DB, validasi input, penanganan penilaian yatim, `busy_timeout` SQLite, dan regresi otomatis |

### Format data yang didukung

| Arah | Format | Keterangan |
| --- | --- | --- |
| Ekspor | `.xlsx`, `.csv` | Kandidat, penilaian, hasil TOPSIS, komposisi tim, eksperimen |
| Impor | `.xlsx`, `.csv`, `.tsv`, `.txt` | Kandidat dan penilaian (maks. 4 MB / 2.000 baris) |
| Template | `.csv` | Tersedia langsung dari halaman Laporan |

Baris yang tidak valid tidak menggagalkan seluruh proses: baris tersebut dilewati dan
dilaporkan lengkap dengan nomor baris serta alasannya.

---

## Tangkapan Layar

| Dashboard | Kandidat |
| :---: | :---: |
| ![Dashboard](docs/screenshots/02-dashboard.png) | ![Kandidat](docs/screenshots/03-kandidat.png) |

| Hasil TOPSIS | Laporan & Data |
| :---: | :---: |
| ![Hasil TOPSIS](docs/screenshots/04-hasil-topsis.png) | ![Laporan](docs/screenshots/05-laporan.png) |

---

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Bahasa & framework | PHP 8.2+, Laravel 11 |
| Komponen interaktif | Livewire 3, Alpine.js |
| Tampilan | Blade, Tailwind CSS 3, Vite |
| Basis data | SQLite (default), MySQL |
| Pengujian | PHPUnit 11 (49 tes, 269 assertion) |
| Gaya kode | Laravel Pint |

---

## Instalasi

### Prasyarat

- PHP **8.4+** dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, `openssl`, `fileinfo`, `zip`
- [Composer](https://getcomposer.org) 2.x
- Node.js 18+ & npm (untuk aset Vite)

### Langkah

```bash
# 1. Klon repositori
git clone https://github.com/USERNAME/NEXTEAM.git
cd NEXTEAM

# 2. Dependensi PHP & JavaScript
composer install
npm install

# 3. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 4. Basis data SQLite (opsi default, paling cepat)
touch database/database.sqlite      # Windows: type nul > database\database.sqlite
php artisan migrate --seed

# 5. Aset front-end
npm run build

# 6. Jalankan
php artisan serve
```

Buka <http://127.0.0.1:8000>.

<details>
<summary><b>Opsi cepat di Windows</b></summary>

Setelah langkah 1–4, cukup klik dua kali `JALANKAN_NEXTEAM.bat`.
Skrip akan mencari PHP yang tersedia, menampilkan daftar akun demo, membuka browser,
lalu menjalankan server. Port dapat diganti: `JALANKAN_NEXTEAM.bat 8080`.
</details>

<details>
<summary><b>Menggunakan MySQL</b></summary>

Ubah `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nexteam
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

Lalu jalankan `php artisan migrate --seed`.
</details>

### Akun demo

Dibuat oleh seeder (`database/seeders/SimulationSeeder.php`):

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@nexteam.local` | `password` |
| Dosen | `dosen1@nexteam.local` | `password` |
| Mahasiswa | `siswa1@nexteam.local` | `password` |

> Ganti seluruh akun demo sebelum dipakai di lingkungan nyata.

---

## Penggunaan

1. **Login** → Dashboard menampilkan ringkasan data.
2. **Kriteria & Bobot** → periksa K1–K5 (default `0,30 / 0,25 / 0,20 / 0,15 / 0,10`, total `1,00`).
3. **Kandidat** → tambah kandidat beserta profil ringkas.
4. **Proyek** → buat proyek, lalu buka penilaian proyek tersebut.
5. **Penilaian** → isi skor 1–5 untuk setiap kandidat × kriteria, lalu simpan.
6. **Jalankan TOPSIS** → hasil: podium, grafik `Ci`, tabel `D+`/`D−`/`Ci`/peringkat, dan snapshot.
7. **Penyusunan Tim** → pilih anggota berdasarkan peringkat, beri peran/catatan, simpan.
8. **Laporan** → pantau kelengkapan, ekspor ke Excel, atau impor data massal.

Panduan rinci: [`docs/user-guide.md`](docs/user-guide.md).

---

## Pengujian

```bash
vendor/bin/phpunit
```

Hasil terakhir: **49 tes lulus, 269 assertion** (2 deprecation dari vendor Laravel pada PHP 8.5,
tidak memengaruhi SQLite).

Cakupan pengujian mencakup alur utama (CRUD, TOPSIS end-to-end, penyusunan tim), RBAC per peran,
regresi ketahanan (hapus kandidat bertransaksi, penilaian yatim, anggota tim ganda, duplikasi
eksperimen), serta modul Laporan (ekspor CSV/XLSX, baca-tulis XLSX, impor kandidat/penilaian,
validasi baris, dan pembatasan impor untuk peran read-only).

---

## Struktur Proyek

```
NEXTEAM/
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Controller domain (kandidat, proyek, TOPSIS, tim, laporan, ...)
│   │   └── Middleware/         # EnsureUserHasRole (RBAC)
│   ├── Models/                # Candidate, Criteria, Assessment, TopsisRun, TeamFormation, ...
│   └── Services/
│       ├── Topsis/            # TopsisService, TopsisRunService, ExperimentService
│       └── Reports/           # SpreadsheetService, ReportService, ImportService
├── database/
│   ├── migrations/            # Skema domain + TOPSIS input/output
│   └── seeders/               # CriteriaSeeder, SimulationSeeder
├── docs/                      # Panduan pengguna, presentasi, laporan implementasi, screenshot
├── resources/views/           # Blade + komponen Livewire
├── routes/web.php             # Rute aplikasi (dengan middleware role)
├── tests/                     # Unit & Feature test (PHPUnit)
├── JALANKAN_NEXTEAM.bat       # Launcher demo Windows
└── phpunit.xml
```

---

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [`docs/user-guide.md`](docs/user-guide.md) | Panduan pemakaian per menu dan peran |
| [`docs/panduan-presentasi.md`](docs/panduan-presentasi.md) | Alur demo, akun, dan pemulihan saat presentasi |
| [`docs/implementation-report.md`](docs/implementation-report.md) | Catatan implementasi dan verifikasi teknis |
| [`CHANGELOG.md`](CHANGELOG.md) | Riwayat versi |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Alur kontribusi dan standar kode |
| [`SECURITY.md`](SECURITY.md) | Kebijakan pelaporan celah keamanan |

---

## Roadmap

- [ ] Optimasi komposisi tim otomatis (mis. pemrograman linear / heuristik) sebagai opsi lanjutan
- [ ] Bobot kriteria per proyek (saat ini global)
- [ ] Ekspor laporan ke PDF siap cetak
- [ ] Akses API (REST) untuk integrasi eksternal
- [ ] Notifikasi impor asinkron untuk berkas besar

---

## Kontribusi

Kontribusi terbuka untuk siapa saja. Lihat [`CONTRIBUTING.md`](CONTRIBUTING.md) untuk alur
*issue* → *branch* → *pull request*, serta standar gaya kode dan pengujian.

## Lisensi

Dirilis di bawah lisensi [MIT](LICENSE) © 2026 NEXTEAM.

## Tim

**NEXTEAM** dikembangkan oleh mahasiswa Program Studi Sistem Informasi, Universitas Bina Sarana
Informatika (UBSI) Kaliabang: Arfan Jordan, Catur, Citra, dan Arif.
