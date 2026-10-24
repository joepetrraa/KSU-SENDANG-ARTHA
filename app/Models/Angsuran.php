<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Angsuran extends Model
{
    protected $table = 'angsuran';
    protected $guarded = [];

    protected $casts = ['jatuh_tempo' => 'date', 'tanggal_bayar' => 'date'];

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(Pinjaman::class);
    }

    /** Dianggap bermasalah bila dibayar melewati jatuh tempo, atau belum dibayar & sudah lewat tempo. */
    public function telat(): bool
    {
        if ($this->tanggal_bayar) {
            return $this->tanggal_bayar->gt($this->jatuh_tempo);
        }

        return $this->jatuh_tempo->isPast() && $this->jumlah_bayar < $this->jumlah_tagihan;
    }
}
