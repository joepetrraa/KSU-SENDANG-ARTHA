<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Services\Dss\CollectionRanker;
use App\Services\Dss\RiskEngine;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private RiskEngine $risiko,
        private CollectionRanker $ranker
    ) {}

    /**
     * Dashboard utama Admin.
     */
    public function index()
    {
        $hariIni = now()->startOfDay();

        /*
        |--------------------------------------------------------------------------
        | DATA PORTOFOLIO PINJAMAN
        |--------------------------------------------------------------------------
        |
        | Pinjaman berjalan dan gagal digunakan
        | untuk menghitung eksposur kredit.
        |
        | Pinjaman menunggu, ditolak, dan lunas
        | tidak dimasukkan ke portofolio aktif.
        |
        */

        $portofolio = Pinjaman::query()
            ->with([
                'anggota',
                'angsuran',
            ])
            ->whereIn('status', [
                Pinjaman::STATUS_BERJALAN,
                Pinjaman::STATUS_GAGAL,
            ])
            ->get();

        /*
        |--------------------------------------------------------------------------
        | PINJAMAN BERJALAN
        |--------------------------------------------------------------------------
        */

        $berjalan = $portofolio
            ->where(
                'status',
                Pinjaman::STATUS_BERJALAN
            )
            ->values();

        /*
        |--------------------------------------------------------------------------
        | PINJAMAN GAGAL
        |--------------------------------------------------------------------------
        */

        $gagal = $portofolio
            ->where(
                'status',
                Pinjaman::STATUS_GAGAL
            )
            ->values();

        /*
        |--------------------------------------------------------------------------
        | DISTRIBUSI PREDIKSI RISIKO
        |--------------------------------------------------------------------------
        |
        | Prediksi dilakukan terhadap pinjaman
        | yang masih berstatus berjalan.
        |
        | Pinjaman gagal tidak diprediksi ulang
        | karena hasil akhirnya sudah diketahui.
        |
        */

        $distribusi = [
            'Aman' => 0,
            'Waspada' => 0,
            'Berisiko' => 0,
        ];

        $jumlahBelumDiprediksi = 0;

        foreach ($berjalan as $p) {

            $hasilPrediksi = $this->risiko
                ->predict($p);

            $kategori = $hasilPrediksi['kategori'];

            if (isset($distribusi[$kategori])) {

                $distribusi[$kategori]++;

            } else {

                $jumlahBelumDiprediksi++;

            }

        }

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN PINJAMAN
        |--------------------------------------------------------------------------
        */

        $nilaiBerjalan = (int) $berjalan
            ->sum('jumlah_pinjaman');

        $nilaiGagal = (int) $gagal
            ->sum('jumlah_pinjaman');

        $nilaiPortofolio = (int) $portofolio
            ->sum('jumlah_pinjaman');

        /*
        |--------------------------------------------------------------------------
        | TOTAL BUNGA PINJAMAN
        |--------------------------------------------------------------------------
        |
        | Pinjaman baru menggunakan bunga
        | flat 2% per bulan.
        |
        | Pinjaman lama tetap menggunakan
        | metode bunga flat total.
        |
        */

        $totalBunga = $portofolio->sum(
            fn ($p) => $p->totalBunga()
        );

        /*
        |--------------------------------------------------------------------------
        | TOTAL KEWAJIBAN
        |--------------------------------------------------------------------------
        |
        | Total kewajiban = pokok + total bunga.
        |
        */

        $totalKewajiban = $portofolio->sum(
            fn ($p) => $p->totalKewajiban()
        );

        /*
        |--------------------------------------------------------------------------
        | TOTAL PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        $totalTerbayar = $portofolio->sum(
            fn ($p) => $p->totalTerbayar()
        );

        /*
        |--------------------------------------------------------------------------
        | SISA KEWAJIBAN
        |--------------------------------------------------------------------------
        |
        | Sisa kewajiban mencakup pokok
        | dan bunga yang belum dibayar.
        |
        */

        $totalSisaPinjaman = $portofolio->sum(
            fn ($p) => $p->sisaPinjaman()
        );

        /*
        |--------------------------------------------------------------------------
        | TOTAL TUNGGAKAN
        |--------------------------------------------------------------------------
        |
        | Tunggakan adalah jumlah tagihan
        | yang telah melewati jatuh tempo
        | dan belum dibayar sepenuhnya.
        |
        */

        $tunggakan = $portofolio->sum(
            fn ($p) => max(
                0,
                $p->tunggakan()
            )
        );

        /*
        |--------------------------------------------------------------------------
        | RASIO TUNGGAKAN
        |--------------------------------------------------------------------------
        |
        | Rasio tunggakan =
        | Total tunggakan / plafon portofolio x 100%.
        |
        | Rasio ini berbeda dengan NPL.
        |
        */

        $rasio = $nilaiPortofolio > 0
            ? round(
                ($tunggakan / $nilaiPortofolio) * 100,
                1
            )
            : 0;

        /*
        |--------------------------------------------------------------------------
        | DISTRIBUSI KOLEKTIBILITAS
        |--------------------------------------------------------------------------
        |
        | COL 1 = Lancar
        | COL 2 = Dalam Perhatian Khusus
        | COL 3 = Kurang Lancar
        | COL 4 = Diragukan
        | COL 5 = Macet
        |
        */

        $distribusiCol = [
            1 => 0,
            2 => 0,
            3 => 0,
            4 => 0,
            5 => 0,
        ];

        $nilaiCol = [
            1 => 0.0,
            2 => 0.0,
            3 => 0.0,
            4 => 0.0,
            5 => 0.0,
        ];

        $totalOutstanding = 0.0;

        $outstandingBermasalah = 0.0;

        $jumlahBermasalah = 0;

        /*
        |--------------------------------------------------------------------------
        | PERHITUNGAN OUTSTANDING DAN COL
        |--------------------------------------------------------------------------
        */

        foreach ($portofolio as $p) {

            /*
             * Outstanding menggunakan sisa pokok,
             * bukan sisa pokok ditambah bunga.
             */

            $outstanding = max(
                0.0,
                (float) $p->sisaPokok()
            );

            /*
             * Pinjaman yang sudah tidak memiliki
             * sisa pokok tidak menambah eksposur NPL.
             */

            if ($outstanding <= 0) {

                continue;

            }

            /*
             * Pinjaman gagal yang masih memiliki
             * sisa pokok dikategorikan sebagai COL 5.
             */

            if (
                $p->status === Pinjaman::STATUS_GAGAL
            ) {

                $col = 5;

            } else {

                $col = (int) $p
                    ->kolektibilitasOtomatis();

            }

            /*
             * Pastikan kategori berada pada
             * rentang COL 1 sampai COL 5.
             */

            $col = max(
                1,
                min(5, $col)
            );

            /*
             * Menambah distribusi jumlah pinjaman.
             */

            $distribusiCol[$col]++;

            /*
             * Menambah nilai outstanding per COL.
             */

            $nilaiCol[$col] += $outstanding;

            /*
             * Menambah total outstanding.
             */

            $totalOutstanding += $outstanding;

            /*
             * COL 3, 4, dan 5 merupakan
             * kelompok pinjaman bermasalah.
             */

            if ($col >= 3) {

                $outstandingBermasalah +=
                    $outstanding;

                $jumlahBermasalah++;

            }

        }

        /*
        |--------------------------------------------------------------------------
        | PERHITUNGAN NPL
        |--------------------------------------------------------------------------
        |
        | NPL =
        | Outstanding COL 3 + COL 4 + COL 5
        | --------------------------------- x 100%
        | Total outstanding COL 1 sampai 5
        |
        */

        $npl = $totalOutstanding > 0
            ? round(
                (
                    $outstandingBermasalah /
                    $totalOutstanding
                ) * 100,
                2
            )
            : 0;

        /*
        |--------------------------------------------------------------------------
        | TREN TUNGGAKAN ENAM BULAN
        |--------------------------------------------------------------------------
        |
        | Grafik menunjukkan sisa tunggakan saat ini
        | berdasarkan bulan jatuh tempo angsuran.
        |
        | Bukan saldo tunggakan historis pada
        | akhir masing-masing bulan.
        |
        */

        $tren = [];

        for ($i = 5; $i >= 0; $i--) {

            $mulai = $hariIni
                ->copy()
                ->startOfMonth()
                ->subMonthsNoOverflow($i);

            $batas = $mulai
                ->copy()
                ->endOfMonth();

            $nilai = $portofolio->sum(
                function ($p) use (
                    $mulai,
                    $batas,
                    $hariIni
                ) {

                    return $p->angsuran
                        ->filter(
                            function ($a) use (
                                $mulai,
                                $batas,
                                $hariIni
                            ) {

                                if (!$a->jatuh_tempo) {

                                    return false;

                                }

                                return
                                    $a->jatuh_tempo->lt($hariIni) &&
                                    $a->jatuh_tempo->between(
                                        $mulai,
                                        $batas
                                    );

                            }
                        )
                        ->sum(
                            fn ($a) => max(
                                0,
                                $a->jumlah_tagihan -
                                $a->jumlah_bayar
                            )
                        );

                }
            );

            $tren[] = [
                'bulan' => $mulai
                    ->translatedFormat('M'),

                'nilai' => $nilai,
            ];

        }

        /*
        |--------------------------------------------------------------------------
        | PRIORITAS PENAGIHAN SAW
        |--------------------------------------------------------------------------
        |
        | Menampilkan lima anggota/pinjaman
        | dengan prioritas penagihan tertinggi.
        |
        */

        $prioritas = array_slice(
            $this->ranker->rank(),
            0,
            5
        );

        /*
        |--------------------------------------------------------------------------
        | MENAMPILKAN DASHBOARD
        |--------------------------------------------------------------------------
        */

        return view('dashboard', [

            // Informasi model regresi logistik.

            'model' => $this->risiko->model(),

            // Ringkasan anggota.

            'totalAnggota' => Anggota::count(),

            // Ringkasan pinjaman.

            'jumlahBerjalan' => $berjalan->count(),

            'jumlahGagal' => $gagal->count(),

            'jumlahPortofolio' => $portofolio->count(),

            'nilaiBerjalan' => $nilaiBerjalan,

            'nilaiGagal' => $nilaiGagal,

            'nilaiPortofolio' => $nilaiPortofolio,

            // Ringkasan keuangan.

            'totalBunga' => $totalBunga,

            'totalKewajiban' => $totalKewajiban,

            'totalTerbayar' => $totalTerbayar,

            'totalSisaPinjaman' => $totalSisaPinjaman,

            'tunggakan' => $tunggakan,

            'rasio' => $rasio,

            // Distribusi prediksi risiko.

            'distribusi' => $distribusi,

            'jumlahBelumDiprediksi' =>
                $jumlahBelumDiprediksi,

            // NPL dan outstanding.

            'npl' => $npl,

            'totalOutstanding' =>
                $totalOutstanding,

            'outstandingBermasalah' =>
                $outstandingBermasalah,

            'jumlahBermasalah' =>
                $jumlahBermasalah,

            // Distribusi kolektibilitas.

            'nilaiCol' => $nilaiCol,

            'distribusiCol' => $distribusiCol,

            // Grafik tren.

            'tren' => $tren,

            // Prioritas penagihan SAW.

            'prioritas' => $prioritas,

        ]);
    }

    /**
     * Halaman prediksi risiko kredit.
     */
    public function prediksi()
    {
        $hasil = Pinjaman::query()
            ->with([
                'anggota',
                'angsuran',
            ])
            ->where(
                'status',
                Pinjaman::STATUS_BERJALAN
            )
            ->orderBy('kode_pinjaman')
            ->get()
            ->map(
                fn ($p) => [
                    'pinjaman' => $p,

                    'skor' => $this->risiko
                        ->predict($p),
                ]
            )
            ->sortByDesc(
                fn ($h) =>
                    $h['skor']['probabilitas'] ?? -1
            )
            ->values();

        return view('prediksi', [

            'hasil' => $hasil,

            'model' => $this->risiko->model(),

        ]);
    }

    /**
     * Halaman prioritas penagihan
     * menggunakan metode SAW.
     */
    public function prioritas()
    {
        return view('prioritas', [

            'peringkat' => $this->ranker->rank(),

            'kriteria' => CollectionRanker::KRITERIA,

        ]);
    }

    /**
     * Halaman daftar anggota koperasi.
     */
    public function anggota(Request $request)
    {
        $cari = trim(
            $request->string('q')->toString()
        );

        $daftar = Anggota::query()
            ->withCount([

                'pinjaman as pinjaman_aktif' =>
                    fn ($q) => $q->where(
                        'status',
                        Pinjaman::STATUS_BERJALAN
                    ),

            ])
            ->withSum([

                'pinjaman as plafon_aktif' =>
                    fn ($q) => $q->where(
                        'status',
                        Pinjaman::STATUS_BERJALAN
                    ),

            ], 'jumlah_pinjaman')
            ->when(

                $cari !== '',

                fn ($q) => $q->where(

                    fn ($w) => $w

                        ->where(
                            'nama',
                            'like',
                            "%{$cari}%"
                        )

                        ->orWhere(
                            'kode_anggota',
                            'like',
                            "%{$cari}%"
                        )

                )

            )
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('anggota', [

            'daftar' => $daftar,

            'cari' => $cari,

        ]);
    }
}