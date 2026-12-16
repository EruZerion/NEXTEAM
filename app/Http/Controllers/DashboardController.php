<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use App\Models\TopsisRun;

class DashboardController extends Controller
{
    public function index()
    {
        $latestRun = TopsisRun::with('results.candidate')->latest()->first();
        $topRow = $latestRun ? $latestRun->results->sortBy('rank')->first() : null;

        return view('dashboard.index', [
            'stats' => [
                'candidates' => Candidate::count(), 'projects' => Project::count(),
                'assessments' => Assessment::count(), 'runs' => TopsisRun::count(),
            ],
            'latestRuns' => TopsisRun::with('project')->latest()->take(5)->get(),
            'criteria' => Criteria::orderBy('sort_order')->orderBy('id')->get(),
            'topCandidate' => $topRow ? [
                'name' => $topRow->candidate->name ?? ('#'.$topRow->candidate_id),
                'ci' => number_format((float) $topRow->ci, 4, ',', '.'),
            ] : null,
        ]);
    }
}
