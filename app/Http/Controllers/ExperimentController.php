<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Topsis\ExperimentService;
use Illuminate\Http\Request;

class ExperimentController extends Controller
{
    public ExperimentService $experimentService;

    public function __construct(ExperimentService $experimentService)
    {
        $this->experimentService = $experimentService;
    }

    public function index()
    {
        $experiments = $this->experimentService->listExperiments(auth()->id() ?? null);

        return view('experiments.index', compact('experiments'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'base_project_id' => ['required', 'integer', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'experiment_type' => ['required', 'in:baseline,weight_variation,candidate_variation,assessment_variation,special_case,large_scale'],
        ]);

        $userId = auth()->id();

        $experiment = $this->experimentService->createExperimentFromBaseline($data['base_project_id'], $data, $userId);

        return redirect()->route('experiments.show', $experiment->id)
            ->with('ok', 'Eksperimen baru dibuat.');
    }

    public function show(Project $experiment)
    {
        $data = $this->experimentService->getExperiment($experiment->id);
        if (! $data) {
            abort(404, 'Eksperimen tidak ditemukan');
        }

        return view('experiments.show', compact('data'));
    }

    public function destroy(Project $experiment)
    {
        $userId = auth()->id();

        $result = $this->experimentService->deleteExperiment($experiment->id, $userId);

        if (! $result) {
            return back()->with('error', 'Tidak dapat menghapus eksperimen.');
        }

        return back()->with('ok', 'Eksperimen dihapus.');
    }

    public function duplicate(Request $request, Project $experiment)
    {
        $userId = auth()->id();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $newExperiment = $this->experimentService->createExperimentFromBaseline($experiment->id, $data, $userId);

        return redirect()->route('experiments.show', $newExperiment->id)
            ->with('ok', 'Eksperimen diduplikasi.');
    }

    public function reset(Request $request, Project $experiment)
    {
        $userId = auth()->id();

        $result = $this->experimentService->resetExperiment($experiment->id, $userId);

        if (! $result) {
            return back()->with('error', 'Tidak dapat me-reset eksperimen.');
        }

        return back()->with('ok', 'Histori TOPSIS telah direset.');
    }
}
