<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Angsuran extends Model
{
    protected $table = 'angsuran';

    protected $guarded = [];

    protected $casts = [
        'jatuh_tempo'   => 'date',
        'tanggal_bayar' => 'date',
    ];

    /**
     * Relasi angsuran dengan pinjaman.
     */
    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(Pinjaman::class);
    }

    /**
     * Menghitung sisa tagihan angsuran.
     */
    public function sisaTagihan(): float
    {
        return max(
            0.0,
            (float) $this->jumlah_tagihan -
            (float) $this->jumlah_bayar
        );
    }

    /**
     * Memeriksa apakah angsuran sudah lunas.
     */
    public function sudahLunas(): bool
    {
        return $this->sisaTagihan() <= 0;
    }

    /**
     * Memeriksa apakah angsuran
     * sudah melewati tanggal jatuh tempo.
     *
     * Angsuran yang jatuh tempo hari ini
     * belum dianggap terlambat.
     */
    public function lewatJatuhTempo(): bool
    {
        if (!$this->jatuh_tempo) {
            return false;
        }

        return $this->jatuh_tempo
            ->copy()
            ->startOfDay()
            ->lt(now()->startOfDay());
    }

    /**
     * Menghitung jumlah tunggakan aktif.
     *
     * Angsuran yang belum jatuh tempo
     * tidak termasuk tunggakan.
     */
    public function tunggakan(): float
    {
        if (!$this->lewatJatuhTempo()) {
            return 0.0;
        }

        return $this->sisaTagihan();
    }

    /**
     * Menghitung hari keterlambatan aktif.
     *
     * Angsuran yang sudah lunas tidak memiliki
     * keterlambatan aktif.
     *
     * Digunakan untuk kolektibilitas pinjaman.
     */
    public function hariTerlambat(): int
    {
        if (
            !$this->jatuh_tempo ||
            $this->sudahLunas() ||
            !$this->lewatJatuhTempo()
        ) {
            return 0;
        }

        $jatuhTempo = $this->jatuh_tempo
            ->copy()
            ->startOfDay();

        $hariIni = now()->startOfDay();

        return max(
            0,
            (int) $jatuhTempo->diffInDays($hariIni)
        );
    }

    /**
     * Menghitung hari keterlambatan historis.
     *
     * Jika sudah lunas, keterlambatan dihitung
     * sampai tanggal pembayaran.
     *
     * Jika belum lunas, keterlambatan dihitung
     * sampai hari ini.
     */
    public function hariTelatHistoris(): int
    {
        if (!$this->jatuh_tempo) {
            return 0;
        }

        if (!$this->sudahLunas()) {
            return $this->hariTerlambat();
        }

        if (!$this->tanggal_bayar) {
            return 0;
        }

        $jatuhTempo = $this->jatuh_tempo
            ->copy()
            ->startOfDay();

        $tanggalBayar = $this->tanggal_bayar
            ->copy()
            ->startOfDay();

        if ($tanggalBayar->lte($jatuhTempo)) {
            return 0;
        }

        return max(
            0,
            (int) $jatuhTempo->diffInDays(
                $tanggalBayar
            )
        );
    }

    /**
     * Angsuran dianggap bermasalah apabila:
     *
     * 1. Belum lunas dan melewati jatuh tempo.
     * 2. Dibayar lunas setelah jatuh tempo.
     *
     * Digunakan untuk riwayat keterlambatan.
     */
    public function telat(): bool
    {
        return $this->hariTelatHistoris() > 0;
    }
}