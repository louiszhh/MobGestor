<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use App\Models\Despesa;
use App\Models\HoraTrabalhada;
use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Models\Projeto;
use App\Support\GraficosDashboard;
use Illuminate\Support\Facades\DB;

// Dashboard com indicadores gerais (RF42) e gráficos (RF43).
class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('home', [
            'indicadores' => [
                'projetos_andamento' => Projeto::whereIn('status', ['producao', 'montagem'])->count(),
                'orcamentos_pendentes' => Projeto::where('status', 'orcamento')->count(),
                'materiais_estoque_baixo' => Material::estoqueEmAlerta()->count(),
                'custo_total_mes' => $this->custoTotalDoMes(),
            ],
            'projetosRecentes' => Projeto::with('cliente')->latest()->take(6)->get(),
            'alertasEstoque' => Material::estoqueEmAlerta()->orderBy('estoque_atual')->take(5)->get(),
            'graficoFaturamento' => GraficosDashboard::faturamentoUltimosMeses(),
            'graficoCustos' => GraficosDashboard::distribuicaoCustos(),
        ]);
    }

    // Custo do mês atual somando despesas registradas, mão de obra apontada e
    // valor das entradas de estoque. Definição de apoio para o RF42, que não
    // detalha a composição.
    private function custoTotalDoMes(): float
    {
        $inicio = now()->startOfMonth();
        $fim = now()->endOfMonth();

        $despesas = (float) Despesa::whereBetween('created_at', [$inicio, $fim])->sum('valor');

        $maoDeObra = (float) HoraTrabalhada::whereBetween('data', [$inicio, $fim])->sum('quantidade_horas')
            * Configuracao::valorHora();

        $entradas = (float) MovimentacaoEstoque::query()
            ->where('movimentacoes_estoque.tipo', MovimentacaoEstoque::TIPO_ENTRADA)
            ->whereBetween('movimentacoes_estoque.created_at', [$inicio, $fim])
            ->join('materiais', 'materiais.id', '=', 'movimentacoes_estoque.material_id')
            ->sum(DB::raw('movimentacoes_estoque.quantidade * materiais.custo_unitario'));

        return $despesas + $maoDeObra + $entradas;
    }
}
