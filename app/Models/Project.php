<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = ['name', 'description', 'status', 'is_simulation', 'created_by', 'experiment_type', 'is_baseline', 'is_protected', 'parent_experiment_id', 'experiment_config'];

    protected $casts = [
        'is_simulation' => 'boolean',
        'is_baseline' => 'boolean',
        'is_protected' => 'boolean',
        'parent_experiment_id' => 'integer',
        'experiment_config' => 'array',
    ];

    public function roles()
    {
        return $this->hasMany(ProjectRole::class);
    }

    public function assessments()
    {
        return $this->hasMany(Assessment::class);
    }

    public function runs()
    {
        return $this->hasMany(TopsisRun::class);
    }

    // CATATAN: kandidat adalah entitas global (tidak ada kolom kandidat
    // di tabel projects; scope per proyek lewat tabel assessments).
    // Relation hasMany(Candidate::class,'candidate_id') lama dihapus
    // karena FK-nya tidak ada di schema (menyebabkan 500 saat duplikasi).
    public function teamFormations()
    {
        return $this->hasMany(TeamFormation::class);
    }

    public function project_criteria()
    {
        return $this->hasMany(ProjectCriteria::class);
    }

    public function children()
    {
        return $this->hasMany(Project::class, 'parent_experiment_id');
    }

    public function latestRun()
    {
        return $this->hasOne(TopsisRun::class, 'project_id')->latest();
    }

    public function parent()
    {
        return $this->belongsTo(Project::class, 'parent_experiment_id');
    }

    public function isBaseline(): bool
    {
        return (bool) $this->is_baseline;
    }

    public function isProtected(): bool
    {
        return (bool) $this->is_protected;
    }

    public function experimentLabel(): string
    {
        if ($this->is_baseline) {
            return 'BASELINE';
        }

        return strtoupper($this->experiment_type ?? 'SIMULASI');
    }
}
