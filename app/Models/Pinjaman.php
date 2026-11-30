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

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_keputusan' => 'date',
        'jaminan' => 'boolean',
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
     * Memeriksa apakah pengajuan masih menunggu keputusan.
     */
    public function menungguPersetujuan(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    /**
     * Memeriksa apakah pinjaman sudah disetujui dan berjalan.
     */
    public function sudahDisetujui(): bool
    {
        return in_array($this->status, [
            self::STATUS_BERJALAN,
            self::STATUS_LUNAS,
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
     * Angsuran bulanan:
     * plafon + bunga flat total, dibagi tenor.
     */
    public function angsuranBulanan(): float
    {
        if ($this->tenor_bulan <= 0) {
            return 0;
        }

        return (float) $this->jumlah_pinjaman
            * (1 + (float) $this->bunga_persen / 100)
            / $this->tenor_bulan;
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
            ->where('jatuh_tempo', '<', now()->startOfDay())
            ->sum(fn ($a) => max(
                0,
                (float) $a->jumlah_tagihan - (float) $a->jumlah_bayar
            ));
    }

    /**
     * Hari keterlambatan terlama dari angsuran belum lunas.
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
                ->startOfDay()
                ->diffInDays(now()->startOfDay())
            : 0;
    }

    /**
     * Alias untuk kebutuhan perhitungan COL otomatis.
     */
    public function hariTerlambat(): int
    {
        return $this->hariTelatTerlama();
    }

    /**
     * Menentukan kolektibilitas otomatis.
     *
     * Aturan awal harus disesuaikan dengan kebijakan koperasi.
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
     * Perkiraan sisa pokok pinjaman.
     *
     * Asumsi pokok dibayar merata setiap bulan dan
     * pembayaran parsial dialokasikan proporsional.
     */
    public function sisaPokok(): float
    {
        if (!$this->sudahDisetujui() || $this->tenor_bulan <= 0) {
            return 0;
        }

        $pokokPerAngsuran =
            (float) $this->jumlah_pinjaman / $this->tenor_bulan;

        $sisaPokok = 0;

        foreach ($this->angsuran as $a) {
            if ((float) $a->jumlah_tagihan <= 0) {
                continue;
            }

            $proporsiTerbayar = min(
                1,
                (float) $a->jumlah_bayar /
                (float) $a->jumlah_tagihan
            );

            $sisaPokok += $pokokPerAngsuran
                * (1 - $proporsiTerbayar);
        }

        return round($sisaPokok, 2);
    }

    /**
     * Perkiraan sisa kewajiban pokok dan bunga.
     */
    public function sisaPinjaman(): float
    {
        if (!$this->sudahDisetujui()) {
            return 0;
        }

        $total = (float) $this->jumlah_pinjaman
            * (1 + (float) $this->bunga_persen / 100);

        return max(
            0,
            $total - (float) $this->angsuran->sum('jumlah_bayar')
        );
    }
}
