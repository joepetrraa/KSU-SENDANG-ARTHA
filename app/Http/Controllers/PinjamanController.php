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
            Pinjaman::STATUS_MENUNGGU,
            Pinjaman::STATUS_BERJALAN,
            Pinjaman::STATUS_DITOLAK,
            Pinjaman::STATUS_LUNAS,
            Pinjaman::STATUS_GAGAL,
        ];

        $daftar = Pinjaman::with('anggota', 'angsuran')
            ->when(
                in_array($status, $statusValid, true),
                fn ($q) => $q->where('status', $status)
            )
            ->orderByRaw(
                "CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END"
            )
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
     * Aturan validasi pengajuan pinjaman.
     *
     * Bunga tidak diterima dari form karena
     * sudah ditetapkan otomatis oleh sistem.
     */
    private function aturanPengajuan(): array
    {
        return [
            'jumlah_pinjaman' => [
                'required',
                'integer',
                'min:500000',
                'max:500000000',
            ],

            'tenor_bulan' => [
                'required',
                'integer',
                'min:1',
                'max:36',
            ],

            'tujuan' => [
                'required',
                'string',
                'max:100',
            ],
        ];
    }

    /**
     * Pesan validasi pengajuan pinjaman.
     */
    private function pesanValidasi(): array
    {
        return [
            'anggota_id.required' =>
                'Silakan pilih anggota.',

            'anggota_id.exists' =>
                'Data anggota tidak ditemukan.',

            'jumlah_pinjaman.required' =>
                'Nominal pinjaman wajib diisi.',

            'jumlah_pinjaman.integer' =>
                'Nominal pinjaman harus berupa angka bulat.',

            'jumlah_pinjaman.min' =>
                'Minimal pinjaman adalah Rp500.000.',

            'jumlah_pinjaman.max' =>
                'Maksimal pinjaman adalah Rp500.000.000.',

            'tenor_bulan.required' =>
                'Jangka waktu pinjaman wajib dipilih.',

            'tenor_bulan.integer' =>
                'Jangka waktu harus berupa angka bulat.',

            'tenor_bulan.min' =>
                'Minimal jangka waktu adalah 1 bulan.',

            'tenor_bulan.max' =>
                'Maksimal jangka waktu adalah 36 bulan.',

            'tujuan.required' =>
                'Tujuan pinjaman wajib diisi.',

            'tujuan.max' =>
                'Tujuan pinjaman maksimal 100 karakter.',
        ];
    }

    /**
     * Membuat kode pinjaman unik.
     */
    private function buatKodePinjaman(): string
    {
        do {
            $kode = 'PJM-' .
                now()->format('YmdHis') . '-' .
                strtoupper(Str::random(4));

        } while (
            Pinjaman::where('kode_pinjaman', $kode)->exists()
        );

        return $kode;
    }

    /**
     * Menyimpan pengajuan pinjaman baru.
     *
     * Semua pengajuan baru menggunakan
     * bunga tetap 2% per bulan.
     */
    private function simpanPengajuan(
        array $data,
        int $anggotaId,
        bool $jaminan
    ): Pinjaman
    {
        return Pinjaman::create([
            'anggota_id' => $anggotaId,

            'kode_pinjaman' => $this->buatKodePinjaman(),

            'jumlah_pinjaman' => $data['jumlah_pinjaman'],

            'tenor_bulan' => $data['tenor_bulan'],

            // Bunga dikunci oleh backend.
            'bunga_persen' => Pinjaman::BUNGA_TETAP,

            // Menggunakan metode bunga flat bulanan.
            'metode_bunga' => Pinjaman::BUNGA_FLAT_BULANAN,

            'tujuan' => $data['tujuan'],

            'jaminan' => $jaminan,

            'tanggal_mulai' => null,

            'tanggal_keputusan' => null,

            'catatan_admin' => null,

            'status' => Pinjaman::STATUS_MENUNGGU,
        ]);
    }

    /**
     * Admin membuat pengajuan pinjaman baru.
     */
    public function store(Request $request)
    {
        $this->pastikanAdmin();

        $data = $request->validate(
            array_merge(
                [
                    'anggota_id' => [
                        'required',
                        'exists:anggota,id',
                    ],
                ],
                $this->aturanPengajuan()
            ),
            $this->pesanValidasi()
        );

        $this->simpanPengajuan(
            $data,
            (int) $data['anggota_id'],
            $request->boolean('jaminan')
        );

        return redirect()
            ->route('pinjaman.index', [
                'status' => Pinjaman::STATUS_MENUNGGU,
            ])
            ->with(
                'success',
                'Pengajuan pinjaman berhasil disimpan dengan bunga tetap 2% per bulan dan menunggu persetujuan.'
            );
    }

    /**
     * Anggota mengajukan pinjaman melalui dashboard.
     */
    public function ajukanAnggota(Request $request)
    {
        // Hanya anggota yang dapat mengajukan pinjaman.
        abort_unless(
            Auth::check() &&
            Auth::user()->role === 'anggota',
            403,
            'Hanya anggota yang dapat mengajukan pinjaman.'
        );

        // Mengambil anggota berdasarkan akun login.
        $anggota = Auth::user()->anggota;

        if (!$anggota) {
            abort(
                403,
                'Akun belum terhubung dengan data anggota.'
            );
        }

        // Validasi nominal, tenor, dan tujuan.
        $data = $request->validate(
            $this->aturanPengajuan(),
            $this->pesanValidasi()
        );

        // Bunga otomatis ditentukan oleh backend.
        $this->simpanPengajuan(
            $data,
            (int) $anggota->id,
            $request->boolean('jaminan')
        );

        return redirect()
            ->route('anggota.dashboard')
            ->with(
                'success',
                'Pengajuan pinjaman berhasil dikirim dengan bunga tetap 2% per bulan. Silakan menunggu persetujuan Admin.'
            );
    }

    /**
     * Admin menyetujui pengajuan pinjaman.
     *
     * Sistem membuat jadwal angsuran secara otomatis
     * berdasarkan metode bunga pada pinjaman.
     */
    public function setujui($id)
    {
        $this->pastikanAdmin();

        $pinjaman = Pinjaman::with('anggota', 'angsuran')
            ->findOrFail($id);

        if (!$pinjaman->menungguPersetujuan()) {
            return back()->with(
                'error',
                'Pengajuan ini sudah diproses sebelumnya.'
            );
        }

        DB::transaction(function () use ($pinjaman) {

            // Mengunci data agar tidak disetujui dua kali.
            $data = Pinjaman::whereKey($pinjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$data->menungguPersetujuan()) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Pengajuan sudah diproses oleh Admin.',
                ]);
            }

            // Mencegah jadwal angsuran ganda.
            if ($data->angsuran()->exists()) {
                throw ValidationException::withMessages([
                    'angsuran' =>
                        'Jadwal angsuran sudah tersedia.',
                ]);
            }

            $tenor = (int) $data->tenor_bulan;

            if ($tenor <= 0) {
                throw ValidationException::withMessages([
                    'tenor_bulan' =>
                        'Jangka waktu pinjaman tidak valid.',
                ]);
            }

            if ((float) $data->jumlah_pinjaman <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_pinjaman' =>
                        'Nominal pinjaman tidak valid.',
                ]);
            }

            // Memastikan bunga pinjaman baru tetap 2%.
            // Pinjaman lama tetap memakai bunga sebelumnya.
            if ($data->menggunakanBungaBulanan()) {
                $data->bunga_persen = Pinjaman::BUNGA_TETAP;
            }

            // Mengambil rumus dari model Pinjaman.php.
            $totalTagihan = (int) round(
                $data->totalKewajiban()
            );

            $jumlahDasar = intdiv(
                $totalTagihan,
                $tenor
            );

            $totalTerjadwal = 0;

            $tanggalMulai = Carbon::today();

            // Memperbarui status pinjaman.
            $data->status = Pinjaman::STATUS_BERJALAN;

            $data->tanggal_mulai = $tanggalMulai;

            $data->tanggal_keputusan = $tanggalMulai;

            $data->catatan_admin =
                'Pengajuan pinjaman disetujui.';

            $data->save();

            // Membuat jadwal angsuran setiap bulan.
            for ($i = 1; $i <= $tenor; $i++) {

                // Angsuran terakhir menyesuaikan pembulatan.
                $jumlahTagihan = $i === $tenor
                    ? $totalTagihan - $totalTerjadwal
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

        // Memperbarui data setelah persetujuan.
        $pinjaman->refresh()
            ->load('anggota', 'angsuran');

        // Menjalankan prediksi risiko.
        $hasil = $this->risiko->predict($pinjaman);

        return redirect()
            ->route('pinjaman.index', [
                'status' => Pinjaman::STATUS_BERJALAN,
            ])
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
        ], [
            'catatan_admin.required' =>
                'Alasan penolakan wajib diisi.',

            'catatan_admin.max' =>
                'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $pinjaman = Pinjaman::findOrFail($id);

        if (!$pinjaman->menungguPersetujuan()) {
            return back()->with(
                'error',
                'Pengajuan ini sudah diproses sebelumnya.'
            );
        }

        DB::transaction(function () use ($pinjaman, $data) {

            $pengajuan = Pinjaman::whereKey($pinjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$pengajuan->menungguPersetujuan()) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Pengajuan sudah diproses oleh Admin.',
                ]);
            }

            $pengajuan->update([
                'status' => Pinjaman::STATUS_DITOLAK,

                'tanggal_keputusan' => Carbon::today(),

                'catatan_admin' => $data['catatan_admin'],
            ]);
        });

        return redirect()
            ->route('pinjaman.index', [
                'status' => Pinjaman::STATUS_DITOLAK,
            ])
            ->with(
                'success',
                'Pengajuan pinjaman berhasil ditolak.'
            );
    }
}