<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamFormation extends Model
{
    protected $fillable = ['project_id', 'topsis_run_id', 'name', 'notes', 'created_by'];

    public function members()
    {
        return $this->hasMany(TeamFormationMember::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
