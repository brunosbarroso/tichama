<?php

namespace App\Modules\Checklist\Providers;

use App\Modules\Checklist\Services\ChecklistService;
use Illuminate\Support\ServiceProvider;

class ChecklistServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(ChecklistService::class);
    }

    /**
     * Bootstrap the Checklist module.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'checklist');
    }
}
