<?php

namespace App\Services;

use Illuminate\Support\Collection;

class VikorService
{
    /**
     * @param Collection $kriterias (id, kode, nama, tipe, bobot)
     * @param Collection $alternatifs (id, nik, nama, alamat)
     * @param array $matrix [$alternatifId][$kriteriaId] = float
     * @param float $v bobot strategi (default 0.5)
     */
    public function hitung(Collection $kriterias, Collection $alternatifs, array $matrix, float $v = 0.5): array
    {
        if ($kriterias->isEmpty() || $alternatifs->isEmpty()) {
            return [
                'normalisasi_bobot' => [],
                'f_star' => [],
                'f_minus' => [],
                'rows' => collect(),
                's_star' => 0,
                's_minus' => 0,
                'r_star' => 0,
                'r_minus' => 0,
                'q_star' => 0,
                'q_minus' => 0,
                'v' => $v,
            ];
        }

        $totalBobot = (float) $kriterias->sum('bobot');
        $totalBobot = $totalBobot > 0 ? $totalBobot : 1.0;

        $weights = [];
        $fStar = [];
        $fMinus = [];

        foreach ($kriterias as $k) {
            $weights[$k->id] = (float) $k->bobot / $totalBobot;

            $values = [];
            foreach ($alternatifs as $alt) {
                $values[] = (float) ($matrix[$alt->id][$k->id] ?? 0);
            }

            if ($k->tipe === 'cost') {
                $fStar[$k->id] = min($values);
                $fMinus[$k->id] = max($values);
            } else {
                $fStar[$k->id] = max($values);
                $fMinus[$k->id] = min($values);
            }
        }

        $rows = collect();

        foreach ($alternatifs as $alt) {
            $s = 0.0;
            $r = 0.0;
            $details = [];

            foreach ($kriterias as $k) {
                $xij = (float) ($matrix[$alt->id][$k->id] ?? 0);
                $denom = $fStar[$k->id] - $fMinus[$k->id];

                $norm = abs($denom) < 1e-9
                    ? 0.0
                    : ($fStar[$k->id] - $xij) / $denom;

                $weightedNorm = $weights[$k->id] * $norm;
                $s += $weightedNorm;
                $r = max($r, $weightedNorm);

                $details[$k->id] = [
                    'x' => $xij,
                    'norm' => $norm,
                    'weighted' => $weightedNorm,
                ];
            }

            $rows->push([
                'alternatif' => $alt,
                'details' => $details,
                'S' => $s,
                'R' => $r,
                'Q' => 0.0,
                'rank' => 0,
            ]);
        }

        $sStar = (float) $rows->min('S');
        $sMinus = (float) $rows->max('S');
        $rStar = (float) $rows->min('R');
        $rMinus = (float) $rows->max('R');

        $sDenom = $sMinus - $sStar;
        $rDenom = $rMinus - $rStar;

        $rows = $rows->map(function ($row) use ($sStar, $sDenom, $rStar, $rDenom, $v) {
            $termS = abs($sDenom) < 1e-9 ? 0.0 : ($row['S'] - $sStar) / $sDenom;
            $termR = abs($rDenom) < 1e-9 ? 0.0 : ($row['R'] - $rStar) / $rDenom;

            $row['Q'] = ($v * $termS) + ((1.0 - $v) * $termR);
            return $row;
        })->sortBy('Q')->values();

        $rows = $rows->map(function ($row, $idx) {
            $row['rank'] = $idx + 1;
            return $row;
        });

        return [
            'normalisasi_bobot' => $weights,
            'f_star' => $fStar,
            'f_minus' => $fMinus,
            'rows' => $rows,
            's_star' => $sStar,
            's_minus' => $sMinus,
            'r_star' => $rStar,
            'r_minus' => $rMinus,
            'q_star' => (float) $rows->min('Q'),
            'q_minus' => (float) $rows->max('Q'),
            'v' => $v,
        ];
    }
}