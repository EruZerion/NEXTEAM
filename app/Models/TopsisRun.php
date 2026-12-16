<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopsisRun extends Model
{
    protected $fillable = ['project_id', 'triggered_by', 'label', 'is_simulation', 'criteria_snapshot', 'calculation_snapshot', 'notes'];

    protected $casts = ['is_simulation' => 'boolean', 'criteria_snapshot' => 'array', 'calculation_snapshot' => 'array'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function results()
    {
        return $this->hasMany(TopsisRunResult::class)->orderBy('rank');
    }
}
