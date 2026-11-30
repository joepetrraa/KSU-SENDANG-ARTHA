<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Services\Dss\RiskEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PinjamanController extends Controller
{
    public function __construct(private RiskEngine $risiko) {}

    /**
     * Memastikan hanya Admin yang dapat mengelola pengajuan.
     */
    private function pastikanAdmin(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'admin',
            403,
            'Anda tidak memiliki akses sebagai Admin.'
        );
    }

    /**
     * Menampilkan daftar seluruh pengajuan dan pinjaman.
     */
    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $status = $request->string('status')->toString();

        $statusValid = [
            'menunggu',
            'berjalan',
            'ditolak',
            'lunas',
            'gagal',
        ];

        $daftar = Pinjaman::with('anggota', 'angsuran')
            ->when(
                in_array($status, $statusValid, true),
                fn ($q) => $q->where('status', $status)
            )
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('pinjaman', [
            'daftar' => $daftar,
            'status' => $status,
            'anggota' => Anggota::orderBy('nama')
                ->get(['id', 'nama', 'kode_anggota']),
            'skor' => session('skor'),
        ]);
    }

    /**
     * Admin membuat pengajuan pinjaman baru.
     */
    public function store(Request $request)
    {
        $this->pastikanAdmin();

        $data = $request->validate([
            'anggota_id' => [
                'required',
                'exists:anggota,id',
            ],
            'jumlah_pinjaman' => [
                'required',
                'integer',
                'min:500000',
                'max:500000000',
            ],
            'tenor_bulan' => [
                'required',
                'integer',
                'min:3',
                'max:60',
            ],
            'bunga_persen' => [
                'required',
                'numeric',
                'min:0',
                'max:30',
            ],
            'tujuan' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $pinjaman = Pinjaman::create([
            ...$data,

            'kode_pinjaman' => 'PJM-' .
                str_pad(
                    (string) (Pinjaman::max('id') + 1),
                    4,
                    '0',
                    STR_PAD_LEFT
                ),

            'jaminan' => $request->boolean('jaminan'),
            'tanggal_mulai' => null,
            'tanggal_keputusan' => null,
            'catatan_admin' => null,
            'status' => Pinjaman::STATUS_MENUNGGU,
        ]);

        return redirect()
            ->route('pinjaman.index', ['status' => 'menunggu'])
            ->with(
                'success',
                'Pengajuan pinjaman berhasil disimpan dan menunggu persetujuan.'
            );
    }

    /**
     * Anggota mengajukan pinjaman melalui dashboard sendiri.
     */
    public function ajukanAnggota(Request $request)
    {
        // Pastikan hanya Anggota yang dapat mengajukan pinjaman.
        abort_unless(
            Auth::check() && Auth::user()->role === 'anggota',
            403,
            'Hanya anggota yang dapat mengajukan pinjaman.'
        );

        // Mengambil data anggota dari akun yang sedang login.
        $anggota = Auth::user()->anggota;

        if (!$anggota) {
            abort(403, 'Akun belum terhubung dengan data anggota.');
        }

        // Validasi data pengajuan.
        $data = $request->validate([
            'jumlah_pinjaman' => [
                'required',
                'integer',
                'min:500000',
                'max:500000000',
            ],
            'tenor_bulan' => [
                'required',
                'integer',
                'min:3',
                'max:60',
            ],
            'bunga_persen' => [
                'required',
                'numeric',
                'min:0',
                'max:30',
            ],
            'tujuan' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        // Menyimpan pengajuan sebagai status menunggu.
        $pinjaman = Pinjaman::create([
            ...$data,

            // ID anggota diambil otomatis dari akun login.
            'anggota_id' => $anggota->id,

            'kode_pinjaman' => 'PJM-' .
                now()->format('YmdHis') . '-' .
                strtoupper(Str::random(4)),

            'jaminan' => $request->boolean('jaminan'),

            'tanggal_mulai' => null,
            'tanggal_keputusan' => null,
            'catatan_admin' => null,

            'status' => Pinjaman::STATUS_MENUNGGU,
        ]);

        return redirect()
            ->route('anggota.dashboard')
            ->with(
                'success',
                'Pengajuan pinjaman berhasil dikirim. Silakan menunggu persetujuan Admin.'
            );
    }

    /**
     * Admin menyetujui pengajuan pinjaman.
     * Sistem otomatis membuat jadwal angsuran.
     */
    public function setujui($id)
    {
        $this->pastikanAdmin();

        $pinjaman = Pinjaman::with('anggota', 'angsuran')
            ->findOrFail($id);

        if ($pinjaman->status !== Pinjaman::STATUS_MENUNGGU) {
            return back()->with(
                'error',
                'Pengajuan ini sudah diproses sebelumnya.'
            );
        }

        DB::transaction(function () use ($pinjaman) {

            $data = Pinjaman::whereKey($pinjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($data->status !== Pinjaman::STATUS_MENUNGGU) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan sudah diproses oleh Admin.',
                ]);
            }

            if ($data->angsuran()->exists()) {
                throw ValidationException::withMessages([
                    'angsuran' => 'Jadwal angsuran sudah tersedia.',
                ]);
            }

            $tanggalMulai = Carbon::today();

            $data->update([
                'status' => Pinjaman::STATUS_BERJALAN,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_keputusan' => $tanggalMulai,
                'catatan_admin' => 'Pengajuan pinjaman disetujui.',
            ]);

            // Menghitung total tagihan.
            $totalTagihan = (float) $data->jumlah_pinjaman
                * (1 + (float) $data->bunga_persen / 100);

            $jumlahDasar = (int) floor(
                $totalTagihan / $data->tenor_bulan
            );

            $totalTerjadwal = 0;

            // Membuat jadwal angsuran otomatis.
            for ($i = 1; $i <= $data->tenor_bulan; $i++) {

                $jumlahTagihan = $i === (int) $data->tenor_bulan
                    ? (int) round($totalTagihan - $totalTerjadwal)
                    : $jumlahDasar;

                $totalTerjadwal += $jumlahTagihan;

                $data->angsuran()->create([
                    'angsuran_ke' => $i,
                    'jatuh_tempo' => $tanggalMulai
                        ->copy()
                        ->addMonthsNoOverflow($i)
                        ->toDateString(),
                    'jumlah_tagihan' => $jumlahTagihan,
                    'jumlah_bayar' => 0,
                    'tanggal_bayar' => null,
                ]);
            }
        });

        // Menjalankan prediksi risiko setelah persetujuan.
        $pinjaman->refresh()->load('anggota', 'angsuran');

        $hasil = $this->risiko->predict($pinjaman);

        return redirect()
            ->route('pinjaman.index', ['status' => 'berjalan'])
            ->with(
                'success',
                'Pinjaman berhasil disetujui dan jadwal angsuran telah dibuat.'
            )
            ->with('skor', [
                'pinjaman' => $pinjaman,
                'hasil' => $hasil,
            ]);
    }

    /**
     * Admin menolak pengajuan pinjaman.
     */
    public function tolak(Request $request, $id)
    {
        $this->pastikanAdmin();

        $data = $request->validate([
            'catatan_admin' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $pinjaman = Pinjaman::findOrFail($id);

        if ($pinjaman->status !== Pinjaman::STATUS_MENUNGGU) {
            return back()->with(
                'error',
                'Pengajuan ini sudah diproses sebelumnya.'
            );
        }

        DB::transaction(function () use ($pinjaman, $data) {

            $pengajuan = Pinjaman::whereKey($pinjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pengajuan->status !== Pinjaman::STATUS_MENUNGGU) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan sudah diproses oleh Admin.',
                ]);
            }

            $pengajuan->update([
                'status' => Pinjaman::STATUS_DITOLAK,
                'tanggal_keputusan' => Carbon::today(),
                'catatan_admin' => $data['catatan_admin'],
            ]);
        });

        return redirect()
            ->route('pinjaman.index', ['status' => 'ditolak'])
            ->with(
                'success',
                'Pengajuan pinjaman berhasil ditolak.'
            );
    }
}
