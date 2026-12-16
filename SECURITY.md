# Kebijakan Keamanan

## Versi yang Didukung

| Versi | Dukungan keamanan |
| --- | --- |
| `main` (terbaru) | ✅ |
| Rilis lebih lama | ❌ |

## Melaporkan Celah Keamanan

**Jangan** membuka *issue* publik untuk masalah keamanan.

Laporkan secara privat ke pengelola repositori (kontak tertera di profil GitHub) dengan:
- deskripsi celah dan dampaknya,
- langkah reproduksi atau bukti konsep (PoC),
- versi aplikasi, PHP, dan sistem operasi,
- saran perbaikan (opsional).

Kami akan mengonfirmasi laporan dalam beberapa hari dan memberi tahu setelah perbaikan
dirilis. Kontributor yang melaporkan akan dicantumkan dalam catatan rilis, kecuali ingin
anonim.

## Area Sensitif di Aplikasi Ini

- **Autentikasi & otorisasi** (`auth`, middleware `role` untuk admin/dosen/user)
- **Unggah berkas** pada impor Laporan (CSV/TSV/TXT/XLSX, maks. 4 MB)
- **Rendering sel spreadsheet** saat impor XLSX
- **SQL injection** pada query dinamis (`search`, `sort`, dll.)
- **Kebocoran berkas sensitif**: `.env`, `database/*.sqlite`, `storage/logs`

## Praktik Aman untuk Pengguna

- Ganti semua akun demo (`*@nexteam.local` / `password`) sebelum dipakai di lingkungan nyata.
- Setel `APP_DEBUG=false` pada deployment produksi.
- Jangan pernah meng-commit `.env` atau database lokal.
