<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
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
        // Paginacao renderizada com o markup do Bootstrap 5.
        Paginator::useBootstrapFive();

        // IDs nas URLs so aceitam numeros. Sem isso, /projetos/abc chega ao
        // Postgres comparando texto com bigint e vira erro 500 em vez de 404.
        Route::patterns(array_fill_keys([
            'material', 'cliente', 'projeto', 'ambiente', 'funcionario',
            'hora', 'horaExtra', 'despesa', 'item', 'vinculo',
        ], '[0-9]+'));

        // Mensagem de "decimal:0,N" mostra so o maximo de casas (N).
        Validator::replacer('decimal', fn (string $mensagem, string $atributo, string $regra, array $parametros) => str_replace(':decimal', (string) end($parametros), $mensagem));
    }
}
