<?php

namespace App\Http\Controllers;

use App\Models\Projeto;

// Relatório completo de um projeto, em folha própria para impressão pelo
// navegador. Mostra custo e margem, por isso a rota é restrita a administrador
// e projetista (o funcionário não vê informação financeira em nenhuma tela).
class RelatorioProjetoController extends Controller
{
    public function show(Projeto $projeto)
    {
        $projeto->load([
            'cliente',
            'ambientes',
            // Ordem alfabética para a tabela impressa sair sempre igual.
            'materiais' => fn ($relacao) => $relacao->orderBy('nome'),
            'despesas',
            'horasTrabalhadas',
        ]);

        $custoTotal = $projeto->custoTotal();
        $valorBruto = $projeto->valor_orcamento !== null ? (float) $projeto->valor_orcamento : null;

        return view('projetos.relatorio', [
            'projeto' => $projeto,
            'custos' => [
                'materiais' => $projeto->custoMateriais(),
                'mao_de_obra' => $projeto->custoMaoDeObra(),
                'despesas' => $projeto->custoDespesas(),
                'deslocamento' => $projeto->custoDeslocamento(),
                'total' => $custoTotal,
            ],
            'totalHoras' => (float) $projeto->horasTrabalhadas->sum('quantidade_horas'),
            'valorBruto' => $valorBruto,
            // Sem orçamento aprovado não há margem a apurar, e mostrar o líquido
            // como se fosse prejuízo cheio seria enganoso.
            'valorLiquido' => $valorBruto !== null ? $valorBruto - $custoTotal : null,
            'emitidoEm' => now(),
        ]);
    }
}
