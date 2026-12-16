<?php

namespace App\Services\Topsis;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;

/**
 * Experiment orchestration service.
 * Menyediakan operasi multi-experimen: daftar, buat salinan, reset, hapus (dengan proteksi baseline).
 * Setiap experiment independen (project-scoped): candidates, assessments, criteria weights, runs.
 */
class ExperimentService
{
    public function listExperiments(int $userId): array
    {
        return Project::with(['latestRun.results.candidate', 'assessments'])
            ->orderByDesc('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'status' => $p->status,
                'experiment_type' => $p->experiment_type,
                'is_baseline' => $p->is_baseline,
                'is_protected' => $p->is_protected,
                'is_simulation' => $p->is_simulation,
                'parent_experiment_id' => $p->parent_experiment_id,
                'candidate_count' => $p->assessments()->distinct()->count('candidate_id'),
                'assessment_count' => $p->assessments()->count(),
                'run_count' => $p->runs()->count(),
                'latest_run' => $p->latestRun,
                'latest_ranking' => ($p->latestRun ? $p->latestRun->results()->orderBy('rank')->first() : null),
            ])->values()->all();
    }

    public function getExperiment(int $projectId): ?array
    {
        $p = Project::with(['latestRun.results.candidate', 'assessments', 'runs.results.candidate'])->find($projectId);
        if (! $p) {
            return null;
        }

        return [
            'project' => $p,
            'candidates' => Candidate::whereIn('id', Assessment::where('project_id', $projectId)->pluck('candidate_id'))->get(),
            'assessments' => $p->assessments()->with('candidate', 'criteria')->get(),
            'criteria_weights' => $this->getExperimentCriteriaWeights($p),
            'runs' => $p->runs()->with(['results.candidate'])->orderByDesc('id')->get(),
        ];
    }

    public function getExperimentCriteriaWeights(Project $project): array
    {
        // Prefer project-specific weights if exist; fallback to global default.
        $pc = $project->project_criteria()->where('version', 1)->get();
        if ($pc->isNotEmpty()) {
            $arr = $pc->map(fn ($c) => [
                'id' => $c->id, 'criteria_id' => $c->criteria_id, 'code' => $c->criteria->code ?? 'K1', 'name' => $c->criteria->name ?? 'K1', 'weight' => (float) $c->weight, 'type' => $c->type, 'version' => $c->version,
            ])->values()->all();

            return ['source' => 'project', 'weights' => $arr];
        }
        $crits = $project->criteria ?? Criteria::where('is_active', true)->get();
        $arr = $crits->map(fn ($c) => ['id' => $c->id, 'criteria_id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'weight' => (float) $c->default_weight, 'type' => $c->type, 'version' => 1])->values()->all();

        return ['source' => 'global', 'weights' => $arr];
    }

    public function createExperimentFromBaseline(int $baselineProjectId, array $config, int $userId): Project
    {
        // Deep-copy candidates + assessments from baseline, with new weight config.
        $baseline = Project::findOrFail($baselineProjectId);
        $baselineAssessments = $baseline->assessments()->get();
        $baselineCandidateIds = $baselineAssessments->pluck('candidate_id')->unique()->values();

        $experiment = Project::create([
            'name' => $config['name'] ?? 'Eksperimen dari Baseline',
            'description' => $config['description'] ?? 'Salinan eksperimen dari baseline',
            'status' => $baseline->status,
            'is_simulation' => true,
            'created_by' => $userId,
            'experiment_type' => $config['experiment_type'] ?? 'candidate_variation',
            'is_baseline' => false,
            'is_protected' => false,
            'parent_experiment_id' => $baselineProjectId,
            'experiment_config' => ['source_baseline_id' => $baselineProjectId, 'copied_from' => 'baseline'],
        ]);

        // Kandidat adalah entitas global (di-scope per proyek lewat assessments,
        // bukan kolom kandidat di tabel projects) -> salin via Candidate::create.
        // Simpan peta id lama -> id salinan supaya penilaian eksperimen menunjuk ke salinannya.
        $candidateMap = [];
        foreach ($baselineCandidateIds as $cid) {
            $expCandidate = Candidate::find($cid);
            if ($expCandidate) {
                $attrs = $expCandidate->toArray();
                unset($attrs['id']);
                $clone = Candidate::create($attrs);
                $candidateMap[$cid] = $clone->id;
            }
        }

        // Copy assessments with baseline weights mapping
        foreach ($baselineAssessments as $a) {
            $experiment->assessments()->create([
                'project_id' => $experiment->id, 'candidate_id' => $candidateMap[$a->candidate_id] ?? $a->candidate_id, 'criteria_id' => $a->criteria_id,
                'score' => $a->score, 'assessor_id' => $a->assessor_id,
            ]);
        }

        // Copy criteria weights from baseline
        foreach ($baseline->project_criteria()->where('version', 1)->get() as $pc) {
            $experiment->project_criteria()->create([
                'criteria_id' => $pc->criteria_id, 'weight' => $pc->weight, 'type' => $pc->type, 'version' => $pc->version,
            ]);
        }

        // Auto-run TOPSIS for new experiment
        try {
            app(TopsisRunService::class)->runForProject($experiment->id, $userId, 'Run otomatis (duplikasi)');
        } catch (\Throwable $e) {
            // silent: masih ada experiment terbentuk, hanya run gagal
        }

        return $experiment;
    }

    public function resetExperiment(int $projectId, int $userId): bool
    {
        $p = Project::find($projectId);
        if (! $p) {
            return false;
        }
        if ($p->is_baseline) {
            return false;
        } // baseline protected
        // Hapus run + results (reset riwayat ke kondisi awal = hapus simulasi/hasil, pertahankan master data)
        // Sebenarnya reset berarti hapus run/results lalu bisa re-run. Master candidates/assessments dipertahankan.
        $p->runs()->delete();
        // Hapus team formations
        $p->teamFormations()->delete();

        // Kembalikan status? Tidak, hanya hapus hasil.
        return true;
    }

    public function deleteExperiment(int $projectId, int $userId): bool
    {
        $p = Project::find($projectId);
        if (! $p) {
            return false;
        }
        if ($p->is_baseline || $p->is_protected) {
            return false;
        } // protected
        $p->assessments()->delete();
        $p->runs()->delete();
        $p->teamFormations()->delete();
        $p->delete();

        return true;
    }

    /**
     * Compare latest TOPSIS runs across experiments.
     * Returns an array of experiment summaries with ranking and Ci values.
     */
    public function compareExperiments(array $experimentIds): array
    {
        $experiments = Project::whereIn('id', $experimentIds)
            ->with(['latestRun.results.candidate', 'project_criteria.criteria'])
            ->get()
            ->keyBy('id');

        $comparison = [];
        foreach ($experimentIds as $id) {
            $exp = $experiments->get($id);
            if (! $exp) {
                continue;
            }
            $run = $exp->latestRun;
            if (! $run) {
                continue;
            }

            $ranking = $run->results()->with('candidate')->orderBy('rank')->get()->map(fn ($r) => [
                'candidate_name' => $r->candidate->name ?? 'Unknown',
                'candidate_identifier' => $r->candidate->identifier ?? 'Unknown',
                'ci' => (float) $r->ci,
                'rank' => $r->rank,
            ])->values()->all();

            $comparison[] = [
                'experiment' => [
                    'id' => $exp->id,
                    'name' => $exp->name,
                    'experiment_type' => $exp->experiment_type,
                    'is_baseline' => $exp->is_baseline,
                    'candidate_count' => $exp->assessments()->distinct()->count('candidate_id'),
                    'run_count' => $exp->runs()->count(),
                    'latest_run' => $run,
                ],
                'ranking' => $ranking,
                'criteria_weights' => $exp->project_criteria->map(fn ($pc) => [
                    'code' => $pc->criteria->code ?? 'K1',
                    'weight' => (float) $pc->weight,
                ])->values()->all(),
            ];
        }

        return $comparison;
    }
}
