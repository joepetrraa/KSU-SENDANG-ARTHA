<?php

namespace App\Services\Dss;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use Illuminate\Support\Collection;

class FeatureBuilder
{
    /** Definisi fitur: kunci => label tampilan (urutan = urutan vektor model). */
    public const DAFTAR = [
        'dsr'           => 'Rasio angsuran terhadap penghasilan',
        'telat'         => 'Riwayat keterlambatan angsuran',
        'tenur'         => 'Lama menjadi anggota',
        'pinjaman_lalu' => 'Jumlah pinjaman sebelumnya',
        'jaminan'       => 'Ketersediaan jaminan',
        'stabil'        => 'Stabilitas pekerjaan',
    ];

    private const PEKERJAAN_TETAP = ['PNS', 'Guru', 'Karyawan Swasta'];

    /**
     * Fitur dihitung hanya dari pinjaman-pinjaman SEBELUMNYA anggota,
     * sehingga tidak ada kebocoran data dari pinjaman yang sedang dinilai.
     */
    public function build(Pinjaman $p): array
    {
        $anggota = $p->anggota;
        $riwayat = self::angsuranSebelumnya($p);

        $totalRiwayat = $riwayat->count();
        $telatRiwayat = $riwayat->filter(fn (Angsuran $a) => $a->telat())->count();

        $pinjamanLalu = Pinjaman::where('anggota_id', $p->anggota_id)
            ->where('tanggal_mulai', '<', $p->tanggal_mulai)
            ->count();

        return [
            'dsr'           => $p->angsuranBulanan() / max($anggota->penghasilan_bulanan, 1),
            'telat'         => $totalRiwayat ? $telatRiwayat / $totalRiwayat : 0.0,
            'tenur'         => max(0.0, $p->tanggal_mulai->diffInDays($anggota->tanggal_bergabung) / 365),
            'pinjaman_lalu' => (float) $pinjamanLalu,
            'jaminan'       => $p->jaminan ? 1.0 : 0.0,
            'stabil'        => in_array($anggota->pekerjaan, self::PEKERJAAN_TETAP) ? 1.0 : 0.0,
        ];
    }

    public static function angsuranSebelumnya(Pinjaman $p): Collection
    {
        $ids = Pinjaman::where('anggota_id', $p->anggota_id)
            ->where('tanggal_mulai', '<', $p->tanggal_mulai)
            ->pluck('id');

        return $ids->isEmpty() ? collect() : Angsuran::whereIn('pinjaman_id', $ids)->get();
    }

    /** Jumlah angsuran bermasalah pada pinjaman sebelumnya (dipakai kriteria SAW). */
    public static function riwayatTelat(Pinjaman $p): int
    {
        return self::angsuranSebelumnya($p)->filter(fn (Angsuran $a) => $a->telat())->count();
    }

    /** Versi siap-tampil untuk panel penjelasan di dashboard. */
    public function tampilkan(array $f): array
    {
        return [
            'Rasio angsuran / penghasilan' => round($f['dsr'] * 100) . '%',
            'Riwayat keterlambatan'        => round($f['telat'] * 100) . '% angsuran bermasalah',
            'Lama menjadi anggota'         => round($f['tenur'], 1) . ' tahun',
            'Pinjaman sebelumnya'          => (int) $f['pinjaman_lalu'] . ' kali',
            'Jaminan'                      => $f['jaminan'] ? 'Ada' : 'Tidak ada',
            'Stabilitas pekerjaan'         => $f['stabil'] ? 'Tetap' : 'Non-tetap',
        ];
    }
}
