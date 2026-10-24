<?php

namespace App\Services\Dss;

/**
 * Regresi logistik biner yang dilatih dengan batch gradient descent.
 * Sengaja ditulis murni dengan PHP: seluruh alurnya transparan,
 * dapat dijelaskan saat sidang, dan tidak butuh ekstensi ML apa pun.
 */
class LogisticRegression
{
    public array $weights = [];
    public float $bias = 0.0;

    public function __construct(
        private float $learningRate = 0.15,
        private int $epochs = 5000,
    ) {}

    public function fit(array $X, array $y): static
    {
        $n = count($X);
        $m = count($X[0]);
        $this->weights = array_fill(0, $m, 0.0);
        $this->bias = 0.0;

        for ($e = 0; $e < $this->epochs; $e++) {
            $gradienW = array_fill(0, $m, 0.0);
            $gradienB = 0.0;

            for ($i = 0; $i < $n; $i++) {
                $selisih = $this->probabilitas($X[$i]) - $y[$i];
                for ($j = 0; $j < $m; $j++) {
                    $gradienW[$j] += $selisih * $X[$i][$j];
                }
                $gradienB += $selisih;
            }

            for ($j = 0; $j < $m; $j++) {
                $this->weights[$j] -= $this->learningRate * $gradienW[$j] / $n;
            }
            $this->bias -= $this->learningRate * $gradienB / $n;
        }

        return $this;
    }

    public function probabilitas(array $x): float
    {
        $z = $this->bias;
        foreach ($this->weights as $j => $w) {
            $z += $w * $x[$j];
        }

        return 1 / (1 + exp(-$z));
    }

    public function akurasi(array $X, array $y): float
    {
        if (! count($y)) {
            return 0.0;
        }

        $benar = 0;
        foreach ($X as $i => $x) {
            if ((int) ($this->probabilitas($x) >= 0.5) === (int) $y[$i]) {
                $benar++;
            }
        }

        return $benar / count($y);
    }
}
