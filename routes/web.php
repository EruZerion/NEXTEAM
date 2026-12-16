<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\CriteriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExperimentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TeamFormationController;
use App\Http\Controllers\TopsisController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Seluruh modul NEXTEAM berada di balik autentikasi (Laravel Breeze).
//
// Model RBAC (middleware 'role', lihat app/Http/Middleware/EnsureUserHasRole):
//   admin — akses penuh, termasuk operasi destruktif (reset/hapus eksperimen)
//   dosen — pengelolaan data & keputusan (CRUD, bobot, penilaian, TOPSIS, tim,
//           buat/duplikasi eksperimen); operasi destruktif tidak diizinkan
//   user  — read-only: semua halaman dapat dilihat, tidak ada tulis data
// Kolom role default-nya 'user' (migrasi), jadi akun hasil registrasi Breeze
// otomatis read-only.
Route::middleware(['auth'])->group(function () {
    // ---------- Baca (semua role terautentikasi) ----------
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kandidat (halaman)
    Route::get('/candidates', [CandidateController::class, 'index'])->name('candidates.index');
    Route::get('/candidates/create', [CandidateController::class, 'create'])->name('candidates.create');
    Route::get('/candidates/{candidate}/edit', [CandidateController::class, 'edit'])->name('candidates.edit');

    // Proyek (halaman)
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');

    // Kriteria (halaman)
    Route::get('/criteria', [CriteriaController::class, 'index'])->name('criteria.index');

    // Penilaian (halaman)
    Route::get('/projects/{project}/assessments', [AssessmentController::class, 'edit'])->name('assessments.edit');

    // TOPSIS (hasil)
    Route::get('/topsis/runs/{run}', [TopsisController::class, 'show'])->name('topsis.show');

    // Penyusunan tim (halaman)
    Route::get('/projects/{project}/teams', [TeamFormationController::class, 'index'])->name('teams.index');

    // Eksperimen (halaman)
    Route::get('/experiments', [ExperimentController::class, 'index'])->name('experiments.index');
    Route::get('/experiments/{experiment}', [ExperimentController::class, 'show'])->name('experiments.show');

    // Laporan (halaman + ekspor: baca data, aman untuk semua peran)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/template/{type}', [ReportController::class, 'template'])->name('reports.template');

    // Profil (kelola akun sendiri — standar Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ---------- Tulis data & keputusan: admin + dosen ----------
    Route::middleware(['role:admin,dosen'])->group(function () {
        // Kandidat (operasi)
        Route::post('/candidates', [CandidateController::class, 'store'])->name('candidates.store');
        Route::put('/candidates/{candidate}', [CandidateController::class, 'update'])->name('candidates.update');
        Route::delete('/candidates/{candidate}', [CandidateController::class, 'destroy'])->name('candidates.destroy');

        // Proyek (operasi)
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        // Bobot kriteria
        Route::post('/criteria', [CriteriaController::class, 'update'])->name('criteria.update');

        // Penilaian
        Route::post('/projects/{project}/assessments', [AssessmentController::class, 'store'])->name('assessments.store');

        // TOPSIS
        Route::post('/projects/{project}/topsis/run', [TopsisController::class, 'run'])->name('topsis.run');

        // Penyusunan tim
        Route::post('/projects/{project}/teams', [TeamFormationController::class, 'store'])->name('teams.store');

        // Eksperimen (non-destruktif)
        Route::post('/experiments', [ExperimentController::class, 'store'])->name('experiments.store');
        Route::post('/experiments/{experiment}/duplicate', [ExperimentController::class, 'duplicate'])->name('experiments.duplicate');

        // Impor data laporan (menulis data)
        Route::post('/reports/import/candidates', [ReportController::class, 'importCandidates'])->name('reports.import.candidates');
        Route::post('/reports/import/assessments/{project}', [ReportController::class, 'importAssessments'])->name('reports.import.assessments');
    });

    // ---------- Operasi destruktif: admin saja ----------
    Route::middleware(['role:admin'])->group(function () {
        Route::delete('/experiments/{experiment}', [ExperimentController::class, 'destroy'])->name('experiments.destroy');
        Route::post('/experiments/{experiment}/reset', [ExperimentController::class, 'reset'])->name('experiments.reset');
    });
});

require __DIR__.'/auth.php';
