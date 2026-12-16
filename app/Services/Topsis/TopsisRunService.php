<?php

namespace App\Services\Topsis;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\TopsisRun;
use App\Models\TopsisRunResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orkestrasi run TOPSIS + persist snapshot (transaksi). Historis imutabel secara logika.
 * TOPSIS = peringkat kandidat, BUKAN optimasi komposisi tim otomatis.
 */
class TopsisRunService
{
    public function __construct(private TopsisService $topsis) {}

    public function runForProject(int $projectId, ?int $userId = null, ?string $label = null, bool $isSimulation = false): TopsisRun
    {
        $project = Project::findOrFail($projectId);
        // Prefer per-project weights; fallback to global default (for baseline).
        $pc = $project->project_criteria()->where('version', 1)->get();
        $critArr = $pc->isNotEmpty()
            ? $pc->map(fn ($c) => [
                'id' => $c->id,
                'criteria_id' => $c->criteria_id,
                'code' => $c->criteria->code ?? 'K1',
                'name' => $c->criteria->name ?? 'K1',
                'weight' => (float) $c->weight,
                'type' => $c->type,
                'version' => $c->version,
            ])->values()->all()
            : Criteria::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn ($c) => ['id' => $c->id, 'criteria_id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'weight' => (float) $c->default_weight, 'type' => $c->type, 'version' => 1])->values()->all();

        if (empty($critArr)) {
            throw ValidationException::withMessages(['criteria' => 'Kriteria belum tersedia.']);
        }

        $candidateIds = Assessment::where('project_id', $projectId)->distinct()->pluck('candidate_id');
        if ($candidateIds->isEmpty()) {
            throw ValidationException::withMessages(['assessments' => 'Belum ada penilaian untuk proyek ini.']);
        }
        $candidates = Candidate::whereIn('id', $candidateIds)->get()->keyBy('id');
        // Abaikan penilaian yatim (kandidatnya sudah dihapus) agar tidak gagal FK saat menyimpan hasil.
        $candidateIds = $candidateIds->filter(fn ($id) => $candidates->has($id))->values();
        if ($candidateIds->isEmpty()) {
            throw ValidationException::withMessages(['assessments' => 'Belum ada penilaian untuk kandidat yang masih terdaftar.']);
        }

        $alts = [];
        foreach ($candidateIds as $cid) {
            $scores = [];
            foreach ($critArr as $c) {
                $a = Assessment::where(['project_id' => $projectId, 'candidate_id' => $cid, 'criteria_id' => $c['id']])->first();
                if (! $a) {
                    throw ValidationException::withMessages(['assessments' => 'Penilaian tidak lengkap untuk kandidat '.($candidates[$cid]->name ?? "#$cid")." (kriteria {$c['code']})."]);
                }
                $scores[] = (float) $a->score;
            }
            $alts[] = ['id' => $cid, 'name' => $candidates[$cid]->name ?? ('#'.$cid), 'scores' => $scores];
        }

        $calc = $this->topsis->calculate($alts, $critArr);
        if (! $calc['valid']) {
            throw ValidationException::withMessages(['topsis' => implode(' ', $calc['errors'])]);
        }

        return DB::transaction(function () use ($projectId, $userId, $label, $isSimulation, $critArr, $calc) {
            $run = TopsisRun::create([
                'project_id' => $projectId, 'triggered_by' => $userId, 'label' => $label,
                'is_simulation' => $isSimulation, 'criteria_snapshot' => $critArr,
                'calculation_snapshot' => $calc['steps'],
                'notes' => 'Hasil TOPSIS = peringkat kandidat (bukan optimasi tim otomatis). Snapshot imutabel secara logika.',
            ]);
            foreach ($calc['results'] as $row) {
                TopsisRunResult::create([
                    'topsis_run_id' => $run->id, 'candidate_id' => $row['alternative_id'],
                    'd_plus' => $row['d_plus'], 'd_minus' => $row['d_minus'], 'ci' => $row['ci'], 'rank' => $row['rank'],
                ]);
            }

            return $run->load('results.candidate');
        });
    }
}
