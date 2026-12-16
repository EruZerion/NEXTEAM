# USER_GUIDE NEXTEAM (Bahasa sederhana)

1. **Login** (Laravel Breeze sudah terpasang & terverifikasi) lalu buka **Dashboard** untuk ringkasan angka dari database.
2. **Kriteria & Bobot**: lihat K1–K5 (default 0,30/0,25/0,20/0,15/0,10, benefit, total 1,00). Ubah bobot hanya jika disepakati; total harus 1,00.
3. **Kandidat**: Tambah/Edit/Hapus kandidat dan profil ringkas.
4. **Proyek**: buat proyek; buka **Penilaian/TOPSIS** pada proyek.
5. **Penilaian**: isi skor 1–5 untuk tiap kandidat × kriteria (lengkap), Simpan.
6. **Jalankan TOPSIS**: sistem menghitung normalisasi, matriks terbobot, A+/A−, D+/D−, Ci, dan peringkat. Buka **Detail** untuk melihat tabel D+/D−/Ci/rank, grafik, dan snapshot perhitungan. *Ini peringkat kandidat, bukan tim otomatis.*
7. **Penyusunan Tim (manual)**: lihat ranking terbaru sebagai referensi, pilih anggota, beri catatan, Simpan. Keputusan akhir ada pada Anda.
8. **Riwayat**: setiap run tersimpan dengan snapshot bobot/kriteria/hasil sehingga historis tidak berubah.
9. **Data simulasi**: proyek/dataset A–F bertanda **SIMULASI** — untuk uji, bukan data mahasiswa nyata.
10. **Masalah umum**: error koneksi DB → cek `.env` & service MySQL; total bobot ≠ 1 → perbaiki; penilaian tidak lengkap → lengkapi sebelum run; ekspor belum tersedia.
11. **Peran (RBAC)** — diaktifkan di level route sejak v0.1.3:
    - **admin** — akses penuh, termasuk operasi destruktif (reset & hapus eksperimen).
    - **dosen** — kelola data & keputusan (CRUD, bobot, penilaian, jalankan TOPSIS, susun tim, buat/duplikasi eksperimen); operasi destruktif ditolak (403).
    - **user** (default untuk akun hasil registrasi) — read-only: semua halaman bisa dilihat, semua operasi tulis ditolak (403).
    - Ubah peran lewat kolom `role` tabel `users` (nilai: `admin` | `dosen` | `user`).
