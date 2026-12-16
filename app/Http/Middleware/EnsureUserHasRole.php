<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kontrol akses berbasis role (RBAC) di level route.
 *
 * Penggunaan:  Route::middleware('role:admin,dosen')->...
 *              ->middleware(['role:admin'])->...
 *
 * Model role NEXTEAM (migrasi 2024_01_01_000005_add_role_to_users_table):
 *   admin — akses penuh, termasuk operasi destruktif (reset/hapus eksperimen)
 *   dosen — mengelola data & keputusan (CRUD, bobot, penilaian, TOPSIS, tim,
 *           buat/duplikasi eksperimen); tidak boleh operasi destruktif
 *   user  — read-only: boleh melihat semua halaman, tidak boleh mengubah data
 *
 * Nilai default kolom role adalah 'user' (lihat migrasi), sehingga akun
 * baru yang dibuat via pendaftaran Breeze otomatis read-only.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return abort(403, 'Tidak terautentikasi.');
        }

        $role = $user->role ?? 'user';

        if (! in_array($role, $roles, true)) {
            abort(403, "Akses ditolak: peran \"{$role}\" tidak diizinkan untuk tindakan ini.");
        }

        return $next($request);
    }
}
