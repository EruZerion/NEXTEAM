<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamFormationMember extends Model
{
    protected $fillable = ['team_formation_id', 'candidate_id', 'project_role_id', 'notes'];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function role()
    {
        return $this->belongsTo(ProjectRole::class, 'project_role_id');
    }
}
