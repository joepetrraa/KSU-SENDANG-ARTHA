<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anggota extends Model
{
    protected $table = 'anggota';
    protected $guarded = [];

    protected $casts = ['tanggal_bergabung' => 'date'];

    public function pinjaman(): HasMany
    {
        return $this->hasMany(Pinjaman::class);
    }
}
