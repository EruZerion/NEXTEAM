<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectCriteria extends Model
{
    protected $fillable = ['project_id', 'criteria_id', 'weight', 'type', 'version'];

    protected $casts = ['weight' => 'decimal:4', 'version' => 'integer'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function criteria()
    {
        return $this->belongsTo(Criteria::class);
    }
}
