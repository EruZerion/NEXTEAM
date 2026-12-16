<?php

namespace App\Http\Controllers;

use App\Models\Criteria;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CriteriaController extends Controller
{
    public function index()
    {
        return view('criteria.index', ['criteria' => Criteria::orderBy('sort_order')->get()]);
    }

    public function update(Request $r)
    {
        $data = $r->validate(['weights' => 'required|array', 'weights.*' => 'numeric|min:0']);
        $sum = array_sum($data['weights']);
        if (abs($sum - 1.0) > 0.0001) {
            throw ValidationException::withMessages(['weights' => 'Total bobot harus 1,00 (sekarang '.round($sum, 4).').']);
        }
        foreach ($data['weights'] as $id => $w) {
            Criteria::where('id', $id)->update(['default_weight' => $w]);
        }

        return back()->with('ok', 'Bobot diperbarui. [CATATAN] Hasil run lama tetap memakai snapshot bobot saat run.');
    }
}
