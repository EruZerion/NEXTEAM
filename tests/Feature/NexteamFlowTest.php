<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\TeamFormation;
use App\Models\TopsisRun;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Database\Seeders\CriteriaSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

/**
 * Verifikasi alur HTTP nyata NEXTEAM: proteksi route, login/logout, CRUD,
 * penilaian, TOPSIS end-to-end (golden case + snapshot), dan penyusunan tim manual.
 */
class NexteamFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Migrasi skema ke database sqlite in-memory (phpunit.xml) tiap tes.
        Artisan::call('migrate', ['--force' => true]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@nexteam.test',
            'password' => Hash::make('secret-123'),
            'role' => 'admin',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/candidates')->assertRedirect('/login');
        $this->get('/projects')->assertRedirect('/login');
        $this->get('/criteria')->assertRedirect('/login');
    }

    public function test_login_and_logout(): void
    {
        $this->admin();

        // kredensial salah ditolak
        $this->post('/login', ['email' => 'admin@nexteam.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // kredensial benar masuk
        $this->post('/login', ['email' => 'admin@nexteam.test', 'password' => 'secret-123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $this->get('/dashboard')->assertOk()->assertSee('Ringkasan NEXTEAM');

        // logout
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_candidate_and_project_crud(): void
    {
        $this->actingAs($this->admin());

        $this->post('/candidates', [
            'name' => 'Kandidat Uji',
            'identifier' => 'UJI-1',
            'email' => 'uji@example.test',
        ])->assertRedirect('/candidates');
        $this->assertDatabaseHas('candidates', ['identifier' => 'UJI-1']);

        $candidate = Candidate::where('identifier', 'UJI-1')->first();
        $this->put('/candidates/'.$candidate->id, [
            'name' => 'Kandidat Uji Diedit',
            'identifier' => 'UJI-1',
        ])->assertRedirect('/candidates');
        $this->assertDatabaseHas('candidates', ['id' => $candidate->id, 'name' => 'Kandidat Uji Diedit']);

        $this->post('/projects', [
            'name' => 'Proyek Uji',
            'description' => 'Deskripsi uji',
            'status' => 'active',
        ])->assertRedirect('/projects');
        $this->assertDatabaseHas('projects', ['name' => 'Proyek Uji']);

        $this->delete('/candidates/'.$candidate->id)->assertRedirect();
        $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);
    }

    public function test_weight_validation_rejects_bad_total(): void
    {
        $this->actingAs($this->admin());
        (new CriteriaSeeder())->run();

        $criteria = Criteria::orderBy('sort_order')->get();
        $weights = [];
        foreach ($criteria as $c) {
            $weights[$c->id] = 0.10; // total 0.50, bukan 1.00
        }

        $this->from('/criteria')->post('/criteria', ['weights' => $weights])
            ->assertSessionHasErrors('weights');
    }

    public function test_topsis_end_to_end_matches_manuscript_and_snapshot_persists(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        (new CriteriaSeeder())->run();

        $project = Project::create([
            'name' => 'Proyek Simulasi Uji',
            'status' => 'active',
            'is_simulation' => true,
            'created_by' => $admin->id,
        ]);

        $matrix = [
            ['A - UI/UX Designer', 'A', [4, 3, 5, 4, 5]],
            ['B - Frontend Developer', 'B', [4, 4, 4, 4, 4]],
            ['C - Backend Developer', 'C', [5, 4, 3, 3, 5]],
            ['D - Database Developer', 'D', [4, 3, 4, 5, 4]],
            ['E - System Analyst', 'E', [3, 4, 4, 4, 3]],
            ['F - Project Manager', 'F', [3, 5, 5, 5, 4]],
        ];
        $criteria = Criteria::orderBy('sort_order')->get();

        $scores = [];
        foreach ($matrix as [$name, $code, $vals]) {
            $cand = Candidate::create(['name' => $name, 'identifier' => $code, 'is_active' => true]);
            foreach ($criteria as $i => $c) {
                $scores[$cand->id][$c->id] = $vals[$i];
            }
        }

        // skor di luar rentang ditolak
        $bad = $scores;
        $firstCand = array_key_first($bad);
        $firstCrit = array_key_first($bad[$firstCand]);
        $bad[$firstCand][$firstCrit] = 9;
        $this->from('/projects/'.$project->id.'/assessments')
            ->post('/projects/'.$project->id.'/assessments', ['scores' => $bad])
            ->assertSessionHasErrors();
        $this->assertDatabaseCount('assessments', 0);

        // skor valid tersimpan
        $this->post('/projects/'.$project->id.'/assessments', ['scores' => $scores])
            ->assertRedirect();
        $this->assertDatabaseCount('assessments', 30);

        // jalankan TOPSIS
        $this->post('/projects/'.$project->id.'/topsis/run', ['label' => 'Run Uji Golden'])
            ->assertRedirect();

        $run = TopsisRun::where('project_id', $project->id)->first();
        $this->assertNotNull($run);
        $this->assertNotNull($run->criteria_snapshot, 'snapshot kriteria harus tersimpan');
        $this->assertNotNull($run->calculation_snapshot, 'snapshot perhitungan harus tersimpan');

        $expected = [
            'C' => [0.0550, 0.0708, 0.5630, 1],
            'F' => [0.0636, 0.0720, 0.5307, 2],
            'B' => [0.0485, 0.0485, 0.5000, 3],
            'A' => [0.0628, 0.0554, 0.4686, 4],
            'D' => [0.0648, 0.0479, 0.4251, 5],
            'E' => [0.0748, 0.0357, 0.3227, 6],
        ];
        foreach ($run->results()->with('candidate')->get() as $row) {
            $e = $expected[$row->candidate->identifier];
            $this->assertEqualsWithDelta($e[0], (float) $row->d_plus, 0.0001);
            $this->assertEqualsWithDelta($e[1], (float) $row->d_minus, 0.0001);
            $this->assertEqualsWithDelta($e[2], (float) $row->ci, 0.0001);
            $this->assertSame($e[3], $row->rank);
        }

        // halaman detail menampilkan hasil dan peringatan metodologis
        $this->get('/topsis/runs/'.$run->id)
            ->assertOk()
            ->assertSee('0,5630')
            ->assertSee('bukan komposisi tim optimal otomatis');

        // snapshot tidak berubah saat bobot master diubah kemudian
        $snapshotBefore = $run->criteria_snapshot;
        Criteria::where('code', 'K1')->update(['default_weight' => 0.40]);
        $run->refresh();
        $this->assertSame($snapshotBefore, $run->criteria_snapshot);
    }

    public function test_manual_team_formation_is_saved_as_user_decision(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $project = Project::create(['name' => 'Proyek Tim', 'status' => 'active', 'created_by' => $admin->id]);
        $a = Candidate::create(['name' => 'Anggota A', 'is_active' => true]);
        $b = Candidate::create(['name' => 'Anggota B', 'is_active' => true]);

        $this->post('/projects/'.$project->id.'/teams', [
            'name' => 'Tim Uji Manual',
            'notes' => 'Dipilih berdasarkan pertimbangan pengguna.',
            'members' => [
                ['candidate_id' => $a->id],
                ['candidate_id' => $b->id],
            ],
        ])->assertRedirect();

        $team = TeamFormation::where('project_id', $project->id)->first();
        $this->assertNotNull($team);
        $this->assertSame('Tim Uji Manual', $team->name);
        $this->assertStringContainsString('bukan optimasi otomatis TOPSIS', $team->notes);
        $this->assertCount(2, $team->members);

        $this->get('/projects/'.$project->id.'/teams')
            ->assertOk()
            ->assertSee('bukan optimasi komposisi tim otomatis')
            ->assertSee('Tim Uji Manual');
    }
}
