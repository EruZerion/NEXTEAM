<?php

namespace App\Services\Topsis;

/**
 * TopsisService — implementasi TOPSIS sesuai manuscript NEXTEAM.
 * [FAKTA MANUSKRIP] K1-K5 benefit, bobot default 0.30/0.25/0.20/0.15/0.10.
 * Persamaan: (1) r_ij = x_ij / sqrt(sum_i x_ij^2)
 *            (2) y_ij = w_j * r_ij
 *            (3) D_i+ = sqrt(sum_j (y_ij - y_j+)^2), y_j+ = max_i y_ij (benefit)
 *            (4) D_i- = sqrt(sum_j (y_ij - y_j-)^2), y_j- = min_i y_ij (benefit)
 *            (5) C_i  = D_i- / (D_i+ + D_i-)
 * Ranking: C_i menurun. TIDAK ada optimasi komposisi tim otomatis.
 */
class TopsisService
{
    /** Bobot & kriteria default manuscript (jangan diubah tanpa persetujuan). */
    public const DEFAULT_CRITERIA = [
        ['code' => 'K1', 'name' => 'Kompetensi Teknis',   'weight' => 0.30, 'type' => 'benefit'],
        ['code' => 'K2', 'name' => 'Pengalaman Proyek',   'weight' => 0.25, 'type' => 'benefit'],
        ['code' => 'K3', 'name' => 'Kesesuaian Minat',    'weight' => 0.20, 'type' => 'benefit'],
        ['code' => 'K4', 'name' => 'Ketersediaan Waktu',  'weight' => 0.15, 'type' => 'benefit'],
        ['code' => 'K5', 'name' => 'Kesesuaian Peran',    'weight' => 0.10, 'type' => 'benefit'],
    ];

