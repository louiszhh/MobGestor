<?php

use App\Http\Controllers\AmbienteController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\CustoController;
use App\Http\Controllers\EntradaEstoqueController;
use App\Http\Controllers\FuncionarioController;
use App\Http\Controllers\HoraExtraController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MeusProjetosController;
use App\Http\Controllers\OrcamentoController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\RelatorioProjetoController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\ProjetoMaterialController;
use App\Http\Controllers\MovimentacaoEstoqueController;
use App\Http\Controllers\SaidaEstoqueController;
use Illuminate\Support\Facades\Route;

// Ferramenta interna, sem pagina publica: a raiz so encaminha para o login ou
// para a tela inicial, conforme o usuario ja esteja autenticado ou nao.
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('home')
        : redirect()->route('login');
});

Auth::routes();

Route::middleware(['auth', 'throttle:autenticado'])->group(function () {
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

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

    // Etapa 2 do fluxo de projeto: ambientes (RF20), sempre no contexto do projeto.
    // Precisa vir antes do resource para nao conflitar com projetos/{projeto}.
    Route::get('projetos/{projeto}/ambientes', [ProjetoController::class, 'ambientes'])->name('projetos.ambientes');
    Route::post('projetos/{projeto}/ambientes', [AmbienteController::class, 'store'])->name('projetos.ambientes.store');
    Route::put('projetos/{projeto}/ambientes/{ambiente}', [AmbienteController::class, 'update'])->name('projetos.ambientes.update');
    Route::delete('projetos/{projeto}/ambientes/{ambiente}', [AmbienteController::class, 'destroy'])->name('projetos.ambientes.destroy');

    // Vinculo de materiais ao projeto (RF22-RF24), com verificacao de estoque.
    Route::post('projetos/{projeto}/materiais', [ProjetoMaterialController::class, 'store'])->name('projetos.materiais.store');
    Route::delete('projetos/{projeto}/materiais/{vinculo}', [ProjetoMaterialController::class, 'destroy'])
        ->whereNumber('vinculo')
        ->name('projetos.materiais.destroy');

    // Visao geral dos orcamentos: valor aprovado x custo total por projeto (RF40).
    Route::get('orcamentos', [OrcamentoController::class, 'index'])->name('orcamentos.index');

    // Relatorios (RF43): graficos, status dos projetos e materiais mais usados.
    Route::get('relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');

    // Custos e orcamento do projeto (RF34-RF41). Precisa vir antes do resource.
    Route::get('projetos/{projeto}/custos', [CustoController::class, 'show'])->name('projetos.custos.show');
    Route::post('projetos/{projeto}/horas', [CustoController::class, 'storeHora'])->name('projetos.horas.store');
    Route::delete('projetos/{projeto}/horas/{hora}', [CustoController::class, 'destroyHora'])->name('projetos.horas.destroy');
    Route::post('projetos/{projeto}/despesas', [CustoController::class, 'storeDespesa'])->name('projetos.despesas.store');
    Route::delete('projetos/{projeto}/despesas/{despesa}', [CustoController::class, 'destroyDespesa'])->name('projetos.despesas.destroy');

    // Relatorio do projeto para impressao. Mostra custo e margem, entao fica
    // fora do alcance do funcionario. Precisa vir antes do resource.
    Route::middleware('perfil:administrador,projetista')->group(function () {
        Route::get('projetos/{projeto}/relatorio', [RelatorioProjetoController::class, 'show'])->name('projetos.relatorio');
    });

    // Projetos vinculados a cliente (RF19, RF21).
    Route::resource('projetos', ProjetoController::class);

    // Funcionarios (RF25).
    Route::resource('funcionarios', FuncionarioController::class)->except('show');

    // Horas extras (RF26) com valor calculado automaticamente (RF27).
    Route::get('horas-extras', [HoraExtraController::class, 'index'])->name('horas-extras.index');
    Route::post('horas-extras', [HoraExtraController::class, 'store'])->name('horas-extras.store');
    Route::delete('horas-extras/{horaExtra}', [HoraExtraController::class, 'destroy'])->name('horas-extras.destroy');

    // Configuracoes gerais (valor da hora, usado no calculo de RF27).
    Route::get('configuracoes', [ConfiguracaoController::class, 'index'])->name('configuracoes.index');
    Route::put('configuracoes', [ConfiguracaoController::class, 'update'])->name('configuracoes.update');

    // Visao do funcionario: seus projetos ativos (RF28) e materiais em leitura (RF29).
    Route::middleware('perfil:funcionario,administrador')->group(function () {
        Route::get('meus-projetos', [MeusProjetosController::class, 'index'])->name('meus-projetos.index');
        Route::get('meus-projetos/{projeto}', [MeusProjetosController::class, 'show'])->name('meus-projetos.show');
    });

    // Checklist digital de producao por projeto (RF30-RF33).
    Route::get('producao', [ChecklistController::class, 'index'])->name('producao.index');
    Route::get('producao/{projeto}', [ChecklistController::class, 'show'])->name('producao.show');
    Route::post('producao/{projeto}/itens', [ChecklistController::class, 'storeItem'])->name('producao.itens.store');
    Route::patch('producao/{projeto}/itens/{item}', [ChecklistController::class, 'marcar'])->name('producao.itens.marcar');
    Route::delete('producao/{projeto}/itens/{item}', [ChecklistController::class, 'destroyItem'])->name('producao.itens.destroy');
});
