<?php

namespace App\Support;

use App\Models\Projeto;
use Illuminate\Support\Carbon;

// Agregados dos gráficos de faturamento e distribuição de custos (RF43),
// reaproveitados pelo dashboard e pela tela de relatórios.
class GraficosDashboard
{
    // Faturamento dos últimos 6 meses: soma de valor_orcamento dos projetos
    // concluídos em cada mês. É uma aproximação pelo orçamento aprovado, o
    // sistema não controla pagamento real do cliente.
    public static function faturamentoUltimosMeses(): array
    {
        $linhas = collect(range(5, 0))
            ->map(fn (int $i) => now()->startOfMonth()->subMonths($i))
            ->map(function (Carbon $mes) {
                $total = Projeto::query()
                    ->whereNotNull('concluido_em')
                    ->whereNotNull('valor_orcamento')
                    ->whereYear('concluido_em', $mes->year)
                    ->whereMonth('concluido_em', $mes->month)
                    ->sum('valor_orcamento');

                // Mês abreviado em português (locale pt_BR), ex. "set/26".
                return ['rotulo' => $mes->translatedFormat('M/y'), 'valor' => (float) $total];
            });

        return [
            'rotulos' => $linhas->pluck('rotulo')->all(),
            'valores' => $linhas->pluck('valor')->all(),
        ];
    }

    // Distribuição do custo total por categoria, somando todos os projetos.
    public static function distribuicaoCustos(): array
    {
        $projetos = Projeto::with(['materiais', 'horasTrabalhadas', 'despesas'])->get();

        return [
            'rotulos' => ['Materiais', 'Mão de obra', 'Despesas'],
            'valores' => [
                (float) $projetos->sum(fn (Projeto $projeto) => $projeto->custoMateriais()),
                (float) $projetos->sum(fn (Projeto $projeto) => $projeto->custoMaoDeObra()),
                (float) $projetos->sum(fn (Projeto $projeto) => $projeto->custoDespesas()),
            ],
        ];
    }
}
