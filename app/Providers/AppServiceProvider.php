<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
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

        $this->configurarLimitesDeRequisicao();
    }

    // Limites pensados para uma marcenaria com poucos usuarios
    // simultaneos. Barram abuso e forca bruta sem atrapalhar o uso normal.
    private function configurarLimitesDeRequisicao(): void
    {
        // Telas internas: limite por usuario logado.
        RateLimiter::for('autenticado', fn (Request $request) => Limit::perMinute(300)
            ->by($request->user()?->id ?: $request->ip()));

        // Login, cadastro e recuperacao de senha: limite por IP. O login ainda
        // tem o bloqueio proprio do laravel/ui (5 tentativas por e-mail e IP).
        RateLimiter::for('acesso-publico', fn (Request $request) => Limit::perMinute(20)
            ->by($request->ip()));
    }
}
