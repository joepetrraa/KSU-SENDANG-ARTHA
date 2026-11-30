<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Anggota extends Model
{
    protected $table = 'anggota';

    protected $guarded = [];

    protected $casts = [
        'tanggal_bergabung' => 'date',
    ];

    public function pinjaman(): HasMany
    {
        return $this->hasMany(Pinjaman::class, 'anggota_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'anggota_id');
    }
}
