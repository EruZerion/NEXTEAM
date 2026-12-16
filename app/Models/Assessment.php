<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    protected $fillable = ['project_id', 'candidate_id', 'criteria_id', 'score', 'assessor_id'];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function criteria()
    {
        return $this->belongsTo(Criteria::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
