<?php

namespace Tests\Unit;

use App\Services\Topsis\TopsisService;
use PHPUnit\Framework\TestCase;

class TopsisServiceTest extends TestCase
{
    public function test_manuscript_golden_case_a_to_f(): void
    {
        $svc = new TopsisService;
        $criteria = TopsisService::DEFAULT_CRITERIA; // K1..K5 benefit, 0.30/0.25/0.20/0.15/0.10
        $alts = [
            ['id' => 'A', 'name' => 'A - UI/UX Designer', 'scores' => [4, 3, 5, 4, 5]],
            ['id' => 'B', 'name' => 'B - Frontend Developer', 'scores' => [4, 4, 4, 4, 4]],
            ['id' => 'C', 'name' => 'C - Backend Developer', 'scores' => [5, 4, 3, 3, 5]],
            ['id' => 'D', 'name' => 'D - Database Developer', 'scores' => [4, 3, 4, 5, 4]],
            ['id' => 'E', 'name' => 'E - System Analyst', 'scores' => [3, 4, 4, 4, 3]],
            ['id' => 'F', 'name' => 'F - Project Manager', 'scores' => [3, 5, 5, 5, 4]],
        ];
        $r = $svc->calculate($alts, $criteria);
        $this->assertTrue($r['valid'], 'Hasil harus valid: '.implode('; ', $r['errors']));
        $byId = [];
        foreach ($r['results'] as $row) {
            $byId[$row['alternative_id']] = $row;
        }
        $expected = [
            'A' => ['d_plus' => 0.0628, 'd_minus' => 0.0554, 'ci' => 0.4686, 'rank' => 4],
            'B' => ['d_plus' => 0.0485, 'd_minus' => 0.0485, 'ci' => 0.5000, 'rank' => 3],
            'C' => ['d_plus' => 0.0550, 'd_minus' => 0.0708, 'ci' => 0.5630, 'rank' => 1],
            'D' => ['d_plus' => 0.0648, 'd_minus' => 0.0479, 'ci' => 0.4251, 'rank' => 5],
            'E' => ['d_plus' => 0.0748, 'd_minus' => 0.0357, 'ci' => 0.3227, 'rank' => 6],
            'F' => ['d_plus' => 0.0636, 'd_minus' => 0.0720, 'ci' => 0.5307, 'rank' => 2],
        ];
        foreach ($expected as $id => $e) {
            $this->assertArrayHasKey($id, $byId);
            $this->assertEqualsWithDelta($e['d_plus'], $byId[$id]['d_plus'], 0.0001, "D+ $id");
            $this->assertEqualsWithDelta($e['d_minus'], $byId[$id]['d_minus'], 0.0001, "D- $id");
            $this->assertEqualsWithDelta($e['ci'], $byId[$id]['ci'], 0.0001, "Ci $id");
            $this->assertSame($e['rank'], $byId[$id]['rank'], "Rank $id");
        }
        $this->assertSame(['C', 'F', 'B', 'A', 'D', 'E'], array_column($r['ranking'], 'alternative_id'));
    }

    public function test_rejects_invalid_weight_sum(): void
    {
        $svc = new TopsisService;
        $criteria = [['code' => 'K1', 'weight' => 0.5, 'type' => 'benefit'], ['code' => 'K2', 'weight' => 0.4, 'type' => 'benefit']];
        $alts = [['id' => 'A', 'name' => 'A', 'scores' => [4, 3]]];
        $r = $svc->calculate($alts, $criteria);
        $this->assertFalse($r['valid']);
    }
}
