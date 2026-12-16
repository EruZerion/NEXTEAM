# Menerbitkan Repo ke GitHub

Repo lokal di folder ini sudah siap (`git init` + commit awal). Tinggal diunggah.

## 1. Buat repo kosong di GitHub

1. Buka <https://github.com/new>.
2. Nama repo: `NEXTEAM`.
3. Jangan centang "Add a README", `.gitignore`, atau license (sudah ada di repo ini).
4. Klik **Create repository**.

## 2. Isi kolom "About" (deskripsi repo)

Tempel di kolom **Description** pada halaman repo:

> Sistem Pendukung Keputusan pembentukan tim proyek mahasiswa berbasis TOPSIS (Laravel 11 + Livewire 3) dengan laporan ekspor-impor Excel.

**Topics** (klik ikon ⚙ di samping About):

```text
laravel  php  livewire  tailwindcss  topsis  mcdm  decision-support-system
team-formation  sqlite  phpunit  spk  laravel11
```

## 3. Hubungkan dan push

```bash
cd NEXTEAM
git remote add origin https://github.com/USERNAME/NEXTEAM.git
git branch -M main
git push -u origin main
```

Ganti `USERNAME` dengan username GitHub kamu.

> Sudah login lewat browser? Saat `git push` pertama, Git Credential Manager
> akan membuka jendela login GitHub. Bisa juga memakai Personal Access Token
> (Settings → Developer settings → Tokens) sebagai password.

## 4. Opsional: pakai GitHub CLI

```bash
gh repo create NEXTEAM --public --source=. --description "Sistem Pendukung Keputusan pembentukan tim proyek mahasiswa berbasis TOPSIS" --push
gh repo edit --add-topic laravel,topsis,laravel11
```

## 5. Setelah terunggah

- Publikasikan versi pertama:
  ```bash
  git tag -a v0.1.4 -m "NEXTEAM v0.1.4 - modul Laporan"
  git push origin v0.1.4
  ```
  lalu buat *Release* dari tag tersebut di halaman GitHub.
- Aktifkan **Actions** bila ingin CI (`.github/workflows/ci.yml`) berjalan otomatis.
- Cek bahwa `.env`, database, dan `vendor/` **tidak ikut terunggah**.

## Checklist keamanan sebelum push

- [ ] `.env` tidak di-commit
- [ ] `database/*.sqlite` dan `database/backups/` tidak di-commit
- [ ] `vendor/` dan `node_modules/` tidak di-commit
- [ ] Tidak ada token/API key di dalam kode atau dokumentasi
