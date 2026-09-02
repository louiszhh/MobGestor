<?php

namespace App\Http\Controllers;

use App\Models\ApontamentoHora;
use App\Models\Configuracao;
use App\Models\DespesaProjeto;
use App\Models\Material;
use App\Models\Projeto;
use Illuminate\Support\Carbon;

// Dashboard com indicadores e graficos (RF42, RF43).
class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $inicioMes = now()->startOfMonth();
        $fimMes = now()->endOfMonth();

        $custoMaoDeObraMes = (float) ApontamentoHora::whereBetween('data', [$inicioMes, $fimMes])->sum('quantidade_horas') * Configuracao::valorHora();
        $despesasMes = (float) DespesaProjeto::whereBetween('data', [$inicioMes, $fimMes])->sum('valor');

        return view('home', [
            'indicadores' => [
                'projetos_andamento' => Projeto::where('status', 'em_andamento')->count(),
                'orcamentos_pendentes' => Projeto::where('status', 'orcamento')->count(),
                'materiais_estoque_baixo' => Material::whereColumn('estoque_atual', '<=', 'estoque_minimo')->count(),
                'custo_total_mes' => $custoMaoDeObraMes + $despesasMes,
            ],
            'graficoFaturamento' => $this->faturamentoUltimosMeses(),
            'graficoCustos' => $this->distribuicaoCustos(),
            'projetosRecentes' => Projeto::with('cliente')->latest()->take(6)->get(),
            'alertasEstoque' => Material::whereColumn('estoque_atual', '<=', 'estoque_minimo')->orderBy('estoque_atual')->take(5)->get(),
        ]);
    }

    // RF43: faturamento (valor de orcamento aprovado) por mes, ultimos 6 meses.
    private function faturamentoUltimosMeses(): array
    {
        $meses = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));

        $valores = $meses->map(function (Carbon $mes) {
            $total = Projeto::whereNotNull('valor_orcamento')
                ->whereYear('data_inicio', $mes->year)
                ->whereMonth('data_inicio', $mes->month)
                ->sum('valor_orcamento');

            return [
                'rotulo' => $mes->translatedFormat('M/y'),
                'valor' => (float) $total,
            ];
        });

        return [
            'rotulos' => $valores->pluck('rotulo')->all(),
            'valores' => $valores->pluck('valor')->all(),
        ];
    }

    // RF43: distribuicao de custos por categoria (materiais, mao de obra, frete, outros).
    private function distribuicaoCustos(): array
    {
        $projetos = Projeto::with(['materiais', 'apontamentos', 'despesas'])->get();

        $materiais = (float) $projetos->sum(fn (Projeto $p) => $p->custoMateriais());
        $maoDeObra = (float) $projetos->sum(fn (Projeto $p) => $p->custoMaoDeObra());
        $frete = (float) DespesaProjeto::whereIn('tipo', DespesaProjeto::TIPOS_DESLOCAMENTO)->sum('valor');
        $outros = (float) DespesaProjeto::whereNotIn('tipo', DespesaProjeto::TIPOS_DESLOCAMENTO)->sum('valor');

        return [
            'rotulos' => ['Materiais', 'Mão de obra', 'Frete', 'Outros custos'],
            'valores' => [$materiais, $maoDeObra, $frete, $outros],
        ];
    }
}
