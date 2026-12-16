<?php
namespace Database\Seeders;

use App\Models\Project;
use App\Models\Criteria;
use Illuminate\Database\Seeder;

class ExperimentSeeder extends Seeder {
    public function run(): void
    {
        // 1. Baseline experiment (original manuscript data)
        $baseline = Project::create([
            'name' => 'DATA MANUSKRIP — BASELINE',
            'description' => 'Baseline experiment using manuscript data (A-F) with K1-5 weights',
            'status' => 'active',
            under:
        ])
    }
}