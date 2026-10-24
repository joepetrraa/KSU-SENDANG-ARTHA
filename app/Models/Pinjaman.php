<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pinjaman extends Model
{
    protected $table = 'pinjaman';
    protected $guarded = [];

    protected $casts = ['tanggal_mulai' => 'date', 'jaminan' => 'boolean'];

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function angsuran(): HasMany
    {
        return $this->hasMany(Angsuran::class);
    }

    /** Angsuran bulanan: plafon + bunga flat, dibagi tenor. */
    public function angsuranBulanan(): float
    {
        return $this->jumlah_pinjaman * (1 + (float) $this->bunga_persen / 100) / $this->tenor_bulan;
    }

    /** Total angsuran yang sudah lewat jatuh tempo tetapi belum dibayar penuh. */
    public function tunggakan(): int
    {
        return (int) $this->angsuran
            ->where('jatuh_tempo', '<', now()->startOfDay())
            ->sum(fn ($a) => max(0, $a->jumlah_tagihan - $a->jumlah_bayar));
    }

    /** Hari keterlambatan terlama, dihitung dari angsuran belum dibayar yang paling awal. */
    public function hariTelatTerlama(): int
    {
        $palingAwal = $this->angsuran
            ->filter(fn ($a) => $a->jatuh_tempo->isPast() && $a->jumlah_bayar < $a->jumlah_tagihan)
            ->sortBy('jatuh_tempo')
            ->first();

        return $palingAwal ? max(0, (int) $palingAwal->jatuh_tempo->diffInDays(now())) : 0;
    }

    /** Perkiraan sisa kewajiban (pokok + bunga) yang belum tertagih. */
    public function sisaPinjaman(): float
    {
        $total = $this->jumlah_pinjaman * (1 + (float) $this->bunga_persen / 100);

        return max(0, $total - $this->angsuran->sum('jumlah_bayar'));
    }
}
