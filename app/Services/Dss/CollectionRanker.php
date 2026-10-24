<?php

namespace App\Services\Dss;

use App\Models\Pinjaman;

class CollectionRanker
{
    /** Kriteria SAW: kunci => [label, bobot, tipe]. Semua benefit: nilai besar = prioritas tinggi. */
    public const KRITERIA = [
        'tunggakan'  => ['label' => 'Nilai tunggakan (Rp)',         'bobot' => 0.30, 'tipe' => 'benefit'],
        'hari_telat' => ['label' => 'Lama keterlambatan (hari)',     'bobot' => 0.25, 'tipe' => 'benefit'],
        'riwayat'    => ['label' => 'Riwayat keterlambatan (kali)',  'bobot' => 0.20, 'tipe' => 'benefit'],
        'sisa'       => ['label' => 'Sisa kewajiban (Rp)',           'bobot' => 0.15, 'tipe' => 'benefit'],
        'risiko'     => ['label' => 'Probabilitas gagal bayar',      'bobot' => 0.10, 'tipe' => 'benefit'],
    ];

    public function __construct(private RiskEngine $risiko) {}

        /** @return array<int, array> peringkat pinjaman berjalan yang menunggak. */
    public function rank(): array
    {
        $menunggak = Pinjaman::with('anggota', 'angsuran')
            ->where('status', 'berjalan')
            ->get()
            ->filter(fn (Pinjaman $p) => $p->tunggakan() > 0)
            ->values();

        if ($menunggak->isEmpty()) {
            return [];
        }

        // Nilai mentah tiap kriteria untuk setiap pinjaman menunggak.
        $baris = $menunggak->map(fn (Pinjaman $p) => [
            'pinjaman'   => $p,
            'tunggakan'  => (float) $p->tunggakan(),
            'hari_telat' => (float) $p->hariTelatTerlama(),
            'riwayat'    => (float) FeatureBuilder::riwayatTelat($p),
            'sisa'       => $p->sisaPinjaman(),
            'risiko'     => (float) ($this->risiko->predict($p)['probabilitas'] ?? 0),
        ])->all();

        // Normalisasi SAW untuk kriteria benefit: x / maks(x).
        $normal = [];
        foreach (array_keys(self::KRITERIA) as $k) {
            $maks = max(array_column($baris, $k));
            foreach ($baris as $i => $b) {
                $normal[$i][$k] = $maks > 0 ? $b[$k] / $maks : 0.0;
            }
        }

        foreach ($baris as $i => &$b) {
            // Nilai mentah: hanya kriteria yang terdaftar di KRITERIA.
            $b['nilai']  = array_intersect_key($b, self::KRITERIA);
            // Nilai ternormalisasi: dibutuhkan tabel rincian perhitungan di view.
            $b['normal'] = $normal[$i];

            $b['skor'] = round(array_sum(array_map(
                fn ($k, $n) => self::KRITERIA[$k]['bobot'] * $n,
                array_keys($normal[$i]),
                $normal[$i]
            )), 4);
        }
        unset($b);

        usort($baris, fn ($a, $b) => $b['skor'] <=> $a['skor']);

        return array_map(function ($b, $i) {
            $b['peringkat']   = $i + 1;
            $b['rekomendasi'] = $this->rekomendasi($b['skor']);

            return $b;
        }, $baris, array_keys($baris));
    }

    public function rekomendasi(float $skor): string
    {
        return match (true) {
            $skor >= 0.70 => 'Kunjungan langsung & penjadwalan ulang',
            $skor >= 0.45 => 'Telepon & kunjungan ringan',
            $skor >= 0.20 => 'Pengingat WhatsApp / SMS',
            default       => 'Surat peringatan',
        };
    }
}
