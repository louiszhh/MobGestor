<?php

use App\Http\Controllers\AmbienteController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\EntradaEstoqueController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MovimentacaoEstoqueController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\ProjetoMaterialController;
use App\Http\Controllers\SaidaEstoqueController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    // Entrada de estoque (RF11 + RF14) para material ja cadastrado, precisa vir
    // antes do resource para nao conflitar com a rota de edicao de materiais.
    Route::get('materiais/entrada', [EntradaEstoqueController::class, 'create'])->name('materiais.entrada.create');
    Route::post('materiais/entrada', [EntradaEstoqueController::class, 'store'])->name('materiais.entrada.store');

    // Saida de estoque (RF12) para material ja cadastrado.
    Route::get('materiais/saida', [SaidaEstoqueController::class, 'create'])->name('materiais.saida.create');
    Route::post('materiais/saida', [SaidaEstoqueController::class, 'store'])->name('materiais.saida.store');

    // Historico de movimentacoes de estoque (RF16).
    Route::get('materiais/movimentacoes', [MovimentacaoEstoqueController::class, 'index'])->name('materiais.movimentacoes.index');

    // Materiais (RF01 a RF10) - tabela unica, filtrada por categoria.
    Route::resource('materiais', MaterialController::class)
        ->parameters(['materiais' => 'material'])
        ->except('show');

    // Clientes (RF18).
    Route::resource('clientes', ClienteController::class)->except('show');

    // Projetos (RF19 a RF24). A etapa 2 do cadastro (ambientes) tem rota propria.
    Route::get('projetos/{projeto}/ambientes', [ProjetoController::class, 'ambientes'])->name('projetos.ambientes');
    Route::resource('projetos', ProjetoController::class);

    // Ambientes e materiais sempre no contexto de um projeto.
    Route::post('projetos/{projeto}/ambientes', [AmbienteController::class, 'store'])->name('projetos.ambientes.store');
    Route::put('projetos/{projeto}/ambientes/{ambiente}', [AmbienteController::class, 'update'])->name('projetos.ambientes.update');
    Route::delete('projetos/{projeto}/ambientes/{ambiente}', [AmbienteController::class, 'destroy'])->name('projetos.ambientes.destroy');

    Route::post('projetos/{projeto}/materiais', [ProjetoMaterialController::class, 'store'])->name('projetos.materiais.store');
    Route::delete('projetos/{projeto}/materiais/{material}', [ProjetoMaterialController::class, 'destroy'])->name('projetos.materiais.destroy');
});
