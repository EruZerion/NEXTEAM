<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\TeamFormation;
use App\Models\User;
use App\Services\Reports\SpreadsheetService;
use Database\Seeders\CriteriaSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

/**
 * Regresi modul Laporan: halaman ringkasan, ekspor CSV/XLSX, template,
 * impor kandidat & penilaian, validasi baris, dan RBAC impor.
 */
class ReportsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--force' => true]);
    }

    private function user(string $role = 'admin'): User
    {
        return User::create([
            'name' => 'Pengguna '.$role,
            'email' => $role.'@reports.test',
            'password' => Hash::make('secret-123'),
            'role' => $role,
        ]);
    }

    private function projectWithData(User $admin): Project
    {
        (new CriteriaSeeder())->run();
        $project = Project::create(['name' => 'Proyek Laporan', 'status' => 'active', 'created_by' => $admin->id]);
        $criteria = Criteria::orderBy('sort_order')->get();
        $cand = Candidate::create(['name' => 'Kandidat Laporan', 'identifier' => 'L-001', 'is_active' => true]);
        foreach ($criteria as $c) {
            Assessment::create([
                'project_id' => $project->id, 'candidate_id' => $cand->id,
                'criteria_id' => $c->id, 'score' => 4,
            ]);
        }

        return $project;
    }

    public function test_reports_page_renders_summary(): void
    {
        $admin = $this->user();
        $this->actingAs($admin);
        $this->projectWithData($admin);
        Candidate::create(['name' => 'Belum Dinilai', 'identifier' => 'BD-01', 'is_active' => true]);

        $this->get('/reports')
            ->assertOk()
            ->assertSee('Laporan NEXTEAM')
            ->assertSee('Kelengkapan Penilaian')
            ->assertSee('Kandidat Laporan')
            ->assertSee('Belum Dinilai')
            ->assertSee('0/5')
            ->assertSee('Ekspor Data')
            ->assertSee('Impor Data');
    }

    public function test_candidates_export_as_csv_and_xlsx(): void
    {
        $admin = $this->user();
        $this->actingAs($admin);
        $project = $this->projectWithData($admin);

        $csv = $this->get('/reports/export/candidates?project='.$project->id.'&format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('Nama', $csv->streamedContent());
        $this->assertStringContainsString('Kandidat Laporan', $csv->streamedContent());

        $xlsx = $this->get('/reports/export/assessments?project='.$project->id.'&format=xlsx');
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('content-type'));
        $this->assertStringStartsWith('PK', file_get_contents($xlsx->getFile()->getPathname()));
    }

    public function test_xlsx_writer_and_reader_roundtrip(): void
    {
        $service = app(SpreadsheetService::class);
        $headers = ['Nama', 'NIM/Kode', 'Nilai'];
        $rows = [['Ani', '001', 4], ['Budi', '002', 5], ['Citra dengan spasi & <karakter>', '', 3]];

        $bytes = $service->buildXlsx('Uji', $headers, $rows);
        $file = UploadedFile::fake()->createWithContent('uji.xlsx', $bytes);
        $data = $service->read($file);

        $this->assertSame(['nama', 'nim_kode', 'nilai'], $data['headers']);
        $this->assertCount(3, $data['rows']);
        $this->assertSame('Ani', $data['rows'][0][0]);
        $this->assertSame('4', $data['rows'][0][2]);
        $this->assertSame('Citra dengan spasi & <karakter>', $data['rows'][2][0]);
    }

    public function test_import_candidates_creates_and_updates(): void
    {
        $admin = $this->user();
        $this->actingAs($admin);
        Candidate::create(['name' => 'Nama Lama', 'identifier' => 'C-01', 'is_active' => true]);

        $csv = "Nama,NIM/Kode,Email,Aktif,Catatan Profil\n"
            ."Nama Baru,C-01,nama.baru@example.com,Aktif,Diperbarui\n"
            ."Kandidat Baru,C-02,,Nonaktif,\n"
            .",C-03,,,\n";

        $this->post('/reports/import/candidates', [
            'file' => UploadedFile::fake()->createWithContent('kandidat.csv', $csv),
        ])->assertRedirect();

        $result = session('import_result');
        $this->assertSame(1, $result['created']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame([], $result['errors']);

        $this->assertDatabaseHas('candidates', ['identifier' => 'C-01', 'name' => 'Nama Baru', 'email' => 'nama.baru@example.com']);
        $this->assertDatabaseHas('candidates', ['identifier' => 'C-02', 'is_active' => false]);
    }

    public function test_import_assessments_scores_and_reports_bad_rows(): void
    {
        $admin = $this->user();
        $this->actingAs($admin);
        $project = $this->projectWithData($admin);
        $k1 = Criteria::where('code', 'K1')->first();
        $k2 = Criteria::where('code', 'K2')->first();

        $csv = "NIM/Kode,Nama Kandidat,Kode Kriteria,Nilai\n"
            ."L-001,,K1,5\n"
            ."L-001,,K2,9\n"
            ."TIDAK-ADA,,K1,4\n"
            ."L-001,,K9,3\n";

        $this->post('/reports/import/assessments/'.$project->id, [
            'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
        ])->assertRedirect();

        $result = session('import_result');
        $this->assertSame(1, $result['updated']);
        $this->assertCount(3, $result['errors']);

        $this->assertDatabaseHas('assessments', ['project_id' => $project->id, 'criteria_id' => $k1->id, 'score' => 5]);
        $this->assertDatabaseMissing('assessments', ['project_id' => $project->id, 'criteria_id' => $k2->id, 'score' => 9]);
    }

    public function test_readonly_user_cannot_import(): void
    {
        $user = $this->user('user');
        $this->actingAs($user);

        $this->post('/reports/import/candidates', [
            'file' => UploadedFile::fake()->createWithContent('kandidat.csv', "Nama\nUji\n"),
        ])->assertForbidden();
    }

    public function test_templates_are_downloadable(): void
    {
        $this->actingAs($this->user());

        $res = $this->get('/reports/template/candidates');
        $res->assertOk();
        $this->assertStringContainsString('Nama', $res->streamedContent());

        $this->get('/reports/template/penilaian')->assertNotFound();
    }
}
