<?php

namespace App\Services\Dss;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

class FeatureBuilder
{
    /**
     * Definisi fitur regresi logistik.
     *
     * Urutan fitur harus tetap sama dengan
     * urutan vektor pada model regresi logistik.
     */
    public const DAFTAR = [
        'dsr'           => 'Rasio angsuran terhadap penghasilan',
        'telat'         => 'Riwayat keterlambatan angsuran',
        'tenur'         => 'Lama menjadi anggota',
        'pinjaman_lalu' => 'Jumlah pinjaman sebelumnya',
        'jaminan'       => 'Ketersediaan jaminan',
        'stabil'        => 'Stabilitas pekerjaan',
    ];

    /**
     * Daftar pekerjaan yang dikategorikan tetap.
     */
    private const PEKERJAAN_TETAP = [
        'PNS',
        'Guru',
        'Karyawan Swasta',
    ];

    /**
     * Menentukan tanggal acuan penilaian risiko.
     *
     * Pinjaman yang sudah disetujui menggunakan
     * tanggal mulai pinjaman.
     *
     * Pengajuan yang masih menunggu menggunakan
     * tanggal pengajuan.
     */
    private static function tanggalAcuan(
        Pinjaman $p
    ): Carbon {
        if ($p->tanggal_mulai) {
            return Carbon::parse(
                $p->tanggal_mulai
            )->startOfDay();
        }

        if ($p->created_at) {
            return Carbon::parse(
                $p->created_at
            )->startOfDay();
        }

        return now()->startOfDay();
    }

    /**
     * Mengambil ID pinjaman sebelumnya.
     *
     * Hanya pinjaman yang telah disetujui
     * dan dimulai sebelum tanggal acuan.
     */
    private static function idPinjamanSebelumnya(
        Pinjaman $p
    ): Collection {
        $tanggalAcuan = self::tanggalAcuan($p);

        $query = Pinjaman::query()
            ->where('anggota_id', $p->anggota_id)
            ->whereNotNull('tanggal_mulai')
            ->where(
                'tanggal_mulai',
                '<',
                $tanggalAcuan->toDateString()
            );

        if ($p->getKey() !== null) {
            $query->where(
                'id',
                '!=',
                $p->getKey()
            );
        }

        return $query->pluck('id');
    }

    /**
     * Menghitung enam fitur regresi logistik.
     */
    public function build(Pinjaman $p): array
    {
        $anggota = $p->anggota;

        if (!$anggota) {
            throw new RuntimeException(
                'Data anggota untuk pinjaman ini tidak ditemukan.'
            );
        }

        $tanggalAcuan = self::tanggalAcuan($p);

        /*
        |--------------------------------------------------------------------------
        | X1 - Debt Service Ratio (DSR)
        |--------------------------------------------------------------------------
        |
        | DSR = Angsuran bulanan / Penghasilan bulanan
        |
        | Angsuran bulanan diambil dari model Pinjaman.
        |
        | Pinjaman baru:
        | Pokok / tenor + bunga flat 2% per bulan.
        |
        | Pinjaman lama:
        | Tetap menggunakan metode bunga sebelumnya.
        |
        */

        $penghasilan = max(
            (float) ($anggota->penghasilan_bulanan ?? 0),
            1.0
        );

        $angsuranBulanan = max(
            0.0,
            (float) $p->angsuranBulanan()
        );

        $dsr = $angsuranBulanan / $penghasilan;

        /*
        |--------------------------------------------------------------------------
        | X2 - Riwayat keterlambatan angsuran
        |--------------------------------------------------------------------------
        */

        $riwayat = self::angsuranSebelumnya($p);

        $totalRiwayat = $riwayat->count();

        $telatRiwayat = $riwayat
            ->filter(
                fn (Angsuran $a) =>
                    self::terlambatPadaTanggal(
                        $a,
                        $tanggalAcuan
                    )
            )
            ->count();

        $rasioTelat = $totalRiwayat > 0
            ? $telatRiwayat / $totalRiwayat
            : 0.0;

        /*
        |--------------------------------------------------------------------------
        | X3 - Lama menjadi anggota
        |--------------------------------------------------------------------------
        */

        $lamaAnggota = 0.0;

        if ($anggota->tanggal_bergabung) {

            $tanggalBergabung = Carbon::parse(
                $anggota->tanggal_bergabung
            )->startOfDay();

            if ($tanggalBergabung->lte($tanggalAcuan)) {

                $lamaAnggota = max(
                    0.0,
                    (float) $tanggalBergabung->diffInDays(
                        $tanggalAcuan
                    ) / 365
                );

            }

        }

        /*
        |--------------------------------------------------------------------------
        | X4 - Jumlah pinjaman sebelumnya
        |--------------------------------------------------------------------------
        */

        $pinjamanLalu = self::idPinjamanSebelumnya(
            $p
        )->count();

        /*
        |--------------------------------------------------------------------------
        | X5 - Ketersediaan jaminan
        |--------------------------------------------------------------------------
        */

        $jaminan = $p->jaminan
            ? 1.0
            : 0.0;

        /*
        |--------------------------------------------------------------------------
        | X6 - Stabilitas pekerjaan
        |--------------------------------------------------------------------------
        */

        $stabilitasPekerjaan = in_array(
            $anggota->pekerjaan,
            self::PEKERJAAN_TETAP,
            true
        ) ? 1.0 : 0.0;

        /*
        |--------------------------------------------------------------------------
        | Hasil fitur regresi logistik
        |--------------------------------------------------------------------------
        |
        | Jangan mengubah urutan fitur ini tanpa
        | menyesuaikan model regresi logistik.
        |
        */

        return [
            'dsr'           => (float) $dsr,
            'telat'         => (float) $rasioTelat,
            'tenur'         => (float) $lamaAnggota,
            'pinjaman_lalu' => (float) $pinjamanLalu,
            'jaminan'       => (float) $jaminan,
            'stabil'        => (float) $stabilitasPekerjaan,
        ];
    }

