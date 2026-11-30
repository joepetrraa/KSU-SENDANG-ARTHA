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

        // Pastikan hanya anggota yang dapat membuka halaman ini.
        if ($user->role !== 'anggota') {
            abort(403, 'Anda tidak memiliki akses ke halaman anggota.');
        }

        // Mengambil data anggota dari akun yang sedang login.
        $anggota = $user->anggota;

        if (!$anggota) {
            abort(403, 'Akun belum terhubung dengan data anggota.');
        }

        // Mengambil seluruh pengajuan milik anggota yang login.
        // Termasuk menunggu, berjalan, ditolak, lunas, dan gagal.
        $pinjaman = $anggota->pinjaman()
            ->with([
                'angsuran' => function ($query) {
                    $query->orderBy('angsuran_ke');
                }
            ])
            ->orderByDesc('created_at')
            ->get();

        // Hanya pinjaman yang sudah disetujui yang dihitung.
        $pinjamanDisetujui = $pinjaman->filter(
            fn ($item) => $item->sudahDisetujui()
        );

        // Total nominal pinjaman yang sudah disetujui.
        $totalPinjaman = $pinjamanDisetujui
            ->sum('jumlah_pinjaman');

        // Total tunggakan pinjaman yang sudah disetujui.
        $totalTunggakan = $pinjamanDisetujui
            ->sum(fn ($item) => $item->tunggakan());

        // Total sisa kewajiban pinjaman yang sudah disetujui.
        $totalSisaPinjaman = $pinjamanDisetujui
            ->sum(fn ($item) => $item->sisaPinjaman());

        return view('anggota.dashboard', compact(
            'anggota',
            'pinjaman',
            'totalPinjaman',
            'totalTunggakan',
            'totalSisaPinjaman'
        ));
    }
}
