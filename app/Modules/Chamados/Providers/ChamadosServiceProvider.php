<?php

namespace App\Modules\Chamados\Providers;

use Illuminate\Support\ServiceProvider;

class ChamadosServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the Chamados module.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'chamados');
    }
}
