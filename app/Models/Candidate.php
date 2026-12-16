<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Candidate extends Model
{
    protected $fillable = ['name', 'identifier', 'email', 'profile_notes', 'competency_profile', 'is_active'];

    protected $casts = ['competency_profile' => 'array', 'is_active' => 'boolean'];

    public function assessments()
    {
        return $this->hasMany(Assessment::class);
    }
}
