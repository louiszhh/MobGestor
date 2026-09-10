<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Models\Projeto;
use App\Support\GraficosDashboard;
use Illuminate\Support\Facades\DB;

// Relatórios (protótipo 09): reaproveita os gráficos do dashboard e acrescenta
// a contagem de projetos por status e os materiais mais utilizados.
class RelatorioController extends Controller
{
    public function index()
    {
        return view('relatorios.index', [
            'graficoFaturamento' => GraficosDashboard::faturamentoUltimosMeses(),
            'graficoCustos' => GraficosDashboard::distribuicaoCustos(),
            'statusProjetos' => $this->contagemPorStatus(),
            'topMateriais' => $this->materiaisMaisUtilizados(),
        ]);
    }

    // Quantidade de projetos em cada status, na ordem do ciclo de vida.
    private function contagemPorStatus(): array
    {
        $contagem = Projeto::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(Projeto::STATUS)
            ->map(fn (string $rotulo, string $chave) => [
                'rotulo' => $rotulo,
                'total' => (int) ($contagem[$chave] ?? 0),
            ])
            ->values()
            ->all();
    }

    // Top 5 materiais por quantidade total em saídas de estoque.
    private function materiaisMaisUtilizados()
    {
        return Material::query()
            ->select('materiais.*')
            ->selectRaw('sum(movimentacoes_estoque.quantidade) as quantidade_saida')
            ->join('movimentacoes_estoque', function ($join) {
                $join->on('movimentacoes_estoque.material_id', '=', 'materiais.id')
                    ->where('movimentacoes_estoque.tipo', '=', MovimentacaoEstoque::TIPO_SAIDA);
            })
            ->groupBy('materiais.id')
            ->orderByDesc('quantidade_saida')
            ->take(5)
            ->get();
    }
}
