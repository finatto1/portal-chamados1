<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // URLs em português nas rotas resource: /ti/equipamentos/novo e /ti/equipamentos/{id}/editar
        Route::resourceVerbs(['create' => 'novo', 'edit' => 'editar']);
    }
}
