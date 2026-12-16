<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\TopsisRun;
use App\Models\TopsisRunResult;
use App\Models\User;
use App\Services\Topsis\TopsisRunService;
use Database\Seeders\CriteriaSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Regresi ketahanan: kasus tepi yang sebelumnya bisa menghasilkan HTTP 500
 * (foreign key / data yatim / anggota tim dobel).
 */
class StabilityRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--force' => true]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Stabil',
            'email' => 'stabil@nexteam.test',
            'password' => Hash::make('secret-123'),
            'role' => 'admin',
        ]);
    }

    private function project(User $admin, string $name = 'Proyek Stabil'): Project
    {
        return Project::create(['name' => $name, 'status' => 'active', 'created_by' => $admin->id]);
    }

    public function test_deleting_candidate_also_removes_its_assessments(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        (new CriteriaSeeder())->run();
        $project = $this->project($admin);
        $criteria = Criteria::orderBy('sort_order')->get();

        $a = Candidate::create(['name' => 'Kandidat A', 'is_active' => true]);
        $b = Candidate::create(['name' => 'Kandidat B', 'is_active' => true]);
        $scores = [];
        foreach ([$a, $b] as $cand) {
            foreach ($criteria as $c) {
                $scores[$cand->id][$c->id] = 4;
            }
        }
        $this->post('/projects/'.$project->id.'/assessments', ['scores' => $scores])->assertRedirect();
        $this->assertSame(10, Assessment::count());

        $this->delete('/candidates/'.$a->id)->assertRedirect();

        $this->assertDatabaseMissing('candidates', ['id' => $a->id]);
        $this->assertSame(0, Assessment::where('candidate_id', $a->id)->count(), 'penilaian kandidat terhapus harus ikut dibersihkan');
        $this->assertSame(5, Assessment::where('candidate_id', $b->id)->count(), 'penilaian kandidat lain tidak boleh ikut terhapus');
    }

    public function test_candidate_used_by_topsis_result_is_not_deleted(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $project = $this->project($admin);
        $cand = Candidate::create(['name' => 'Kandidat Riwayat', 'is_active' => true]);
        $run = TopsisRun::create([
            'project_id' => $project->id, 'label' => 'Run Riwayat', 'is_simulation' => true,
            'criteria_snapshot' => [], 'calculation_snapshot' => [],
        ]);
        TopsisRunResult::create([
            'topsis_run_id' => $run->id, 'candidate_id' => $cand->id,
            'd_plus' => 0.1, 'd_minus' => 0.2, 'ci' => 0.6667, 'rank' => 1,
        ]);

        $this->from('/candidates')->delete('/candidates/'.$cand->id)->assertSessionHas('error');

        $this->assertDatabaseHas('candidates', ['id' => $cand->id]);
        $this->assertDatabaseHas('topsis_run_results', ['candidate_id' => $cand->id]);
    }

    public function test_topsis_ignores_orphan_assessments_instead_of_crashing(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        (new CriteriaSeeder())->run();
        $project = $this->project($admin);
        $criteria = Criteria::orderBy('sort_order')->get();
        $cand = Candidate::create(['name' => 'Kandidat Yatim', 'is_active' => true]);
        foreach ($criteria as $c) {
            Assessment::create([
                'project_id' => $project->id, 'candidate_id' => $cand->id,
                'criteria_id' => $c->id, 'score' => 4,
            ]);
        }

        // Simulasikan data lama/import: kandidat dihapus tanpa cascade (FK dimatikan).
        DB::statement('PRAGMA foreign_keys = OFF');
        try {
            DB::table('candidates')->where('id', $cand->id)->delete();
            $this->assertSame(5, Assessment::where('candidate_id', $cand->id)->count());

            $this->expectException(ValidationException::class);
            app(TopsisRunService::class)->runForProject($project->id, $admin->id, 'Run Yatim');
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    public function test_team_formation_rejects_duplicate_member_without_500(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $project = $this->project($admin);
        $cand = Candidate::create(['name' => 'Anggota Dobel', 'is_active' => true]);

        $this->from('/projects/'.$project->id.'/teams')->post('/projects/'.$project->id.'/teams', [
            'name' => 'Tim Dobel',
            'members' => [
                ['candidate_id' => $cand->id],
                ['candidate_id' => $cand->id],
            ],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('team_formations', 0);
        $this->assertDatabaseCount('team_formation_members', 0);
    }

    public function test_team_formation_rejects_unknown_candidate(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $project = $this->project($admin);

        $this->from('/projects/'.$project->id.'/teams')->post('/projects/'.$project->id.'/teams', [
            'name' => 'Tim Hantu',
            'members' => [['candidate_id' => 99999]],
        ])->assertSessionHasErrors('members.0.candidate_id');

        $this->assertDatabaseCount('team_formations', 0);
    }

    public function test_experiment_duplicate_points_assessments_to_cloned_candidates(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        (new CriteriaSeeder())->run();
        $project = $this->project($admin, 'Baseline Duplikasi');
        $cand = Candidate::create(['name' => 'Kandidat Asli', 'identifier' => 'ORI', 'is_active' => true]);
        $crit = Criteria::orderBy('sort_order')->first();
        Assessment::create(['project_id' => $project->id, 'candidate_id' => $cand->id, 'criteria_id' => $crit->id, 'score' => 4]);

        $this->post('/experiments/'.$project->id.'/duplicate', ['name' => 'Eksperimen Salinan'])->assertRedirect();

        $clone = Candidate::where('name', 'Kandidat Asli')->where('id', '!=', $cand->id)->first();
        $this->assertNotNull($clone, 'kandidat harus disalin untuk eksperimen');

        $exp = Project::where('name', 'Eksperimen Salinan')->first();
        $this->assertNotNull($exp);
        $this->assertDatabaseHas('assessments', ['project_id' => $exp->id, 'candidate_id' => $clone->id]);
        $this->assertDatabaseMissing('assessments', ['project_id' => $exp->id, 'candidate_id' => $cand->id]);
    }

    public function test_assessment_with_stale_candidate_is_rejected_with_validation_not_500(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        (new CriteriaSeeder())->run();
        $project = $this->project($admin);
        $criteria = Criteria::orderBy('sort_order')->first();

        $this->from('/projects/'.$project->id.'/assessments')
            ->post('/projects/'.$project->id.'/assessments', [
                'scores' => [99999 => [$criteria->id => 3]],
            ])->assertSessionHasErrors('scores');

        $this->assertDatabaseCount('assessments', 0);
    }
}
