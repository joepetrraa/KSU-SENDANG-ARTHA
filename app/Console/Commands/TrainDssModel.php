<?php

namespace App\Console\Commands;

use App\Services\Dss\RiskEngine;
use Illuminate\Console\Command;
use RuntimeException;

class TrainDssModel extends Command
{
    protected $signature = 'dss:train';
    protected $description = 'Melatih model prediksi gagal bayar dari data historis pinjaman';

    public function handle(RiskEngine $engine): int
    {
        try {
            $this->info('Melatih model regresi logistik dari data historis…');
            $model = $engine->train();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Selesai. Akurasi data latih: ' . round($model->accuracy * 100, 1) . '%');
        $this->line('Bobot fitur (positif = menaikkan risiko):');
        foreach ($model->features as $i => $fitur) {
            $this->line(sprintf('  %-22s %+.3f', $fitur, $model->weights[$i]));
        }

        return self::SUCCESS;
    }
}
