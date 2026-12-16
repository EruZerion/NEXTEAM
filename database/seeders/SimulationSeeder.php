<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\User;
use App\Services\Topsis\TopsisRunService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Data SIMULASI manuscript (A-F). BUKAN data mahasiswa nyata. Hasil acuan: C 0.5630 #1 s/d E 0.3227 #6. */
class SimulationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(['email' => 'admin@nexteam.local'], ['name' => 'Administrator NEXTEAM', 'password' => Hash::make('password'), 'role' => 'admin']);
        $project = Project::firstOrCreate(['name' => 'Proyek Simulasi Manuscript NEXTEAM'], ['description' => 'Dataset A-F dari manuscript (ilustrasi).', 'status' => 'active', 'is_simulation' => true, 'created_by' => $admin->id]);
        $defs = [ // [FAKTA] Tabel 3.1
            ['name' => 'A - UI/UX Designer', 'identifier' => 'A', 'scores' => [4, 3, 5, 4, 5]],
            ['name' => 'B - Frontend Developer', 'identifier' => 'B', 'scores' => [4, 4, 4, 4, 4]],
            ['name' => 'C - Backend Developer', 'identifier' => 'C', 'scores' => [5, 4, 3, 3, 5]],
            ['name' => 'D - Database Developer', 'identifier' => 'D', 'scores' => [4, 3, 4, 5, 4]],
            ['name' => 'E - System Analyst', 'identifier' => 'E', 'scores' => [3, 4, 4, 4, 3]],
            ['name' => 'F - Project Manager', 'identifier' => 'F', 'scores' => [3, 5, 5, 5, 4]],
        ];
        $criteria = Criteria::orderBy('sort_order')->get()->keyBy('code');
        foreach ($defs as $d) {
            $cand = Candidate::firstOrCreate(['identifier' => $d['identifier'], 'name' => $d['name']], ['profile_notes' => 'Data simulasi manuscript', 'is_active' => true]);
            foreach (['K1', 'K2', 'K3', 'K4', 'K5'] as $i => $code) {
                Assessment::updateOrCreate(['project_id' => $project->id, 'candidate_id' => $cand->id, 'criteria_id' => $criteria[$code]->id], ['score' => $d['scores'][$i], 'assessor_id' => $admin->id]);
            }
        }
        // Jalankan run simulasi (jika service resolvable saat seeding di lingkungan Laravel penuh)
        try {
            app(TopsisRunService::class)->runForProject($project->id, $admin->id, 'Run Simulasi Manuscript (A-F)', true);
        } catch (\Throwable $e) { /* dicatat: run dapat dijalankan via UI/command setelah bootstrap penuh */
        }
    }
}
