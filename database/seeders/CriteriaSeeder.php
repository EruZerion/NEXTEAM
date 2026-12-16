<?php

namespace Database\Seeders;

use App\Models\Criteria;
use Illuminate\Database\Seeder;

class CriteriaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [ // [FAKTA MANUSKRIP] K1-K5 benefit, jumlah bobot 1.00
            ['code' => 'K1', 'name' => 'Kompetensi Teknis', 'type' => 'benefit', 'default_weight' => 0.30, 'sort_order' => 1],
            ['code' => 'K2', 'name' => 'Pengalaman Proyek', 'type' => 'benefit', 'default_weight' => 0.25, 'sort_order' => 2],
            ['code' => 'K3', 'name' => 'Kesesuaian Minat', 'type' => 'benefit', 'default_weight' => 0.20, 'sort_order' => 3],
            ['code' => 'K4', 'name' => 'Ketersediaan Waktu', 'type' => 'benefit', 'default_weight' => 0.15, 'sort_order' => 4],
            ['code' => 'K5', 'name' => 'Kesesuaian Peran', 'type' => 'benefit', 'default_weight' => 0.10, 'sort_order' => 5],
        ];
        foreach ($rows as $r) {
            Criteria::updateOrCreate(['code' => $r['code']], $r + ['is_active' => true]);
        }
    }
}
