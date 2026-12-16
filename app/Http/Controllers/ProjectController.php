<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index()
    {
        return view('projects.index', ['projects' => Project::latest()->paginate(15)]);
    }

    public function create()
    {
        return view('projects.form', ['project' => new Project]);
    }

    public function store(Request $r)
    {
        $p = Project::create($r->validate(['name' => 'required', 'description' => 'nullable', 'status' => 'nullable']) + ['created_by' => $r->user()->id ?? null]);

        return redirect()->route('projects.index')->with('ok', 'Proyek dibuat.');
    }

    public function edit(Project $project)
    {
        return view('projects.form', compact('project'));
    }

    public function update(Request $r, Project $project)
    {
        $project->update($r->validate(['name' => 'required', 'description' => 'nullable', 'status' => 'nullable']));

        return redirect()->route('projects.index')->with('ok', 'Proyek diperbarui.');
    }

    public function show(Project $project)
    {
        return view('projects.form', compact('project'));
    }

    public function destroy(Project $project)
    {
        $project->delete();

        return back()->with('ok', 'Proyek dihapus.');
    }
}
