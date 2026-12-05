<?php

namespace App\Services\Dss;

use App\Models\Pinjaman;

class CollectionRanker
{
    /**
     * Kriteria dan bobot metode SAW.
     *
     * Seluruh kriteria merupakan benefit:
     * semakin besar nilai, semakin tinggi
     * prioritas penagihan.
     */
    public const KRITERIA = [

        'tunggakan' => [
            'label' => 'Nilai tunggakan (Rp)',
            'bobot' => 0.30,
            'tipe'  => 'benefit',
        ],

        'hari_telat' => [
            'label' => 'Lama keterlambatan (hari)',
            'bobot' => 0.25,
            'tipe'  => 'benefit',
        ],

        'riwayat' => [
            'label' => 'Riwayat keterlambatan (kali)',
            'bobot' => 0.20,
            'tipe'  => 'benefit',
        ],

        'sisa' => [
            'label' => 'Sisa kewajiban (Rp)',
            'bobot' => 0.15,
            'tipe'  => 'benefit',
        ],

        'risiko' => [
            'label' => 'Probabilitas gagal bayar',
            'bobot' => 0.10,
            'tipe'  => 'benefit',
        ],

    ];

    public function __construct(
        private RiskEngine $risiko
    ) {}

    /**
     * Menghitung peringkat prioritas penagihan
     * menggunakan metode SAW.
     *
     * @return array<int, array>
     */
    public function rank(): array
    {
        /*
        |--------------------------------------------------------------------------
        | 1. MENENTUKAN ALTERNATIF
        |--------------------------------------------------------------------------
        |
        | Alternatif adalah pinjaman berjalan
        | dan gagal yang masih memiliki tunggakan.
        |
        | Pinjaman menunggu, ditolak, dan lunas
        | tidak dimasukkan ke prioritas penagihan.
        |
        */

        $menunggak = Pinjaman::query()
            ->with([
                'anggota',
                'angsuran',
            ])
            ->whereIn('status', [
                Pinjaman::STATUS_BERJALAN,
                Pinjaman::STATUS_GAGAL,
            ])
            ->get()
            ->filter(
                fn (Pinjaman $p) =>
                    $p->tunggakan() > 0
            )
            ->values();

        if ($menunggak->isEmpty()) {
            return [];
        }

        /*
        |--------------------------------------------------------------------------
        | 2. MEMBENTUK MATRIKS KEPUTUSAN
        |--------------------------------------------------------------------------
        |
        | C1 = Nilai tunggakan
        | C2 = Lama keterlambatan
        | C3 = Riwayat keterlambatan
        | C4 = Sisa kewajiban
        | C5 = Probabilitas gagal bayar
        |
        */

        $baris = [];

        foreach ($menunggak as $p) {

            /*
             * Mengambil probabilitas gagal bayar
             * dari regresi logistik.
             */

            $hasilPrediksi = $this->risiko
                ->predict($p);

            $probabilitas =
                $hasilPrediksi['probabilitas'] ?? null;

            $prediksiTersedia =
                is_numeric($probabilitas) &&
                is_finite((float) $probabilitas) &&
                (float) $probabilitas >= 0 &&
                (float) $probabilitas <= 1;

            /*
             * Apabila model belum tersedia,
             * nilai risiko sementara adalah 0.
             *
             * Penanda prediksi_tersedia digunakan
             * untuk membedakan nilai pengganti
             * dengan probabilitas sebenarnya.
             */

            $nilaiRisiko = $prediksiTersedia
                ? (float) $probabilitas
                : 0.0;

            /*
             * C1 - Nilai tunggakan.
             */

            $tunggakan = max(
                0.0,
                (float) $p->tunggakan()
            );

            /*
             * C2 - Lama keterlambatan.
             */

            $hariTelat = max(
                0.0,
                (float) $p->hariTelatTerlama()
            );

            /*
             * C3 - Riwayat keterlambatan.
             */

            $riwayat = max(
                0.0,
                (float) FeatureBuilder::riwayatTelat($p)
            );

            /*
             * C4 - Sisa kewajiban.
             *
             * Mencakup sisa pokok dan bunga.
             *
             * Pinjaman baru menggunakan bunga
             * flat 2% per bulan.
             *
             * Pinjaman lama tetap menggunakan
             * metode bunga sebelumnya.
             */

            $sisa = max(
                0.0,
                (float) $p->sisaPinjaman()
            );

            /*
             * Informasi kolektibilitas.
             *
             * Pinjaman gagal yang masih menunggak
             * ditampilkan sebagai COL 5.
             *
             * COL bukan kriteria tambahan SAW.
             */

            $col = $p->status === Pinjaman::STATUS_GAGAL
                ? 5
                : (int) $p->kolektibilitasOtomatis();

            $col = max(
                1,
                min(5, $col)
            );

            /*
             * Menyimpan nilai alternatif.
             */

            $baris[] = [

                'pinjaman' => $p,

                'tunggakan' => $tunggakan,

                'hari_telat' => $hariTelat,

                'riwayat' => $riwayat,

                'sisa' => $sisa,

                'risiko' => $nilaiRisiko,

                'col' => $col,

                'prediksi_tersedia' =>
                    $prediksiTersedia,

                'kategori_risiko' =>
                    $hasilPrediksi['kategori']
                    ?? 'Belum dilatih',

            ];

        }

        /*
        |--------------------------------------------------------------------------
        | 3. NORMALISASI MATRIKS KEPUTUSAN
        |--------------------------------------------------------------------------
        |
        | Seluruh kriteria adalah benefit.
        |
        | Rij = Xij / Max(Xij)
        |
        | Apabila nilai maksimum adalah 0,
        | hasil normalisasi ditetapkan 0.
        |
        */

        $normal = [];

        foreach (self::KRITERIA as $k => $kriteria) {

            $maks = max(
                array_column($baris, $k)
            );

            foreach ($baris as $i => $b) {

                $normal[$i][$k] = $maks > 0
                    ? (float) $b[$k] / $maks
                    : 0.0;

            }

        }

        /*
        |--------------------------------------------------------------------------
        | 4. MENGHITUNG NILAI PREFERENSI
        |--------------------------------------------------------------------------
        |
        | Vi = SUM(Wj x Rij)
        |
        | V = 0.30 R1
        |   + 0.25 R2
        |   + 0.20 R3
        |   + 0.15 R4
        |   + 0.10 R5
        |
        */

        foreach ($baris as $i => &$b) {

            /*
             * Nilai mentah untuk tabel
             * matriks keputusan.
             */

            $b['nilai'] = array_intersect_key(
                $b,
                self::KRITERIA
            );

            /*
             * Nilai normalisasi untuk
             * tabel perhitungan SAW.
             */

            $b['normal'] = $normal[$i];

            $skor = 0.0;

            $terbobot = [];

            foreach (
                self::KRITERIA as $k => $kriteria
            ) {

                $nilaiTerbobot =
                    $kriteria['bobot'] *
                    $normal[$i][$k];

                $terbobot[$k] = $nilaiTerbobot;

                $skor += $nilaiTerbobot;

            }

            /*
             * Menyimpan rincian nilai terbobot.
             */

            $b['terbobot'] = $terbobot;

            /*
             * Skor asli digunakan untuk
             * pengurutan peringkat.
             */

            $b['skor_asli'] = max(
                0.0,
                min(1.0, $skor)
            );

            /*
             * Skor tampilan dibulatkan
             * menjadi empat angka desimal.
             */

            $b['skor'] = round(
                $b['skor_asli'],
                4
            );

        }

        unset($b);

        /*
        |--------------------------------------------------------------------------
        | 5. MENGURUTKAN PERINGKAT
        |--------------------------------------------------------------------------
        |
        | Skor terbesar menjadi prioritas utama.
        |
        | Apabila skor sama, urutan ditentukan
        | berdasarkan:
        |
        | 1. Nilai tunggakan terbesar.
        | 2. Hari keterlambatan terlama.
        | 3. Kode pinjaman.
        |
        */

        usort(
            $baris,
            function ($a, $b) {

                $bandingSkor =
                    $b['skor_asli']
                    <=>
                    $a['skor_asli'];

                if ($bandingSkor !== 0) {
                    return $bandingSkor;
                }

                $bandingTunggakan =
                    $b['tunggakan']
                    <=>
                    $a['tunggakan'];

                if ($bandingTunggakan !== 0) {
                    return $bandingTunggakan;
                }

                $bandingHari =
                    $b['hari_telat']
                    <=>
                    $a['hari_telat'];

                if ($bandingHari !== 0) {
                    return $bandingHari;
                }

                return strcmp(
                    (string) $a['pinjaman']->kode_pinjaman,
                    (string) $b['pinjaman']->kode_pinjaman
                );

            }
        );

        /*
        |--------------------------------------------------------------------------
        | 6. MENENTUKAN PERINGKAT DAN REKOMENDASI
        |--------------------------------------------------------------------------
        */

        foreach ($baris as $i => &$b) {

            $b['peringkat'] = $i + 1;

            $b['rekomendasi'] = $this->rekomendasi(
                $b['skor_asli']
            );

        }

        unset($b);

        return $baris;
    }

    /**
     * Menentukan rekomendasi tindakan penagihan
     * berdasarkan nilai preferensi SAW.
     */
    public function rekomendasi(float $skor): string
    {
        return match (true) {

            $skor >= 0.70 =>
                'Kunjungan langsung & penjadwalan ulang',

            $skor >= 0.45 =>
                'Telepon & kunjungan ringan',

            $skor >= 0.20 =>
                'Pengingat WhatsApp / SMS',

            default =>
                'Surat peringatan',

        };
    }
}