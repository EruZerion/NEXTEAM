# Arsitektur

```text
┌────────────────────┐        HTTP         ┌──────────────────────────────┐
│  Browser (Blade +  │ ──────────────────▶ │  Laravel 11 (PHP 8.2+)        │
│  Livewire/Alpine)  │ ◀────────────────── │  routes/web.php → Controller │
└────────────────────┘      HTML/JSON      └──────────────┬───────────────┘
                                                          │
                                        ┌─────────────────┼──────────────────┐
                                        ▼                 ▼                  ▼
                               ┌────────────────┐ ┌───────────────┐ ┌──────────────┐
                               │ Services       │ │ Models        │ │ Views        │
                               │ Topsis/        │ │ Eloquent      │ │ Blade +      │
                               │ Reports/       │ │ (SQLite/MySQL)│ │ komponen     │
                               └────────────────┘ └───────────────┘ └──────────────┘
```

## Lapisan

| Lapisan | Lokasi | Tanggung jawab |
| --- | --- | --- |
| Routing | `routes/web.php` | Pemetaan URL, middleware `auth` dan `role` |
| Middleware | `app/Http/Middleware` | `EnsureUserHasRole` (RBAC admin/dosen/user) |
| Controller | `app/Http/Controllers` | Validasi request, orkestrasi, respons |
| Service | `app/Services` | Logika domain murni (TOPSIS, eksperimen, laporan, spreadsheet) |
| Model | `app/Models` | Relasi Eloquent dan cast |
| View | `resources/views` | Tampilan Blade + komponen Livewire |

## Alur perhitungan TOPSIS

1. `AssessmentController` menyimpan skor `(project, candidate, criteria)`.
2. `TopsisRunService` memvalidasi kelengkapan penilaian, menghitung normalisasi → matriks
   terbobot → `A+`/`A−` → `D+`/`D−` → `Ci` → peringkat melalui `TopsisService`.
3. Hasil disimpan sebagai `topsis_runs` (dengan snapshot bobot & kriteria) dan
   `topsis_run_results` per kandidat.
4. `TeamFormationController` memakai peringkat sebagai referensi saat menyusun tim manual.

## Model data utama

```text
User ──< Project ──< Assessment >── Candidate
              │           └────────── Criteria
              ├──< TopsisRun ──< TopsisRunResult >── Candidate
              └──< TeamFormation ──< TeamFormationMember >── Candidate
```

- `users.role` → `admin` | `dosen` | `user`
- `assessments` unik per `(project_id, candidate_id, criteria_id)`
- `topsis_runs` menyimpan `criteria_snapshot` dan `calculation_snapshot`
- Foreign key memakai `cascadeOnDelete` pada relasi turunan, dengan pengaman tambahan di
  level aplikasi (mis. kandidat yang terpakai di tim/TOPSIS tidak bisa dihapus sembarangan)

## Konfigurasi database

- Default: SQLite (`database/database.sqlite`), `busy_timeout` 5000 ms untuk menghindari
  "database is locked" saat demo.
- Alternatif: MySQL dengan mengubah variabel `DB_*` di `.env`.
