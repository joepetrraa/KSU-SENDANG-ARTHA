<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelWeight extends Model
{
    protected $table = 'model_weights';
    protected $guarded = [];

    protected $casts = [
        'features' => 'array',
        'weights'  => 'array',
        'means'    => 'array',
        'stds'     => 'array',
        'trained_at' => 'datetime',
    ];
}
