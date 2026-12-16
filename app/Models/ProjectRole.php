<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectRole extends Model
{
    protected $fillable = ['project_id', 'role_name', 'required_count', 'notes'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
