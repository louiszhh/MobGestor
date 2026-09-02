<?php

use App\Http\Controllers\AmbienteController;
use App\Http\Controllers\ApontamentoHoraController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\CustoController;
use App\Http\Controllers\EntradaEstoqueController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\FuncionarioController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MovimentacaoEstoqueController;
use App\Http\Controllers\OrcamentoController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\ProjetoMaterialController;
use App\Http\Controllers\RelatorioController;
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

    // Funcionarios (RF25).
    Route::resource('funcionarios', FuncionarioController::class)->except('show');

    // Apontamento de horas: extras (RF26-RF27) e por projeto (RF34-RF35).
    Route::get('apontamentos', [ApontamentoHoraController::class, 'index'])->name('apontamentos.index');
    Route::post('apontamentos', [ApontamentoHoraController::class, 'store'])->name('apontamentos.store');
    Route::delete('apontamentos/{apontamento}', [ApontamentoHoraController::class, 'destroy'])->name('apontamentos.destroy');

    // Producao / Checklist (RF30 a RF33).
    Route::get('producao', [ChecklistController::class, 'index'])->name('producao.index');
    Route::get('projetos/{projeto}/checklist', [ChecklistController::class, 'show'])->name('projetos.checklist');
    Route::post('projetos/{projeto}/checklist', [ChecklistController::class, 'storeItem'])->name('projetos.checklist.itens.store');
    Route::post('projetos/{projeto}/checklist/{item}/marcar', [ChecklistController::class, 'marcar'])->name('projetos.checklist.itens.marcar');
    Route::delete('projetos/{projeto}/checklist/{item}', [ChecklistController::class, 'destroyItem'])->name('projetos.checklist.itens.destroy');

    // Configuracoes gerais.
    Route::get('configuracoes', [ConfiguracaoController::class, 'index'])->name('configuracoes.index');
    Route::put('configuracoes', [ConfiguracaoController::class, 'update'])->name('configuracoes.update');

    // Visao de estoque (protótipo 08), reaproveita os dados de Materiais.
    Route::get('estoque', [EstoqueController::class, 'index'])->name('estoque.index');

    // Relatorios (RF43).
    Route::get('relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');

    // Orcamento e custos por projeto (RF36 a RF41).
    Route::get('orcamentos', [OrcamentoController::class, 'index'])->name('orcamentos.index');
    Route::get('projetos/{projeto}/custos', [CustoController::class, 'show'])->name('projetos.custos');
    Route::post('projetos/{projeto}/despesas', [CustoController::class, 'storeDespesa'])->name('projetos.despesas.store');
    Route::delete('projetos/{projeto}/despesas/{despesa}', [CustoController::class, 'destroyDespesa'])->name('projetos.despesas.destroy');
    Route::post('projetos/{projeto}/fita', [CustoController::class, 'storeFita'])->name('projetos.fita.store');
    Route::delete('projetos/{projeto}/fita/{calculo}', [CustoController::class, 'destroyFita'])->name('projetos.fita.destroy');
});
