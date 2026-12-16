<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopsisRunResult extends Model
{
    protected $fillable = ['topsis_run_id', 'candidate_id', 'd_plus', 'd_minus', 'ci', 'rank'];

    protected $casts = ['d_plus' => 'decimal:8', 'd_minus' => 'decimal:8', 'ci' => 'decimal:8'];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function run()
    {
        return $this->belongsTo(TopsisRun::class, 'topsis_run_id');
    }
}