    /**
     * Mengambil riwayat angsuran sebelumnya.
     *
     * Hanya angsuran yang sudah melewati
     * jatuh tempo sebelum tanggal penilaian.
     */
    public static function angsuranSebelumnya(
        Pinjaman $p
    ): Collection {
        $ids = self::idPinjamanSebelumnya($p);

        if ($ids->isEmpty()) {
            return collect();
        }

        $tanggalAcuan = self::tanggalAcuan($p);

        return Angsuran::query()
            ->whereIn('pinjaman_id', $ids)
            ->whereNotNull('jatuh_tempo')
            ->where(
                'jatuh_tempo',
                '<',
                $tanggalAcuan->toDateString()
            )
            ->orderBy('jatuh_tempo')
            ->get();
    }

    /**
     * Menentukan apakah angsuran mengalami
     * keterlambatan berdasarkan tanggal acuan.
     *
     * Pembayaran setelah tanggal acuan tidak
     * dianggap sudah terjadi pada saat penilaian.
     */
    private static function terlambatPadaTanggal(
        Angsuran $a,
        Carbon $tanggalAcuan
    ): bool {
        if (!$a->jatuh_tempo) {
            return false;
        }

        $jatuhTempo = Carbon::parse(
            $a->jatuh_tempo
        )->startOfDay();

        $tanggalAcuan = $tanggalAcuan
            ->copy()
            ->startOfDay();

        // Belum melewati jatuh tempo.

        if ($jatuhTempo->gte($tanggalAcuan)) {
            return false;
        }

        $jumlahTagihan = (float) $a->jumlah_tagihan;

        $jumlahBayar = (float) $a->jumlah_bayar;

        // Tidak ada tanggal pembayaran.

        if (!$a->tanggal_bayar) {
            return true;
        }

        $tanggalBayar = Carbon::parse(
            $a->tanggal_bayar
        )->startOfDay();

        // Pembayaran terjadi setelah tanggal penilaian.

        if ($tanggalBayar->gt($tanggalAcuan)) {
            return true;
        }

        // Pembayaran belum melunasi seluruh tagihan.

        if ($jumlahBayar < $jumlahTagihan) {
            return true;
        }

        // Pembayaran lunas setelah jatuh tempo.

        return $tanggalBayar->gt($jatuhTempo);
    }

    /**
     * Jumlah angsuran bermasalah sebelumnya.
     *
     * Digunakan juga sebagai kriteria SAW.
     */
    public static function riwayatTelat(
        Pinjaman $p
    ): int {
        $tanggalAcuan = self::tanggalAcuan($p);

        return self::angsuranSebelumnya($p)
            ->filter(
                fn (Angsuran $a) =>
                    self::terlambatPadaTanggal(
                        $a,
                        $tanggalAcuan
                    )
            )
            ->count();
    }

    /**
     * Mengubah fitur menjadi informasi
     * yang mudah dipahami oleh Admin.
     */
    public function tampilkan(array $f): array
    {
        return [
            'Rasio angsuran / penghasilan' =>
                round($f['dsr'] * 100) . '%',

            'Riwayat keterlambatan' =>
                round($f['telat'] * 100) .
                '% angsuran bermasalah',

            'Lama menjadi anggota' =>
                round($f['tenur'], 1) . ' tahun',

            'Pinjaman sebelumnya' =>
                (int) $f['pinjaman_lalu'] . ' kali',

            'Jaminan' =>
                $f['jaminan'] ? 'Ada' : 'Tidak ada',

            'Stabilitas pekerjaan' =>
                $f['stabil'] ? 'Tetap' : 'Non-tetap',
        ];
    }
}