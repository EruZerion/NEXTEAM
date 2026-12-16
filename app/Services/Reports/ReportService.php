<?php

namespace App\Services\Reports;

use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\TopsisRun;
use Illuminate\Support\Collection;

/**
 * Menyusun data laporan NEXTEAM: ringkasan per proyek + baris siap ekspor.
 * Semua ekspor memakai header berbahasa Indonesia yang juga dikenali importer.
 */
class ReportService
{
    public const CANDIDATE_HEADERS = ['Nama', 'NIM/Kode', 'Email', 'Aktif', 'Catatan Profil'];

    public const ASSESSMENT_HEADERS = ['NIM/Kode', 'Nama Kandidat', 'Kode Kriteria', 'Nama Kriteria', 'Nilai'];

    public const TOPSIS_HEADERS = ['Peringkat', 'NIM/Kode', 'Nama Kandidat', 'D+', 'D-', 'Ci'];

    public const TEAM_HEADERS = ['Tim', 'Anggota', 'NIM/Kode', 'Peran', 'Catatan'];

    public const EXPERIMENT_HEADERS = ['Eksperimen', 'Tipe', 'Kandidat', 'Penilaian', 'Run', 'Peringkat 1', 'Ci Tertinggi'];

    public function projects(): Collection
    {
        return Project::orderBy('name')->get();
    }

    public function criteriaCount(Project $project): int
    {
        $projectCriteria = $project->project_criteria()->where('version', 1)->count();

        return $projectCriteria > 0 ? $projectCriteria : Criteria::where('is_active', true)->count();
    }

    /**
     * Ringkasan satu proyek untuk halaman laporan.
     */
    public function overview(Project $project): array
    {
        $criteriaCount = $this->criteriaCount($project);
        $assessments = $project->assessments()->with('candidate')->get();
        $grouped = $assessments->groupBy('candidate_id');

        // Semua kandidat aktif ikut dipantau, plus kandidat nonaktif yang sudah pernah dinilai.
        $candidates = Candidate::where('is_active', true)
            ->orWhereIn('id', $assessments->pluck('candidate_id')->unique())
            ->orderBy('name')
            ->get();

        $completeness = [];
        foreach ($candidates as $candidate) {
            $items = $grouped->get($candidate->id, collect());
            $filled = $items->count();
            $completeness[] = [
                'candidate' => $candidate,
                'name' => $candidate->name,
                'identifier' => $candidate->identifier ?? '',
                'filled' => $filled,
                'total' => $criteriaCount,
                'complete' => $criteriaCount > 0 && $filled >= $criteriaCount,
            ];
        }

        $completeCount = count(array_filter($completeness, fn ($r) => $r['complete']));
        $latestRun = $project->runs()->with('results.candidate')->latest()->first();
        $teams = $project->teamFormations()->with('members.candidate', 'members.role')->latest()->get();

        return [
            'project' => $project,
            'criteriaCount' => $criteriaCount,
            'candidateCount' => count($completeness),
            'assessmentCount' => $assessments->count(),
            'completeCount' => $completeCount,
            'incompleteCount' => count($completeness) - $completeCount,
            'completeness' => $completeness,
            'latestRun' => $latestRun,
            'teams' => $teams,
        ];
    }

    public function candidateRows(): array
    {
        return Candidate::orderBy('name')->get()->map(fn (Candidate $c) => [
            $c->name,
            $c->identifier ?? '',
            $c->email ?? '',
            $c->is_active ? 'Aktif' : 'Nonaktif',
            $c->profile_notes ?? '',
        ])->all();
    }

    public function assessmentRows(Project $project): array
    {
        return $project->assessments()->with('candidate', 'criteria')->get()
            ->sortBy(fn ($a) => mb_strtolower(($a->candidate->name ?? '').' '.($a->criteria->code ?? '')))
            ->map(fn ($a) => [
                $a->candidate->identifier ?? '',
                $a->candidate->name ?? ('#'.$a->candidate_id),
                $a->criteria->code ?? '',
                $a->criteria->name ?? '',
                (int) $a->score,
            ])->values()->all();
    }

    public function topsisRows(?TopsisRun $run): array
    {
        if (! $run) {
            return [];
        }

        return $run->results->sortBy('rank')->map(fn ($r) => [
            (int) $r->rank,
            $r->candidate->identifier ?? '',
            $r->candidate->name ?? ('#'.$r->candidate_id),
            (float) $r->d_plus,
            (float) $r->d_minus,
            (float) $r->ci,
        ])->values()->all();
    }

    public function teamRows(Project $project): array
    {
        $rows = [];
        foreach ($project->teamFormations()->with('members.candidate', 'members.role')->latest()->get() as $team) {
            if ($team->members->isEmpty()) {
                $rows[] = [$team->name, '', '', '', $team->notes ?? ''];

                continue;
            }
            foreach ($team->members as $member) {
                $rows[] = [
                    $team->name,
                    $member->candidate->name ?? ('#'.$member->candidate_id),
                    $member->candidate->identifier ?? '',
                    $member->role->name ?? '',
                    $team->notes ?? '',
                ];
            }
        }

        return $rows;
    }

    public function experimentRows(): array
    {
        return Project::withCount(['assessments', 'runs'])->orderBy('name')->get()->map(function (Project $p) {
            $latestRun = $p->runs()->latest()->first();
            $top = $latestRun?->results()->orderBy('rank')->first();

            return [
                $p->name,
                $p->experimentLabel(),
                $p->assessments()->distinct()->count('candidate_id'),
                (int) $p->assessments_count,
                (int) $p->runs_count,
                $top?->candidate?->name ?? '',
                $top ? (float) $top->ci : '',
            ];
        })->all();
    }
}
