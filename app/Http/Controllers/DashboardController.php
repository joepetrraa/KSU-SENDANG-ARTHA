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

    public function index()
    {
        $berjalan = Pinjaman::with('anggota', 'angsuran')
            ->where('status', 'berjalan')
            ->get();

        // Distribusi prediksi risiko
        $distribusi = [
            'Aman' => 0,
            'Waspada' => 0,
            'Berisiko' => 0,
        ];

        foreach ($berjalan as $p) {
            $kategori = $this->risiko->predict($p)['kategori'];

            if (isset($distribusi[$kategori])) {
                $distribusi[$kategori]++;
            }
        }

        // Ringkasan pinjaman
        $nilaiBerjalan = (int) $berjalan->sum('jumlah_pinjaman');

        $tunggakan = $berjalan->sum(
            fn ($p) => $p->tunggakan()
        );

        $rasio = $nilaiBerjalan > 0
            ? round($tunggakan / $nilaiBerjalan * 100, 1)
            : 0;

        // Distribusi kolektibilitas
        $distribusiCol = [
            1 => 0,
            2 => 0,
            3 => 0,
            4 => 0,
            5 => 0,
        ];

        $nilaiCol = [
            1 => 0,
            2 => 0,
            3 => 0,
            4 => 0,
            5 => 0,
        ];

        $totalOutstanding = 0;
        $outstandingBermasalah = 0;

        foreach ($berjalan as $p) {
            $col = $p->kolektibilitasOtomatis();

            // Pastikan kategori berada pada rentang COL 1-5
            if (!isset($distribusiCol[$col])) {
                continue;
            }

            $outstanding = $p->sisaPokok();

            $distribusiCol[$col]++;
            $nilaiCol[$col] += $outstanding;

            $totalOutstanding += $outstanding;

            // COL 3, 4, dan 5 dihitung sebagai pinjaman bermasalah
            if ($col >= 3) {
                $outstandingBermasalah += $outstanding;
            }
        }

        // Perhitungan rasio NPL
        $npl = $totalOutstanding > 0
            ? round(
                ($outstandingBermasalah / $totalOutstanding) * 100,
                2
            )
            : 0;

        // Tren tunggakan enam bulan terakhir
        $tren = [];

        for ($i = 5; $i >= 0; $i--) {
            $mulai = now()
                ->subMonthsNoOverflow($i)
                ->startOfMonth();

            $batas = $mulai->copy()->endOfMonth();

            $nilai = $berjalan->sum(
                fn ($p) => $p->angsuran
                    ->where('jatuh_tempo', '<', now())
                    ->whereBetween('jatuh_tempo', [$mulai, $batas])
                    ->sum(
                        fn ($a) => max(
                            0,
                            $a->jumlah_tagihan - $a->jumlah_bayar
                        )
                    )
            );

            $tren[] = [
                'bulan' => $mulai->translatedFormat('M'),
                'nilai' => $nilai,
            ];
        }

        return view('dashboard', [
            // Informasi model
            'model' => $this->risiko->model(),

            // Ringkasan anggota dan pinjaman
            'totalAnggota' => Anggota::count(),
            'jumlahBerjalan' => $berjalan->count(),
            'nilaiBerjalan' => $nilaiBerjalan,
            'tunggakan' => $tunggakan,
            'rasio' => $rasio,

            // Distribusi risiko
            'distribusi' => $distribusi,

            // Data NPL dan kolektibilitas
            'npl' => $npl,
            'totalOutstanding' => $totalOutstanding,
            'outstandingBermasalah' => $outstandingBermasalah,
            'nilaiCol' => $nilaiCol,
            'distribusiCol' => $distribusiCol,

            // Grafik dan prioritas
            'tren' => $tren,
            'prioritas' => array_slice(
                $this->ranker->rank(),
                0,
                5
            ),
        ]);
    }

    public function prediksi()
    {
        $hasil = Pinjaman::with('anggota', 'angsuran')
            ->where('status', 'berjalan')
            ->orderBy('kode_pinjaman')
            ->get()
            ->map(fn ($p) => [
                'pinjaman' => $p,
                'skor' => $this->risiko->predict($p),
            ])
            ->sortByDesc(
                fn ($h) => $h['skor']['probabilitas'] ?? -1
            )
            ->values();

        return view('prediksi', [
            'hasil' => $hasil,
            'model' => $this->risiko->model(),
        ]);
    }

    public function prioritas()
    {
        return view('prioritas', [
            'peringkat' => $this->ranker->rank(),
            'kriteria' => CollectionRanker::KRITERIA,
        ]);
    }

    public function anggota(Request $request)
    {
        $cari = $request->string('q')->toString();

        $daftar = Anggota::query()
            ->withCount([
                'pinjaman as pinjaman_aktif' => fn ($q) =>
                    $q->where('status', 'berjalan'),
            ])
            ->withSum([
                'pinjaman as plafon_aktif' => fn ($q) =>
                    $q->where('status', 'berjalan'),
            ], 'jumlah_pinjaman')
            ->when(
                $cari !== '',
                fn ($q) => $q->where(
                    fn ($w) => $w
                        ->where('nama', 'like', "%{$cari}%")
                        ->orWhere('kode_anggota', 'like', "%{$cari}%")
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
