<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Reports\ImportService;
use App\Services\Reports\ReportService;
use App\Services\Reports\SpreadsheetService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reports,
        private ImportService $imports,
        private SpreadsheetService $sheets
    ) {}

    public function index(Request $request)
    {
        $projects = $this->reports->projects();
        $project = $projects->firstWhere('id', (int) $request->query('project')) ?? $projects->first();
        $overview = $project ? $this->reports->overview($project) : null;

        return view('reports.index', compact('projects', 'project', 'overview'));
    }

    public function export(Request $request, string $type)
    {
        $project = $this->projectFrom($request);

        [$name, $headers, $rows] = $this->dataset($type, $project);
        $filename = $this->slug($name).'_'.now()->format('Ymd_His');
        $format = strtolower((string) $request->query('format', 'xlsx'));

        if ($format === 'csv') {
            return $this->sheets->csvDownload($filename.'.csv', $headers, $rows);
        }

        return $this->sheets->xlsxDownload($filename.'.xlsx', $name, $headers, $rows);
    }

    public function template(string $type)
    {
        [$name, $headers] = match ($type) {
            'candidates' => ['Kandidat', ReportService::CANDIDATE_HEADERS],
            'assessments' => ['Penilaian', ['NIM/Kode', 'Nama Kandidat', 'Kode Kriteria', 'Nilai']],
            default => abort(404),
        };

        return $this->sheets->csvDownload('template_'.$type.'.csv', $headers, []);
    }

    public function importCandidates(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,tsv,xlsx', 'max:4096']]);

        try {
            $data = $this->sheets->read($request->file('file'));
            $result = $this->imports->candidates($data['headers'], $data['rows']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('import_result', $result);
    }

    public function importAssessments(Request $request, Project $project)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,tsv,xlsx', 'max:4096']]);

        try {
            $data = $this->sheets->read($request->file('file'));
            $result = $this->imports->assessments($project, $data['headers'], $data['rows']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('import_result', $result);
    }

    private function projectFrom(Request $request): Project
    {
        $id = $request->integer('project') ?: Project::orderBy('id')->value('id');

        return Project::findOrFail($id);
    }

    /**
     * @return array{0:string,1:array,2:array}
     */
    private function dataset(string $type, Project $project): array
    {
        $latestRun = $project->runs()->with('results.candidate')->latest()->first();

        return match ($type) {
            'candidates' => ['Kandidat', ReportService::CANDIDATE_HEADERS, $this->reports->candidateRows()],
            'assessments' => ['Penilaian '.$project->name, ReportService::ASSESSMENT_HEADERS, $this->reports->assessmentRows($project)],
            'topsis' => ['Hasil TOPSIS '.$project->name, ReportService::TOPSIS_HEADERS, $this->reports->topsisRows($latestRun)],
            'teams' => ['Tim '.$project->name, ReportService::TEAM_HEADERS, $this->reports->teamRows($project)],
            'experiments' => ['Eksperimen', ReportService::EXPERIMENT_HEADERS, $this->reports->experimentRows()],
            default => abort(404),
        };
    }

    private function slug(string $value): string
    {
        $value = preg_replace('/[^A-Za-z0-9]+/', '_', $value) ?? 'data';

        return trim($value, '_');
    }
}
