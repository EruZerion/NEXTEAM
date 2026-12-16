<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\TopsisRun;
use App\Services\Topsis\TopsisRunService;
use Illuminate\Http\Request;

class TopsisController extends Controller
{
    public function run(Request $r, Project $project, TopsisRunService $svc)
    {
        $run = $svc->runForProject($project->id, $r->user()->id ?? null, $r->input('label'), (bool) $project->is_simulation);

        return redirect()->route('topsis.show', $run)->with('ok', 'Perhitungan TOPSIS selesai (peringkat kandidat, bukan optimasi tim otomatis).');
    }

    public function show(TopsisRun $run)
    {
        $run->load('results.candidate', 'project');

        return view('topsis.show', compact('run'));
    }
}
