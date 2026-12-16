# Kontribusi

Terima kasih sudah ingin ikut mengembangkan NEXTEAM! Dokumen ini menjelaskan alur kontribusi
yang dipakai proyek ini.

## Kode Etik

Dengan berpartisipasi, kamu menyetujui [Code of Conduct](CODE_OF_CONDUCT.md).

## Melaporkan Bug atau Mengusulkan Fitur

- Cek dulu daftar *issue* yang sudah ada agar tidak duplikat.
- Buat *issue* baru lewat template yang tersedia (Bug report / Feature request).
- Sertakan langkah reproduksi, hasil yang diharapkan, hasil aktual, dan versi PHP/OS bila relevan.

## Alur Pull Request

1. **Fork** repositori dan buat branch dari `main`:
   ```bash
   git checkout -b feat/nama-fitur
   # atau
   git checkout -b fix/nama-bug
   ```
2. Tulis perubahan dalam potongan kecil yang fokus pada satu topik.
3. Tambahkan atau perbarui **tes** untuk perilaku yang diubah.
4. Pastikan semua tes dan gaya kode lulus:
   ```bash
   vendor/bin/phpunit
   vendor/bin/pint --test
   ```
5. Commit dengan pesan yang jelas (lihat konvensi di bawah).
6. Push branch dan buka Pull Request ke `main`, lalu isi template PR.

## Konvensi Commit

Proyek ini mengikuti gaya [Conventional Commits](https://www.conventionalcommits.org/id/):

```
feat: tambah ekspor hasil TOPSIS ke XLSX
fix: cegah anggota tim duplikat saat menyimpan komposisi
docs: perbarui panduan instalasi SQLite
test: tambah regresi impor penilaian dengan baris tidak valid
refactor: pisahkan penulisan spreadsheet ke SpreadsheetService
```

Tipe yang dipakai: `feat`, `fix`, `docs`, `test`, `refactor`, `style`, `perf`, `chore`.

## Standar Kode

- Ikuti gaya Laravel (PSR-12) dan format otomatis dengan **Laravel Pint**.
- Nama kelas `PascalCase`, method `camelCase`, tabel/kolom `snake_case`.
- Query database lewat Eloquent / query builder — hindari SQL mentah kecuali perlu.
- Validasi input di controller atau Form Request, bukan hanya di tampilan.
- Jangan commit `.env`, database lokal, kredensial, atau berkas hasil build.

## Struktur Tes

```
tests/
├── Unit/        # logika murni (mis. perhitungan TOPSIS)
└── Feature/     # alur HTTP end-to-end, RBAC, regresi
```

Setiap perbaikan bug idealnya disertai satu tes regresi yang gagal sebelum perbaikan dan
lulus sesudahnya.
