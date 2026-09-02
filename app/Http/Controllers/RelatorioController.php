<?php

namespace App\Http\Controllers;

use App\Models\DespesaProjeto;
use App\Models\Material;
use App\Models\Projeto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Relatórios (protótipo 09): faturamento, distribuição de custos, status dos
// projetos e materiais mais utilizados. Reaproveita os agregados do dashboard.
class RelatorioController extends Controller
{
    public function index()
    {
        return view('relatorios.index', [
            'graficoFaturamento' => $this->faturamentoUltimosMeses(),
            'graficoCustos' => $this->distribuicaoCustos(),
            'statusProjetos' => $this->statusProjetos(),
            'topMateriais' => $this->materiaisMaisUtilizados(),
        ]);
    }

    private function faturamentoUltimosMeses(): array
    {
        $meses = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));

        $valores = $meses->map(function (Carbon $mes) {
            return [
                'rotulo' => $mes->translatedFormat('M/y'),
                'valor' => (float) Projeto::whereNotNull('valor_orcamento')
                    ->whereYear('data_inicio', $mes->year)
                    ->whereMonth('data_inicio', $mes->month)
                    ->sum('valor_orcamento'),
            ];
        });

        return [
            'rotulos' => $valores->pluck('rotulo')->all(),
            'valores' => $valores->pluck('valor')->all(),
        ];
    }

    private function distribuicaoCustos(): array
    {
        $projetos = Projeto::with(['materiais', 'apontamentos', 'despesas'])->get();

        return [
            'rotulos' => ['Materiais', 'Mão de obra', 'Frete', 'Outros custos'],
            'valores' => [
                (float) $projetos->sum(fn (Projeto $p) => $p->custoMateriais()),
                (float) $projetos->sum(fn (Projeto $p) => $p->custoMaoDeObra()),
                (float) DespesaProjeto::whereIn('tipo', DespesaProjeto::TIPOS_DESLOCAMENTO)->sum('valor'),
                (float) DespesaProjeto::whereNotIn('tipo', DespesaProjeto::TIPOS_DESLOCAMENTO)->sum('valor'),
            ],
        ];
    }

    private function statusProjetos(): array
    {
        $contagem = Projeto::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(Projeto::STATUS)
            ->map(fn ($rotulo, $chave) => ['rotulo' => $rotulo, 'total' => (int) ($contagem[$chave] ?? 0)])
            ->values()
            ->all();
    }

    private function materiaisMaisUtilizados()
    {
        return Material::query()
            ->select('materiais.*')
            ->selectRaw('coalesce(sum(projeto_material.quantidade_prevista), 0) as quantidade_usada')
            ->leftJoin('projeto_material', 'projeto_material.material_id', '=', 'materiais.id')
            ->groupBy('materiais.id')
            ->orderByDesc('quantidade_usada')
            ->take(5)
            ->get();
    }
}