    /**
     * @param  array<int,array{id:mixed,name:string,scores:array<int,float|int>}>  $alternatives
     * @param  array<int,array{code?:string,weight:float,type:string}>  $criteria  benefit|cost
     * @return array{valid:bool,errors:array,steps:array,results:array,ranking:array}
     */
    public function calculate(array $alternatives, array $criteria): array
    {
        $errors = $this->validate($alternatives, $criteria);
        if ($errors) {
            return ['valid' => false, 'errors' => $errors, 'steps' => [], 'results' => [], 'ranking' => []];
        }

        $m = count($alternatives);
        $n = count($criteria);
        $weights = array_map(fn ($c) => (float) $c['weight'], $criteria);
        $types = array_map(fn ($c) => strtolower($c['type'] ?? 'benefit'), $criteria);

        // Matriks keputusan X
        $X = [];
        foreach ($alternatives as $ai => $alt) {
            $X[$ai] = array_map(fn ($v) => (float) $v, array_values($alt['scores']));
        }

        // (1) Normalisasi vektor
        $den = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            $sumSq = 0.0;
            for ($i = 0; $i < $m; $i++) {
                $sumSq += $X[$i][$j] * $X[$i][$j];
            }
            $den[$j] = sqrt($sumSq);
        }
        $R = [];
        for ($i = 0; $i < $m; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $R[$i][$j] = ($den[$j] != 0.0) ? ($X[$i][$j] / $den[$j]) : 0.0;
            }
        }

        // (2) Terbobot
        $Y = [];
        for ($i = 0; $i < $m; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $Y[$i][$j] = $weights[$j] * $R[$i][$j];
            }
        }

        // (4 dalam urutan solusi ideal) A+ / A-
        $Apos = array_fill(0, $n, 0.0);
        $Aneg = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            $col = array_column($Y, $j);
            if ($types[$j] === 'cost') {
                $Apos[$j] = min($col);
                $Aneg[$j] = max($col);
            } else { // benefit
                $Apos[$j] = max($col);
                $Aneg[$j] = min($col);
            }
        }

        // (3),(4) Jarak & (5) Preferensi
        $results = [];
        for ($i = 0; $i < $m; $i++) {
            $sumPos = 0.0;
            $sumNeg = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $sumPos += ($Y[$i][$j] - $Apos[$j]) ** 2;
                $sumNeg += ($Y[$i][$j] - $Aneg[$j]) ** 2;
            }
            $dPlus = sqrt($sumPos);
            $dMinus = sqrt($sumNeg);
            $denom = $dPlus + $dMinus;
            $ci = ($denom != 0.0) ? ($dMinus / $denom) : 0.0; // defensive
            $results[$i] = [
                'alternative_id' => $alternatives[$i]['id'] ?? $i,
                'name' => $alternatives[$i]['name'] ?? ('Alternatif '.($i + 1)),
                'd_plus' => $dPlus,
                'd_minus' => $dMinus,
                'ci' => $ci,
                'rank' => 0,
            ];
        }

        // Ranking C_i menurun (stable sort by ci desc)
        $ranking = $results;
        usort($ranking, function ($a, $b) {
            if ($b['ci'] === $a['ci']) {
                return 0;
            }

            return $b['ci'] <=> $a['ci'];
        });
        $rankMap = [];
        foreach ($ranking as $pos => $row) {
            $rankMap[$row['alternative_id']] = $pos + 1;
        }
        foreach ($results as $i => $row) {
            $results[$i]['rank'] = $rankMap[$row['alternative_id']] ?? 0;
        }
        foreach ($ranking as $pos => $row) {
            $ranking[$pos]['rank'] = $pos + 1;
        }

        return [
            'valid' => true,
            'errors' => [],
            'steps' => [
                'criteria' => $criteria,
                'weights' => $weights,
                'types' => $types,
                'decision_matrix_X' => $X,
                'normalized_R' => $R,
                'weighted_Y' => $Y,
                'ideal_positive_Apos' => $Apos,
                'ideal_negative_Aneg' => $Aneg,
                'denominators' => $den,
            ],
            'results' => $results,   // aligned to input order
            'ranking' => $ranking,   // sorted desc by Ci
        ];
    }

    /** Pembulatan HANYA untuk penyajian (bukan perhitungan). */
    public function roundForDisplay(array $result, int $decimals = 4): array
    {
        $fmt = function ($v) use ($decimals) {
            if (is_array($v)) {
                return array_map(fn ($x) => is_array($x) ? $x : round((float) $x, $decimals), $v);
            }

            return round((float) $v, $decimals);
        };
        foreach (($result['results'] ?? []) as $i => $r) {
            foreach (['d_plus', 'd_minus', 'ci'] as $k) {
                $result['results'][$i][$k] = round((float) $r[$k], $decimals);
            }
        }
        foreach (($result['ranking'] ?? []) as $i => $r) {
            foreach (['d_plus', 'd_minus', 'ci'] as $k) {
                $result['ranking'][$i][$k] = round((float) $r[$k], $decimals);
            }
        }

        return $result;
    }

    private function validate(array $alternatives, array $criteria): array
    {
        $errors = [];
        if (count($criteria) < 1) {
            $errors[] = 'Kriteria tidak boleh kosong.';
        }
        if (count($alternatives) < 1) {
            $errors[] = 'Alternatif/kandidat tidak boleh kosong.';
        }
        $n = count($criteria);
        $sumW = 0.0;
        foreach ($criteria as $j => $c) {
            $w = (float) ($c['weight'] ?? -1);
            $sumW += $w;
            if ($w < 0) {
                $errors[] = 'Bobot kriteria ke-'.($j + 1).' tidak valid.';
            }
            $t = strtolower($c['type'] ?? 'benefit');
            if (! in_array($t, ['benefit', 'cost'], true)) {
                $errors[] = 'Tipe kriteria ke-'.($j + 1).' harus benefit/cost.';
            }
        }
        if ($n > 0 && abs($sumW - 1.0) > 0.0001) {
            $errors[] = 'Total bobot harus = 1,00 (saat ini '.round($sumW, 6).').';
        }
        foreach ($alternatives as $i => $alt) {
            $scores = array_values($alt['scores'] ?? []);
            if (count($scores) !== $n) {
                $errors[] = 'Jumlah skor alternatif "'.($alt['name'] ?? $i).'" tidak sesuai jumlah kriteria.';

                continue;
            }
            foreach ($scores as $j => $s) {
                if (! is_numeric($s)) {
                    $errors[] = 'Skor non-numerik pada "'.($alt['name'] ?? $i).'" kriteria '.($j + 1).'.';
                }
            }
        }

        return $errors;
    }
}
