<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pinjaman extends Model
{
    protected $table = 'pinjaman';

    protected $guarded = [];

    /**
     * Status pinjaman.
     */
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_BERJALAN = 'berjalan';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_LUNAS = 'lunas';
    public const STATUS_GAGAL = 'gagal';

    /**
     * Ketentuan bunga tetap koperasi.
     */
    public const BUNGA_TETAP = 2.00;

    /**
     * Metode perhitungan bunga.
     */
    public const BUNGA_FLAT_TOTAL = 'flat_total';
    public const BUNGA_FLAT_BULANAN = 'flat_bulanan';

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_keputusan' => 'date',
        'jaminan' => 'boolean',
        'bunga_persen' => 'decimal:2',
    ];

    /**
     * Relasi ke anggota.
     */
    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    /**
     * Relasi ke angsuran.
     */
    public function angsuran(): HasMany
    {
        return $this->hasMany(Angsuran::class);
    }

    /**
     * Memeriksa apakah pengajuan masih menunggu.
     */
    public function menungguPersetujuan(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    /**
     * Memeriksa apakah pinjaman sudah disetujui.
     */
    public function sudahDisetujui(): bool
    {
        return in_array($this->status, [
            self::STATUS_BERJALAN,
            self::STATUS_LUNAS,
            self::STATUS_GAGAL,
        ], true);
    }

    /**
     * Memeriksa apakah pengajuan ditolak.
     */
    public function ditolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    /**
     * Menentukan apakah menggunakan bunga bulanan.
     *
     * Pinjaman lama tetap menggunakan flat total
     * agar kewajiban sebelumnya tidak berubah.
     */
    public function menggunakanBungaBulanan(): bool
    {
        return ($this->metode_bunga ?? self::BUNGA_FLAT_TOTAL)
            === self::BUNGA_FLAT_BULANAN;
    }

    /**
     * Mengambil persentase bunga pinjaman.
     */
    public function persentaseBunga(): float
    {
        if ($this->menggunakanBungaBulanan()) {
            return self::BUNGA_TETAP;
        }

        return (float) $this->bunga_persen;
    }

    /**
     * Menghitung pokok angsuran setiap bulan.
     *
     * Rumus:
     * Pokok pinjaman / tenor.
     */
    public function pokokBulanan(): float
    {
        $tenor = (int) $this->tenor_bulan;

        if ($tenor <= 0) {
            return 0;
        }

        return (float) $this->jumlah_pinjaman / $tenor;
    }

    /**
     * Menghitung bunga setiap bulan.
     */
    public function bungaBulanan(): float
    {
        $tenor = (int) $this->tenor_bulan;

        if ($tenor <= 0) {
            return 0;
        }

        $pokok = (float) $this->jumlah_pinjaman;
        $bunga = $this->persentaseBunga() / 100;

        if ($this->menggunakanBungaBulanan()) {
            return $pokok * $bunga;
        }

        // Perhitungan untuk pinjaman lama.
        return ($pokok * $bunga) / $tenor;
    }

    /**
     * Menghitung total bunga selama tenor.
     */
    public function totalBunga(): float
    {
        $tenor = (int) $this->tenor_bulan;

        if ($tenor <= 0) {
            return 0;
        }

        return $this->bungaBulanan() * $tenor;
    }

    /**
     * Menghitung total kewajiban pokok dan bunga.
     */
    public function totalKewajiban(): float
    {
        return (float) $this->jumlah_pinjaman
            + $this->totalBunga();
    }

    /**
     * Menghitung angsuran setiap bulan.
     *
     * Rumus bunga flat bulanan:
     * (Pokok / tenor) + (Pokok x 2%).
     */
    public function angsuranBulanan(): float
    {
        if ((int) $this->tenor_bulan <= 0) {
            return 0;
        }

        return $this->pokokBulanan()
            + $this->bungaBulanan();
    }

    /**
     * Menghitung total pembayaran angsuran.
     */
    public function totalTerbayar(): float
    {
        return (float) $this->angsuran->sum('jumlah_bayar');
    }

    /**
     * Total angsuran yang sudah lewat jatuh tempo
     * tetapi belum dibayar penuh.
     */
    public function tunggakan(): int
    {
        if (!$this->sudahDisetujui()) {
            return 0;
        }

        return (int) $this->angsuran
            ->filter(fn ($a) =>
                $a->jatuh_tempo &&
                $a->jatuh_tempo->lt(now()->startOfDay())
            )
            ->sum(fn ($a) => max(
                0,
                (float) $a->jumlah_tagihan
                    - (float) $a->jumlah_bayar
            ));
    }

    /**
     * Hari keterlambatan terlama.
     */
    public function hariTelatTerlama(): int
    {
        if (!$this->sudahDisetujui()) {
            return 0;
        }

        $palingAwal = $this->angsuran
            ->filter(fn ($a) =>
                $a->jatuh_tempo &&
                $a->jatuh_tempo->lt(now()->startOfDay()) &&
                $a->jumlah_bayar < $a->jumlah_tagihan
            )
            ->sortBy('jatuh_tempo')
            ->first();

        return $palingAwal
            ? (int) $palingAwal->jatuh_tempo
                ->copy()
                ->startOfDay()
                ->diffInDays(now()->startOfDay())
            : 0;
    }

    /**
     * Alias untuk kebutuhan COL otomatis.
     */
    public function hariTerlambat(): int
    {
        return $this->hariTelatTerlama();
    }

    /**
     * Menentukan kolektibilitas otomatis.
     */
    public function kolektibilitasOtomatis(): int
    {
        if (!$this->sudahDisetujui()) {
            return 1;
        }

        $hari = $this->hariTerlambat();

        if ($hari <= 0) {
            return 1;
        }

        if ($hari <= 90) {
            return 2;
        }

        if ($hari <= 120) {
            return 3;
        }

        if ($hari <= 180) {
            return 4;
        }

        return 5;
    }

    /**
     * Menghitung perkiraan sisa pokok pinjaman.
     *
     * Pembayaran parsial dialokasikan secara
     * proporsional antara pokok dan bunga.
     */
    public function sisaPokok(): float
    {
        if (
            !$this->sudahDisetujui() ||
            (int) $this->tenor_bulan <= 0
        ) {
            return 0;
        }

        $pokokPerAngsuran = $this->pokokBulanan();

        $pokokTerbayar = 0;

        foreach ($this->angsuran as $a) {
            if ((float) $a->jumlah_tagihan <= 0) {
                continue;
            }

            $proporsiTerbayar = max(
                0,
                min(
                    1,
                    (float) $a->jumlah_bayar /
                    (float) $a->jumlah_tagihan
                )
            );

            $pokokTerbayar += $pokokPerAngsuran
                * $proporsiTerbayar;
        }

        return round(
            max(
                0,
                (float) $this->jumlah_pinjaman
                    - $pokokTerbayar
            ),
            2
        );
    }

    /**
     * Menghitung sisa kewajiban pokok dan bunga.
     */
    public function sisaPinjaman(): float
    {
        if (!$this->sudahDisetujui()) {
            return 0;
        }

        // Gunakan jadwal angsuran yang sudah dibuat
        // agar sesuai dengan pembulatan tagihan.
        if ($this->angsuran->isNotEmpty()) {
            return (float) $this->angsuran->sum(
                fn ($a) => max(
                    0,
                    (float) $a->jumlah_tagihan
                        - (float) $a->jumlah_bayar
                )
            );
        }

        return max(
            0,
            $this->totalKewajiban()
                - $this->totalTerbayar()
        );
    }
}