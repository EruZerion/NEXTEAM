<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Assessment;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\CriteriaSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

/**
 * RBAC: penegakan role di level route.
 *
 * Model role (migrasi add_role_to_users_table):
 *   admin  — akses penuh, termasuk operasi destruktif eksperimen
 *   dosen  — tulis data & keputusan; operasi destruktif tidak diizinkan
 *   user   — read-only (default; akun hasil registrasi Breeze)
 */
class RbacTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--force' => true]);
        (new CriteriaSeeder())->run();
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' NEXTEAM',
            'email' => strtolower($role).'@nexteam.test',
            'password' => Hash::make('secret-123'),
            'role' => $role,
        ]);
    }

    private function validWeights(): array
    {
        $weights = [];
        foreach (Criteria::orderBy('sort_order')->get() as $c) {
            $weights[$c->id] = $c->default_weight; // total 1.00 dari seeder
        }
        return $weights;
    }

    public function test_admin_has_full_access_including_destructive(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $project = Project::create([
            'name' => 'P Baseline',
            'description' => 'baseline',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $cand = Candidate::create(['name' => 'Kandidat X', 'is_active' => true]);

        // CRUD kandidat + proyek
        $this->post('/candidates', ['name' => 'Kandidat Y'])->assertStatus(302);
        $this->put('/candidates/'.$cand->id, ['name' => 'Kandidat X2'])->assertStatus(302);
        $this->delete('/candidates/'.$cand->id)->assertStatus(302);
        $this->post('/projects', ['name' => 'P Baru'])->assertStatus(302);

        // bobot, penilaian, TOPSIS, tim
        $this->from('/criteria')->post('/criteria', ['weights' => $this->validWeights()])->assertStatus(302);
        $this->post('/projects/'.$project->id.'/assessments', ['scores' => []])->assertStatus(302);
        $this->post('/projects/'.$project->id.'/topsis/run', ['label' => 'Rbac Run'])->assertStatus(302);
        $this->post('/projects/'.$project->id.'/teams', [
            'name' => 'Tim Rbac',
            'members' => [],
        ])->assertStatus(302);

        // eksperimen: buat, duplikasi, reset, hapus
        $this->post('/experiments', [
            'base_project_id' => $project->id,
            'name' => 'Eksp Rbac',
            'experiment_type' => 'weight_variation',
        ])->assertStatus(302);
        $exp = Project::where('name', 'Eksp Rbac')->firstOrFail();
        $this->post('/experiments/'.$exp->id.'/duplicate', ['name' => 'Eksp Rbac Salinan'])->assertStatus(302);
        $this->post('/experiments/'.$exp->id.'/reset', [])->assertStatus(302);
        $this->delete('/experiments/'.$exp->id)->assertStatus(302);
    }

    public function test_dosen_can_write_data_but_not_destructive_experiments(): void
    {
        $dosen = $this->user('dosen');
        $this->actingAs($dosen);

        $project = Project::create([
            'name' => 'P Dosen',
            'status' => 'active',
            'created_by' => $dosen->id,
        ]);

        // tulis data & keputusan: diizinkan
        $this->post('/candidates', ['name' => 'Kandidat Dosen'])->assertStatus(302);
        $this->post('/criteria', ['weights' => $this->validWeights()])->assertStatus(302);
        $this->post('/projects/'.$project->id.'/topsis/run', ['label' => 'Run Dosen'])->assertStatus(302);
        $this->post('/experiments', [
            'base_project_id' => $project->id,
            'name' => 'Eksp Dosen',
            'experiment_type' => 'candidate_variation',
        ])->assertStatus(302);
        $exp = Project::where('name', 'Eksp Dosen')->firstOrFail();
        $this->post('/experiments/'.$exp->id.'/duplicate', ['name' => 'Eksp Dosen Salinan'])->assertStatus(302);

        // operasi destruktif: 403
        $this->post('/experiments/'.$exp->id.'/reset', [])->assertStatus(403);
        $this->delete('/experiments/'.$exp->id)->assertStatus(403);
        $this->assertNotNull(Project::find($exp->id), 'eksperimen harus tetap ada setelah 403');
    }

    public function test_duplicate_with_candidates_and_assessments_does_not_crash(): void
    {
        // Regresi: duplikasi proyek yang punya kandidat + penilaian nyata
        // sebelumnya melempar 500 (relation Project::candidates() yang salah
        // FK, INSERT candidate_id ke tabel candidates yang tidak memilikinya).
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $project = Project::create([
            'name' => 'P Baseline Penuh',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $cand = Candidate::create(['name' => 'Kandidat Penuh', 'identifier' => 'P', 'is_active' => true]);
        $c1 = Criteria::orderBy('sort_order')->first();
        Assessment::create(['project_id' => $project->id, 'candidate_id' => $cand->id, 'criteria_id' => $c1->id, 'score' => 4]);

        $this->post('/experiments/'.$project->id.'/duplicate', ['name' => 'Dup Penuh'])
            ->assertStatus(302);

        $this->assertDatabaseHas('projects', ['name' => 'Dup Penuh']);
        // salinan kandidat terbentuk, data asli tetap ada
        $this->assertDatabaseHas('candidates', ['name' => 'Kandidat Penuh']);
        $this->assertSame(2, Candidate::where('name', 'Kandidat Penuh')->count());
    }

    public function test_student_user_is_read_only(): void
    {
        $student = $this->user('user');
        $this->actingAs($student);

        // baca: semua halaman utama tetap bisa dilihat
        $this->get('/dashboard')->assertOk();
        $this->get('/candidates')->assertOk();
        $this->get('/projects')->assertOk();
        $this->get('/criteria')->assertOk();
        $this->get('/experiments')->assertOk();

        $project = Project::create(['name' => 'P RO', 'status' => 'active', 'created_by' => 1]);
        $cand = Candidate::create(['name' => 'Kandidat RO', 'is_active' => true]);

        // tulis data & keputusan: semua 403
        $this->post('/candidates', ['name' => 'Y'])->assertStatus(403);
        $this->put('/candidates/'.$cand->id, ['name' => 'Y2'])->assertStatus(403);
        $this->delete('/candidates/'.$cand->id)->assertStatus(403);
        $this->post('/projects', ['name' => 'Z'])->assertStatus(403);
        $this->post('/criteria', ['weights' => $this->validWeights()])->assertStatus(403);
        $this->post('/projects/'.$project->id.'/assessments', ['scores' => []])->assertStatus(403);
        $this->post('/projects/'.$project->id.'/topsis/run', ['label' => 'x'])->assertStatus(403);
        $this->post('/projects/'.$project->id.'/teams', ['name' => 'T'])->assertStatus(403);
        $this->post('/experiments', [
            'base_project_id' => $project->id,
            'name' => 'Eksp RO',
            'experiment_type' => 'baseline',
        ])->assertStatus(403);
        $this->post('/experiments/'.$project->id.'/reset', [])->assertStatus(403);
        $this->delete('/experiments/'.$project->id)->assertStatus(403);

        // data tidak berubah
        $this->assertDatabaseHas('candidates', ['id' => $cand->id, 'name' => 'Kandidat RO']);
    }
}
