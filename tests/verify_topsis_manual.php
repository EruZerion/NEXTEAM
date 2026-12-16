<?php

// Manual TOPSIS verifier (no Laravel bootstrap). Run: php tests/verify_topsis_manual.php
require __DIR__.'/../app/Services/Topsis/TopsisService.php';
use App\Services\Topsis\TopsisService;

$svc = new TopsisService;
$criteria = TopsisService::DEFAULT_CRITERIA;
$alts = [
    ['id' => 'A', 'name' => 'A - UI/UX Designer', 'scores' => [4, 3, 5, 4, 5]],
    ['id' => 'B', 'name' => 'B - Frontend Developer', 'scores' => [4, 4, 4, 4, 4]],
    ['id' => 'C', 'name' => 'C - Backend Developer', 'scores' => [5, 4, 3, 3, 5]],
    ['id' => 'D', 'name' => 'D - Database Developer', 'scores' => [4, 3, 4, 5, 4]],
    ['id' => 'E', 'name' => 'E - System Analyst', 'scores' => [3, 4, 4, 4, 3]],
    ['id' => 'F', 'name' => 'F - Project Manager', 'scores' => [3, 5, 5, 5, 4]],
];
$expected = ['C' => [0.0550, 0.0708, 0.5630, 1], 'F' => [0.0636, 0.0720, 0.5307, 2], 'B' => [0.0485, 0.0485, 0.5000, 3], 'A' => [0.0628, 0.0554, 0.4686, 4], 'D' => [0.0648, 0.0479, 0.4251, 5], 'E' => [0.0748, 0.0357, 0.3227, 6]];
$r = $svc->calculate($alts, $criteria);
if (! $r['valid']) {
    echo "INVALID\n";
    print_r($r['errors']);
    exit(1);
}
$ok = true;
foreach ($r['ranking'] as $row) {
    $e = $expected[$row['alternative_id']];
    $m = abs($row['d_plus'] - $e[0]) < 1e-4 && abs($row['d_minus'] - $e[1]) < 1e-4 && abs($row['ci'] - $e[2]) < 1e-4 && $row['rank'] == $e[3];
    $ok = $ok && $m;
    printf("%s D+=%.4f D-=%.4f Ci=%.4f rank=%d %s\n", $row['alternative_id'], $row['d_plus'], $row['d_minus'], $row['ci'], $row['rank'], $m ? 'OK' : 'FAIL');
}
echo $ok ? "ALL_MATCH\n" : "MISMATCH\n";
exit($ok ? 0 : 1);
