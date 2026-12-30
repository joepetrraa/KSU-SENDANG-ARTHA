<?php

namespace App\Providers;

use App\Models\ModelWeight;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Paksa URL (termasuk action form) memakai https saat lewat ngrok
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Hanya kueri bila tabelnya sudah dibuat —
        // mencegah error saat php artisan migrate / db:seed.
        if (Schema::hasTable('model_weights')) {
            View::share('modelAktif', ModelWeight::query()->latest('trained_at')->first());
        } else {
            View::share('modelAktif', null);
        }
    }
}
