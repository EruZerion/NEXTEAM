<?php
namespace Database\Seeders;

use App\Models\Project;
use App\Models\Criteria;
use Illuminate\DatabaseSeeder;

class ExperimentSeeder extends Seeder {
    public function run(): void
    {
        // 1. Baseline experiment (original manuscript data)
        $baseline = Project::create([
            'name' => 'DATA MANUSKRIP — BASELINE',
            'description' => 'Baseline experiment using manuscript data (A-F) with K1-5 weights',
            'status' => 'active',
            'is_simulation' => true,
            'is_baseline' => true,
            'is_protected' => false,
            'created_by' => 1,
        ]);

        // Create criteria K1-K5 with manuscript weights
        foreach (['K1', 'K2', 'K3', 'K4', 'K5'] as $code) {
            Criteria::firstOrCreate([
                'code' => $code,
                'name' => $code,
                'type' => 'benefit',
                'default_weight' => match ($code) {
                    'K1' => 0.30,
                    'K2' => 0.25,
                    'K3' => 0.20,
                    'K4' => 0.15,
                    default => 0.10,
                },
                'is_active' => true,
                'sort_order' => (int) substr($code, 1),
            ]);
        }

        // Candidate data (A-F) - identical to manuscript
        $candidates = [
            ['name' => 'A - UI/UX Designer', 'scores' => [4, 3, 5, 4, 5]],
            ['name' => 'B - Frontend Developer', 'scores' => [4, 4, 4, 4, 4]],
            ['name' => 'C - Backend Developer', 'scores' => [5, 4, 3, 3, 5]],
            ['name' => 'D - Database Developer', 'scores' => [4, 3, 4, 5, 4]],
            ['name' => 'E - System Analyst', 'scores' => [3, 4, 4, 4, 3]],
            ['name' => 'F - Project Manager', 'scores' => [3, 5, 5, 5, 4]],
        ];

        foreach ($candidates as $i => $data) {
            $baseline->assessments()->create([
                'project_id' => $baseline->id,
                'candidate_id' => $i + 1,
                'criteria_id' => $i + 1,
                'score' => $data['scores'][$i],
                'assessor_id' => 1,
            ]);
        }
    }
}
