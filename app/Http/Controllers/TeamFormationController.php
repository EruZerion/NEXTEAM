<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Project;
use App\Models\TeamFormation;
use App\Models\TeamFormationMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeamFormationController extends Controller
{
    public function index(Project $project)
    {
        return view('teams.index', ['project' => $project, 'formations' => $project->hasMany(TeamFormation::class)->with('members.candidate', 'members.role')->latest()->get(),
            'candidates' => Candidate::where('is_active', true)->get(), 'roles' => $project->roles, 'latestRun' => $project->runs()->with('results.candidate')->latest()->first()]);
    }

    public function store(Request $r, Project $project)
    {
        $data = $r->validate([
            'name' => 'required|string|max:255',
            'topsis_run_id' => ['nullable', 'integer', Rule::exists('topsis_runs', 'id')->where('project_id', $project->id)],
            'members' => 'array',
            'members.*.candidate_id' => ['required', 'integer', Rule::exists('candidates', 'id')],
            'members.*.project_role_id' => ['nullable', 'integer', Rule::exists('project_roles', 'id')->where('project_id', $project->id)],
            'notes' => 'nullable|string',
        ]);
        $ids = collect($data['members'] ?? [])->pluck('candidate_id');
        if ($ids->count() !== $ids->unique()->count()) {
            return back()->with('error', 'Anggota tim tidak boleh dobel. Periksa pilihan Anda.');
        }
        DB::transaction(function () use ($project, $data, $r) {
            $f = TeamFormation::create(['project_id' => $project->id, 'topsis_run_id' => $data['topsis_run_id'] ?? null, 'name' => $data['name'], 'notes' => ($data['notes'] ?? '').' [Keputusan manual pengguna; bukan optimasi otomatis TOPSIS.]', 'created_by' => $r->user()->id ?? null]);
            foreach (($data['members'] ?? []) as $m) {
                TeamFormationMember::create(['team_formation_id' => $f->id, 'candidate_id' => $m['candidate_id'], 'project_role_id' => $m['project_role_id'] ?? null]);
            }
        });

        return back()->with('ok', 'Komposisi tim disimpan (keputusan manual pengguna).');
    }
}
