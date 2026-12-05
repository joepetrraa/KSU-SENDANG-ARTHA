<?php

namespace App\Services\Dss;

use App\Models\ModelWeight;
use App\Models\Pinjaman;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RiskEngine
{
    private ?ModelWeight $modelTersimpan = null;

    public function __construct(
        private FeatureBuilder $fitur
    ) {}

    /**
     * Melatih ulang model regresi logistik
     * menggunakan data pinjaman historis.
     *
     * Label:
     * 0 = Lunas
     * 1 = Gagal
     */
    public function train(): ModelWeight
    {
        $pinjaman = Pinjaman::query()
            ->with('anggota')
            ->whereIn('status', [
                'lunas',
                'gagal',
            ])
            ->whereNotNull('tanggal_mulai')
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Validasi data historis
        |--------------------------------------------------------------------------
        */

        if ($pinjaman->count() < 10) {

            throw new RuntimeException(
                'Data historis belum cukup. ' .
                'Dibutuhkan minimal 10 pinjaman ' .
                'berstatus lunas atau gagal.'
            );

        }

        $jumlahLunas = $pinjaman
            ->where('status', 'lunas')
            ->count();

        $jumlahGagal = $pinjaman
            ->where('status', 'gagal')
            ->count();

        if ($jumlahLunas === 0 || $jumlahGagal === 0) {

            throw new RuntimeException(
                'Data pelatihan harus memiliki ' .
                'pinjaman berstatus lunas dan gagal.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Ekstraksi fitur dan label
        |--------------------------------------------------------------------------
        */

        $X = [];
        $y = [];

        $daftarFitur = array_keys(
            FeatureBuilder::DAFTAR
        );

        foreach ($pinjaman as $p) {

            $fitur = $this->fitur->build($p);

            $baris = [];

            foreach ($daftarFitur as $kunci) {

                if (
                    !array_key_exists($kunci, $fitur) ||
                    !is_numeric($fitur[$kunci])
                ) {

                    throw new RuntimeException(
                        'Fitur ' . $kunci .
                        ' tidak valid pada pinjaman ' .
                        $p->kode_pinjaman
                    );

                }

                $nilai = (float) $fitur[$kunci];

                if (!is_finite($nilai)) {

                    throw new RuntimeException(
                        'Nilai fitur tidak valid pada pinjaman ' .
                        $p->kode_pinjaman
                    );

                }

                $baris[] = $nilai;

            }

            $X[] = $baris;

            $y[] = $p->status === 'gagal'
                ? 1
                : 0;

        }

        /*
        |--------------------------------------------------------------------------
        | Standardisasi Z-score
        |--------------------------------------------------------------------------
        |
        | Z = (X - mean) / standar deviasi
        |
        */

        $means = [];
        $stds = [];

        foreach ($daftarFitur as $i => $kunci) {

            $kolom = array_column($X, $i);

            $means[$i] =
                array_sum($kolom) /
                count($kolom);

            $varians = array_sum(
                array_map(
                    fn ($v) =>
                        ($v - $means[$i]) ** 2,
                    $kolom
                )
            ) / count($kolom);

            $standarDeviasi = sqrt(
                max(0.0, $varians)
            );

            $stds[$i] = $standarDeviasi > 0.00000001
                ? $standarDeviasi
                : 1.0;

        }

        /*
        |--------------------------------------------------------------------------
        | Transformasi seluruh data training
        |--------------------------------------------------------------------------
        */

        $Xz = [];

        foreach ($X as $baris) {

            $barisZ = [];

            foreach ($baris as $j => $nilai) {

                $barisZ[] =
                    ($nilai - $means[$j]) /
                    $stds[$j];

            }

            $Xz[] = $barisZ;

        }

        /*
        |--------------------------------------------------------------------------
        | Pelatihan regresi logistik
        |--------------------------------------------------------------------------
        */

        $model = (new LogisticRegression())
            ->fit($Xz, $y);

        $weights = array_values(
            $model->weights
        );

        $bias = (float) $model->bias;

        /*
        |--------------------------------------------------------------------------
        | Validasi hasil pelatihan
        |--------------------------------------------------------------------------
        */

        if (
            count($weights) !== count($daftarFitur) ||
            !is_finite($bias)
        ) {

            throw new RuntimeException(
                'Hasil pelatihan model tidak valid.'
            );

        }

        foreach ($weights as $weight) {

            if (
                !is_numeric($weight) ||
                !is_finite((float) $weight)
            ) {

                throw new RuntimeException(
                    'Bobot model regresi logistik tidak valid.'
                );

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Menghitung akurasi training
        |--------------------------------------------------------------------------
        |
        | Akurasi ini dihitung dari data pelatihan,
        | bukan data pengujian independen.
        |
        */

        $accuracy = $model->akurasi(
            $Xz,
            $y
        );

        if (
            !is_numeric($accuracy) ||
            !is_finite((float) $accuracy)
        ) {

            throw new RuntimeException(
                'Nilai akurasi model tidak valid.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Menyimpan model
        |--------------------------------------------------------------------------
        |
        | Database transaction digunakan agar
        | model lama tidak hilang apabila
        | penyimpanan model baru mengalami error.
        |
        */

        $modelBaru = DB::transaction(
            function () use (
                $daftarFitur,
                $weights,
                $means,
                $stds,
                $bias,
                $accuracy
            ) {

                ModelWeight::query()->delete();

                return ModelWeight::create([
                    'features'   => $daftarFitur,
                    'weights'    => $weights,
                    'means'      => $means,
                    'stds'       => $stds,
                    'bias'       => $bias,
                    'accuracy'   => $accuracy,
                    'trained_at' => now(),
                ]);

            }
        );

        /*
        |--------------------------------------------------------------------------
        | Memperbarui cache model
        |--------------------------------------------------------------------------
        */

        $this->modelTersimpan = $modelBaru;

        return $modelBaru;
    }

    /**
     * Mengambil model regresi logistik
     * terbaru dari database.
     */
    public function model(): ?ModelWeight
    {
        if ($this->modelTersimpan !== null) {

            return $this->modelTersimpan;

        }

        $this->modelTersimpan = ModelWeight::query()
            ->latest('trained_at')
            ->first();

        return $this->modelTersimpan;
    }

    /**
     * Memeriksa kesesuaian model tersimpan
     * dengan daftar fitur yang digunakan.
     */
    private function modelValid(
        ModelWeight $model
    ): bool {
        $daftarFitur = array_keys(
            FeatureBuilder::DAFTAR
        );

        $jumlahFitur = count(
            $daftarFitur
        );

        if (
            !is_array($model->features) ||
            !is_array($model->weights) ||
            !is_array($model->means) ||
            !is_array($model->stds)
        ) {

            return false;

        }

        if (
            array_values($model->features) !== $daftarFitur
        ) {

            return false;

        }

        if (
            count($model->weights) !== $jumlahFitur ||
            count($model->means) !== $jumlahFitur ||
            count($model->stds) !== $jumlahFitur
        ) {

            return false;

        }

        if (
            !is_numeric($model->bias) ||
            !is_finite((float) $model->bias)
        ) {

            return false;

        }

        for ($i = 0; $i < $jumlahFitur; $i++) {

            if (
                !isset(
                    $model->weights[$i],
                    $model->means[$i],
                    $model->stds[$i]
                )
            ) {

                return false;

            }

            if (
                !is_numeric($model->weights[$i]) ||
                !is_numeric($model->means[$i]) ||
                !is_numeric($model->stds[$i])
            ) {

                return false;

            }

            if (
                !is_finite((float) $model->weights[$i]) ||
                !is_finite((float) $model->means[$i]) ||
                !is_finite((float) $model->stds[$i]) ||
                (float) $model->stds[$i] <= 0
            ) {

                return false;

            }

        }

        return true;
    }

    /**
     * Fungsi sigmoid yang stabil secara numerik.
     *
     * Mengubah nilai logit menjadi probabilitas
     * antara 0 sampai 1.
     */
    private function sigmoid(float $logit): float
    {
        if ($logit >= 0) {

            return 1.0 / (
                1.0 + exp(-$logit)
            );

        }

        $exp = exp($logit);

        return $exp / (
            1.0 + $exp
        );
    }

    /**
     * Menentukan kategori risiko kredit.
     */
    private function kategoriRisiko(
        float $probabilitas
    ): string {
        if ($probabilitas < 0.25) {

            return 'Aman';

        }

        if ($probabilitas < 0.50) {

            return 'Waspada';

        }

        return 'Berisiko';
    }

    /**
     * Hasil prediksi ketika model belum tersedia
     * atau model perlu diperiksa kembali.
     */
    private function hasilTanpaPrediksi(
        array $tampil,
        string $kategori = 'Belum dilatih'
    ): array {
        return [
            'probabilitas' => null,
            'persen'       => null,
            'kategori'     => $kategori,
            'faktor'       => [],
            'fitur'        => $tampil,
        ];
    }

    /**
     * Prediksi probabilitas gagal bayar.
     *
     * Menggunakan enam fitur:
     *
     * X1 = Rasio angsuran terhadap penghasilan
     * X2 = Riwayat keterlambatan angsuran
     * X3 = Lama menjadi anggota
     * X4 = Jumlah pinjaman sebelumnya
     * X5 = Ketersediaan jaminan
     * X6 = Stabilitas pekerjaan
     */
    public function predict(Pinjaman $p): array
    {
        /*
        |--------------------------------------------------------------------------
        | Mengambil model dan fitur pinjaman
        |--------------------------------------------------------------------------
        */

        $m = $this->model();

        $fitur = $this->fitur->build($p);

        $tampil = $this->fitur->tampilkan(
            $fitur
        );

        /*
        |--------------------------------------------------------------------------
        | Memeriksa ketersediaan model
        |--------------------------------------------------------------------------
        */

        if (!$m) {

            return $this->hasilTanpaPrediksi(
                $tampil
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validasi model tersimpan
        |--------------------------------------------------------------------------
        */

        if (!$this->modelValid($m)) {

            return $this->hasilTanpaPrediksi(
                $tampil,
                'Perlu dilatih ulang'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Menyusun nilai fitur sesuai urutan model
        |--------------------------------------------------------------------------
        */

        $nilai = [];

        foreach ($m->features as $kunci) {

            if (
                !array_key_exists($kunci, $fitur) ||
                !is_numeric($fitur[$kunci]) ||
                !is_finite((float) $fitur[$kunci])
            ) {

                return $this->hasilTanpaPrediksi(
                    $tampil,
                    'Data tidak valid'
                );

            }

            $nilai[] = (float) $fitur[$kunci];

        }

        /*
        |--------------------------------------------------------------------------
        | Standardisasi Z-score
        |--------------------------------------------------------------------------
        */

        $z = [];

        foreach ($nilai as $j => $v) {

            $z[$j] =
                ($v - (float) $m->means[$j]) /
                (float) $m->stds[$j];

        }

        /*
        |--------------------------------------------------------------------------
        | Menghitung nilai logit
        |--------------------------------------------------------------------------
        |
        | Logit = bias + W1Z1 + W2Z2 + ... + W6Z6
        |
        */

        $logit = (float) $m->bias;

        $kontribusi = [];

        foreach ($m->weights as $j => $w) {

            $nilaiKontribusi =
                (float) $w * $z[$j];

            $logit += $nilaiKontribusi;

            $kunciFitur = $m->features[$j];

            $namaFitur = FeatureBuilder::DAFTAR[
                $kunciFitur
            ];

            $kontribusi[$namaFitur] =
                $nilaiKontribusi;

        }

        if (!is_finite($logit)) {

            return $this->hasilTanpaPrediksi(
                $tampil,
                'Data tidak valid'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Mengurutkan kontribusi faktor risiko
        |--------------------------------------------------------------------------
        */

        uasort(
            $kontribusi,
            fn ($a, $b) =>
                abs($b) <=> abs($a)
        );

        /*
        |--------------------------------------------------------------------------
        | Mengambil tiga faktor paling berpengaruh
        |--------------------------------------------------------------------------
        */

        $faktor = [];

        foreach (
            array_slice(
                $kontribusi,
                0,
                3,
                true
            ) as $nama => $nilaiKontribusi
        ) {

            $faktor[] = [
                'nama' => $nama,
                'kontribusi' => $nilaiKontribusi,
            ];

        }

        /*
        |--------------------------------------------------------------------------
        | Menghitung probabilitas gagal bayar
        |--------------------------------------------------------------------------
        */

        $proba = $this->sigmoid(
            $logit
        );

        /*
        |--------------------------------------------------------------------------
        | Menentukan kategori risiko
        |--------------------------------------------------------------------------
        */

        $kategori = $this->kategoriRisiko(
            $proba
        );

        /*
        |--------------------------------------------------------------------------
        | Mengembalikan hasil prediksi
        |--------------------------------------------------------------------------
        */

        return [
            'probabilitas' => $proba,

            'persen' => round(
                $proba * 100,
                1
            ),

            'kategori' => $kategori,

            'faktor' => $faktor,

            'fitur' => $tampil,
        ];
    }
}