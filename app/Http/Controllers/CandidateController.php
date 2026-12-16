<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\TeamFormationMember;
use App\Models\TopsisRunResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CandidateController extends Controller
{
    public function index(Request $r)
    {
        $q = Candidate::query();
        if ($s = $r->q) {
            $q->where('name', 'like', "%$s%");
        }

        return view('candidates.index', ['candidates' => $q->orderBy('name')->paginate(15)]);
    }

    public function create()
    {
        return view('candidates.form', ['candidate' => new Candidate]);
    }

    public function store(Request $r)
    {
        Candidate::create($r->validate(['name' => 'required', 'identifier' => 'nullable', 'email' => 'nullable|email', 'profile_notes' => 'nullable', 'is_active' => 'nullable|boolean']));

        return redirect()->route('candidates.index')->with('ok', 'Kandidat ditambahkan.');
    }

    public function edit(Candidate $candidate)
    {
        return view('candidates.form', compact('candidate'));
    }

    public function update(Request $r, Candidate $candidate)
    {
        $candidate->update($r->validate(['name' => 'required', 'identifier' => 'nullable', 'email' => 'nullable|email', 'profile_notes' => 'nullable', 'is_active' => 'nullable|boolean']));

        return redirect()->route('candidates.index')->with('ok', 'Kandidat diperbarui.');
    }

    public function destroy(Candidate $candidate)
    {
        // Cegah riwayat TOPSIS / komposisi tim rusak diam-diam.
        if (TeamFormationMember::where('candidate_id', $candidate->id)->exists()) {
            return back()->with('error', 'Kandidat tidak dihapus: masih terdaftar di komposisi tim. Keluarkan dari tim dulu, atau nonaktifkan lewat Edit.');
        }
        if (TopsisRunResult::where('candidate_id', $candidate->id)->exists()) {
            return back()->with('error', 'Kandidat tidak dihapus: sudah dipakai di hasil TOPSIS. Nonaktifkan lewat Edit agar riwayat tetap utuh.');
        }
        DB::transaction(function () use ($candidate) {
            Assessment::where('candidate_id', $candidate->id)->delete();
            $candidate->delete();
        });

        return back()->with('ok', 'Kandidat dihapus.');
    }

    public function show(Candidate $candidate)
    {
        return view('candidates.form', compact('candidate'));
    }
}
