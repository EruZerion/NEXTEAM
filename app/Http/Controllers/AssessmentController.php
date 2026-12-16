<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssessmentController extends Controller
{
    public function edit(Project $project)
    {
        return view('assessments.edit', [
            'project' => $project->load('roles'),
            'candidates' => Candidate::where('is_active', true)->orderBy('name')->get(),
            'criteria' => Criteria::where('is_active', true)->orderBy('sort_order')->get(),
            'existing' => Assessment::where('project_id', $project->id)->get()->groupBy('candidate_id'),
        ]);
    }

    public function store(Request $r, Project $project)
    {
        $data = $r->validate(['scores' => 'required|array']);
        $validCandidates = Candidate::whereIn('id', array_keys($data['scores']))->pluck('id')->all();
        $criteriaIds = collect($data['scores'])->flatMap(fn ($byCrit) => array_keys($byCrit))->unique()->all();
        $validCriteria = Criteria::whereIn('id', $criteriaIds)->pluck('id')->all();
        foreach ($data['scores'] as $candidateId => $byCrit) {
            if (! in_array((int) $candidateId, $validCandidates, true)) {
                throw ValidationException::withMessages(['scores' => 'Ada kandidat yang sudah tidak tersedia. Muat ulang halaman penilaian.']);
            }
            foreach ($byCrit as $criteriaId => $score) {
                $r->validate(["scores.$candidateId.$criteriaId" => 'required|integer|min:1|max:5']);
                if (! in_array((int) $criteriaId, $validCriteria, true)) {
                    throw ValidationException::withMessages(['scores' => 'Ada kriteria yang sudah tidak tersedia. Muat ulang halaman penilaian.']);
                }
                Assessment::updateOrCreate(['project_id' => $project->id, 'candidate_id' => $candidateId, 'criteria_id' => $criteriaId],
                    ['score' => $score, 'assessor_id' => $r->user()->id ?? null]);
            }
        }

        return back()->with('ok', 'Penilaian tersimpan (skala 1-5). Jalankan TOPSIS setelah data lengkap.');
    }
}
