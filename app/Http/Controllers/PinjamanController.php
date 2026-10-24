<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Services\Dss\RiskEngine;
use Illuminate\Http\Request;

class PinjamanController extends Controller
{
    public function __construct(private RiskEngine $risiko) {}

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();

        $daftar = Pinjaman::with('anggota', 'angsuran')
            ->when(in_array($status, ['berjalan', 'lunas', 'gagal']), fn ($q) => $q->where('status', $status))
            ->orderByDesc('tanggal_mulai')
            ->paginate(15)
            ->withQueryString();

        return view('pinjaman', [
            'daftar'  => $daftar,
            'status'  => $status,
            'anggota' => Anggota::orderBy('nama')->get(['id', 'nama', 'kode_anggota']),
            'skor'    => session('skor'),
        ]);
    }

    /** Simpan pengajuan baru, lalu langsung diskor oleh model. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'anggota_id'       => ['required', 'exists:anggota,id'],
            'jumlah_pinjaman'  => ['required', 'integer', 'min:500000', 'max:500000000'],
            'tenor_bulan'      => ['required', 'integer', 'min:3', 'max:60'],
            'bunga_persen'     => ['required', 'numeric', 'min:0', 'max:30'],
            'tujuan'           => ['required', 'string', 'max:100'],
        ]);

        $pinjaman = Pinjaman::create([
            ...$data,
            'kode_pinjaman' => 'PJM-' . str_pad((string) (Pinjaman::max('id') + 1), 4, '0', STR_PAD_LEFT),
            'jaminan'       => $request->boolean('jaminan'),
            'tanggal_mulai' => now()->toDateString(),
            'status'        => 'berjalan',
        ]);

        $hasil = $this->risiko->predict($pinjaman->load('anggota', 'angsuran'));

        return redirect()->route('pinjaman.index')
            ->with('skor', ['pinjaman' => $pinjaman, 'hasil' => $hasil]);
    }
}
