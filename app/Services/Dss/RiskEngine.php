<?php

namespace App\Services\Dss;

use App\Models\ModelWeight;
use App\Models\Pinjaman;
use RuntimeException;

class RiskEngine
{
    private ?ModelWeight $modelTersimpan = null;

    public function __construct(private FeatureBuilder $fitur) {}

    /** Latih ulang model dari seluruh pinjaman historis (lunas & gagal). */
    public function train(): ModelWeight
    {
        $pinjaman = Pinjaman::with('anggota')->whereIn('status', ['lunas', 'gagal'])->get();

        $X = $y = [];
        foreach ($pinjaman as $p) {
            $X[] = array_values($this->fitur->build($p));
            $y[] = $p->status === 'gagal' ? 1 : 0;
        }

        if (count($X) < 10) {
            throw new RuntimeException('Data historis belum cukup (butuh >= 10 pinjaman lunas/gagal). Jalankan php artisan db:seed terlebih dahulu.');
        }

        // Standardisasi fitur (z-score) agar gradient descent stabil.
        $means = $stds = [];
        foreach (array_keys(FeatureBuilder::DAFTAR) as $i => $kunci) {
            $kolom = array_column($X, $i);
            $means[$i] = array_sum($kolom) / count($kolom);
            $varians = array_sum(array_map(fn ($v) => ($v - $means[$i]) ** 2, $kolom)) / count($kolom);
            $stds[$i] = sqrt($varians) ?: 1.0;
        }

        $Xz = array_map(
            fn ($baris) => array_map(fn ($j, $v) => ($v - $means[$j]) / $stds[$j], array_keys($baris), $baris),
            $X
        );

        $model = (new LogisticRegression())->fit($Xz, $y);

        ModelWeight::query()->delete();

        return ModelWeight::create([
            'features'   => array_keys(FeatureBuilder::DAFTAR),
            'weights'    => $model->weights,
            'means'      => $means,
            'stds'       => $stds,
            'bias'       => $model->bias,
            'accuracy'   => $model->akurasi($Xz, $y),
            'trained_at' => now(),
        ]);
    }

    public function model(): ?ModelWeight
    {
        return $this->modelTersimpan ??= ModelWeight::query()->latest('trained_at')->first();
    }

    /**
     * Prediksi probabilitas gagal bayar satu pinjaman,
     * lengkap dengan kontribusi tiap faktor agar keputusan bisa dijelaskan.
     */
    public function predict(Pinjaman $p): array
    {
        $m = $this->model();
        $fitur = $this->fitur->build($p);
        $nilai = array_values($fitur);
        $tampil = $this->fitur->tampilkan($fitur);

        if (! $m) {
            return ['probabilitas' => null, 'persen' => null, 'kategori' => 'Belum dilatih', 'faktor' => [], 'fitur' => $tampil];
        }

        $z = array_map(fn ($j, $v) => ($v - $m->means[$j]) / $m->stds[$j], array_keys($nilai), $nilai);

        $logit = $m->bias;
        $kontribusi = [];
        foreach ($m->weights as $j => $w) {
            $logit += $w * $z[$j];
            $kontribusi[FeatureBuilder::DAFTAR[$m->features[$j]]] = $w * $z[$j];
        }

        uasort($kontribusi, fn ($a, $b) => abs($b) <=> abs($a));
        $faktor = [];
        foreach (array_slice($kontribusi, 0, 3, true) as $nama => $nilaiKontribusi) {
            $faktor[] = ['nama' => $nama, 'kontribusi' => $nilaiKontribusi];
        }

        $proba = 1 / (1 + exp(-$logit));
        $kategori = $proba < 0.25 ? 'Aman' : ($proba < 0.5 ? 'Waspada' : 'Berisiko');

        return [
            'probabilitas' => $proba,
            'persen'       => round($proba * 100, 1),
            'kategori'     => $kategori,
            'faktor'       => $faktor,
            'fitur'        => $tampil,
        ];
    }
}
