<?php

namespace App\Http\Controllers;

use App\Models\Pinjaman;
use Illuminate\Support\Facades\Auth;

class AnggotaDashboardController extends Controller
{
    /**
     * Menampilkan dashboard khusus anggota.
     */
    public function index()
    {
        $user = Auth::user();

        /**
         * Memastikan pengguna sudah login
         * dan memiliki role anggota.
         */
        abort_unless(
            $user && $user->role === 'anggota',
            403,
            'Anda tidak memiliki akses ke halaman anggota.'
        );

        /**
         * Mengambil data anggota berdasarkan
         * akun yang sedang login.
         */
        $anggota = $user->anggota;

        if (!$anggota) {
            abort(
                403,
                'Akun belum terhubung dengan data anggota.'
            );
        }

        /**
         * Mengambil seluruh riwayat pengajuan
         * dan pinjaman milik anggota.
         */
        $pinjaman = $anggota->pinjaman()
            ->with([
                'angsuran' => function ($query) {
                    $query->orderBy('angsuran_ke');
                }
            ])
            ->orderByDesc('created_at')
            ->get();

        /**
         * Memisahkan pinjaman berdasarkan status.
         */
        $pinjamanMenunggu = $pinjaman->where(
            'status',
            Pinjaman::STATUS_MENUNGGU
        );

        $pinjamanBerjalan = $pinjaman->where(
            'status',
            Pinjaman::STATUS_BERJALAN
        );

        $pinjamanDitolak = $pinjaman->where(
            'status',
            Pinjaman::STATUS_DITOLAK
        );

        $pinjamanLunas = $pinjaman->where(
            'status',
            Pinjaman::STATUS_LUNAS
        );

        $pinjamanGagal = $pinjaman->where(
            'status',
            Pinjaman::STATUS_GAGAL
        );

        /**
         * Mengambil pinjaman yang sudah disetujui.
         *
         * Pengajuan menunggu dan ditolak
         * tidak dihitung sebagai kewajiban.
         */
        $pinjamanDisetujui = $pinjaman->filter(
            fn ($item) => $item->sudahDisetujui()
        );

        /**
         * Total nominal pokok pinjaman
         * yang sudah disetujui.
         */
        $totalPinjaman = $pinjamanDisetujui
            ->sum('jumlah_pinjaman');

        /**
         * Total bunga seluruh pinjaman
         * yang sudah disetujui.
         *
         * Rumus mengikuti metode bunga
         * masing-masing pinjaman.
         */
        $totalBunga = $pinjamanDisetujui
            ->sum(
                fn ($item) => $item->totalBunga()
            );

        /**
         * Total kewajiban pokok dan bunga.
         */
        $totalKewajiban = $pinjamanDisetujui
            ->sum(
                fn ($item) => $item->totalKewajiban()
            );

        /**
         * Total pembayaran angsuran
         * yang sudah dilakukan anggota.
         */
        $totalTerbayar = $pinjamanDisetujui
            ->sum(
                fn ($item) => $item->totalTerbayar()
            );

        /**
         * Total sisa pokok pinjaman.
         */
        $totalSisaPokok = $pinjamanDisetujui
            ->sum(
                fn ($item) => $item->sisaPokok()
            );

        /**
         * Total sisa kewajiban pokok dan bunga.
         */
        $totalSisaPinjaman = $pinjamanDisetujui
            ->sum(
                fn ($item) => $item->sisaPinjaman()
            );

        /**
         * Total tunggakan angsuran.
         */
        $totalTunggakan = $pinjamanDisetujui
            ->sum(
                fn ($item) => $item->tunggakan()
            );

        /**
         * Jumlah pinjaman berdasarkan status.
         */
        $jumlahMenunggu = $pinjamanMenunggu->count();

        $jumlahBerjalan = $pinjamanBerjalan->count();

        $jumlahDitolak = $pinjamanDitolak->count();

        $jumlahLunas = $pinjamanLunas->count();

        $jumlahGagal = $pinjamanGagal->count();

        /**
         * Ketentuan pengajuan pinjaman baru.
         *
         * Bunga mengambil konstanta dari model
         * agar konsisten dengan backend.
         */
        $bungaTetap = Pinjaman::BUNGA_TETAP;

        $tenorMinimal = 1;

        $tenorMaksimal = 36;

        $pinjamanMinimal = 500000;

        $pinjamanMaksimal = 500000000;

        /**
         * Mengirim seluruh data ke dashboard anggota.
         */
        return view('anggota.dashboard', compact(
            'anggota',
            'pinjaman',

            'pinjamanMenunggu',
            'pinjamanBerjalan',
            'pinjamanDitolak',
            'pinjamanLunas',
            'pinjamanGagal',
            'pinjamanDisetujui',

            'totalPinjaman',
            'totalBunga',
            'totalKewajiban',
            'totalTerbayar',
            'totalSisaPokok',
            'totalSisaPinjaman',
            'totalTunggakan',

            'jumlahMenunggu',
            'jumlahBerjalan',
            'jumlahDitolak',
            'jumlahLunas',
            'jumlahGagal',

            'bungaTetap',
            'tenorMinimal',
            'tenorMaksimal',
            'pinjamanMinimal',
            'pinjamanMaksimal'
        ));
    }
}