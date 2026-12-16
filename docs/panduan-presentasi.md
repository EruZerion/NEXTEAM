# Checklist Presentasi NEXTEAM

## Sebelum tampil (5 menit sebelum)
1. Backup database (sudah dibuat): `database/backups/database_pra-presentasi_20261213_0405.sqlite`
2. Jalankan server:
   ```
   cd C:\Users\Pongo\NEXTEAM
   php artisan serve
   ```
   Buka http://127.0.0.1:8000
3. Opsional: sembunyikan stack trace saat presentasi. Di `.env` ubah `APP_DEBUG=true` menjadi `APP_DEBUG=false`, lalu `php artisan config:clear`.
4. Pastikan browser zoom 100% dan resolusi layar nyaman.

## Akun demo
| Peran | Email | Password |
|---|---|---|
| Admin | admin@nexteam.local | password |
| Dosen | dosen1@nexteam.local | password |
| Mahasiswa/user | siswa1@nexteam.local | password |

## Alur demo yang disarankan (±5 menit)
1. Login admin → Dashboard (tunjukkan ringkasan).
2. **Kandidat** → daftar → Tambah Kandidat (isi nama, NIM, email) → Simpan.
3. **Kriteria & Bobot** → tunjukkan bobot berjumlah 100% dan panel distribusi.
4. **Penilaian** → isi skor 1–5 → Simpan. Jelaskan: semua kandidat harus lengkap sebelum TOPSIS.
5. **Jalankan TOPSIS** → konfirmasi → hasil: podium, grafik Ci, tabel peringkat.
6. **Penyusunan Tim** → pilih anggota → Simpan Komposisi.
7. (Opsional) **Eksperimen** → duplikat eksperimen untuk variasi bobot.
8. (Opsional) **Laporan** → ringkasan proyek, unduh Excel/CSV, atau impor data.

## Modul Laporan (baru)
Menu **Laporan** ada di bawah Eksperimen:
- Ringkasan per proyek: kandidat dipantau, penilaian, kelengkapan per kandidat, hasil TOPSIS terakhir, tim tersimpan.
- **Ekspor**: Kandidat, Penilaian, Hasil TOPSIS, Komposisi Tim, Eksperimen — format Excel (`.xlsx`) atau CSV.
- **Impor**: Kandidat dan Penilaian proyek. Menerima CSV, TSV, TXT, atau XLSX (maks 4 MB / 2000 baris). Baris bermasalah dilewati dan dilaporkan nomor barisnya.
- Template CSV tersedia di halaman Laporan.
- Semua peran boleh melihat dan mengekspor; impor hanya admin/dosen.

## Kalimat metodologis yang perlu disebut
- TOPSIS menghasilkan **peringkat kandidat**, bukan komposisi tim optimal otomatis.
- Komposisi tim adalah **keputusan manual pengguna**.
- Data yang ditampilkan adalah **simulasi**, bukan data mahasiswa nyata.

## Kalau ada yang error saat presentasi
- Kembalikan database:
  ```
  cp database/backups/database_pra-presentasi_20261213_0405.sqlite database/database.sqlite
  php artisan cache:clear
  ```
- Jika layar putih/500: `php artisan config:clear && php artisan view:clear`, lalu refresh.
- Jangan menekan tombol Hapus kandidat yang sudah dipakai TOPSIS/tim; aplikasi akan menolak dengan pesan. Gunakan **Edit → Kandidat aktif** untuk menonaktifkan.

## Batasan yang sudah diketahui
- Bahasa antarmuka Inggris + beberapa istilah Indonesia; tidak ada login SSO.
- Duplikasi eksperimen menyalin kandidat (perilaku desain untuk isolasi eksperimen) sehingga daftar kandidat master bertambah. Penilaian eksperimen kini menunjuk ke salinan yang benar.
- Impor laporan terbatas pada Kandidat dan Penilaian proyek; XLSX dibaca dari worksheet pertama. Tidak ada undo otomatis — backup database tersedia di `database/backups/`.
- Deprecation PHP 8.5 hanya muncul dari konstanta MySQL bawaan Laravel, bukan dari kode NEXTEAM, dan tidak memengaruhi MySQL/SQLite yang dipakai.

## Regresi terakhir (sebelum presentasi)
```
php vendor/bin/phpunit
```
Hasil: **49 tes lulus, 269 assertion** (termasuk 7 tes ketahanan dan 7 tes modul Laporan:
ekspor CSV/XLSX, baca-tulis XLSX, impor kandidat, impor penilaian + baris error,
template, dan pembatasan impor untuk peran read-only).
