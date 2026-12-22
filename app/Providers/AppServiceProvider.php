<?php

namespace App\Providers;

use App\Modules\Configuracion\Services\ConsultaCuentasPersonal;
use App\Modules\Personal\Contracts\CuentasPersonal;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CuentasPersonal::class, ConsultaCuentasPersonal::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();
    }
}
