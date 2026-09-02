<?php

namespace App\Http\Controllers;

use App\Models\CalculoFita;
use App\Models\DespesaProjeto;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Custos e orcamento de um projeto (RF36 a RF41), protótipo 07.
class CustoController extends Controller
{
    public function show(Projeto $projeto)
    {
        $projeto->load(['despesas', 'calculosFita', 'apontamentos', 'materiais']);

        $materiais = $projeto->custoMateriais();
        $maoDeObra = $projeto->custoMaoDeObra();
        $despesas = $projeto->custoDespesas();
        $total = $materiais + $maoDeObra + $despesas;

        return view('custos.show', [
            'projeto' => $projeto,
            'tiposDespesa' => DespesaProjeto::TIPOS,
            'custos' => [
                'materiais' => $materiais,
                'mao_de_obra' => $maoDeObra,
                'deslocamento' => $projeto->custoDeslocamento(),
                'despesas' => $despesas,
                'total' => $total,
            ],
        ]);
    }

    public function storeDespesa(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(DespesaProjeto::TIPOS))],
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0'],
            'data' => ['nullable', 'date'],
        ]);

        $projeto->despesas()->create($dados);

        return back()->with('status', 'Despesa registrada.');
    }

    public function destroyDespesa(Projeto $projeto, DespesaProjeto $despesa)
    {
        abort_unless($despesa->projeto_id === $projeto->id, 404);

        $despesa->delete();

        return back()->with('status', 'Despesa removida.');
    }

    public function storeFita(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'descricao' => ['nullable', 'string', 'max:255'],
            'comprimento_mm' => ['required', 'integer', 'min:1'],
            'largura_mm' => ['required', 'integer', 'min:1'],
            'quantidade_pecas' => ['required', 'integer', 'min:1'],
            'lados_com_fita' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        $dados['metragem_calculada'] = CalculoFita::calcularMetragem(
            $dados['comprimento_mm'],
            $dados['largura_mm'],
            $dados['quantidade_pecas'],
            $dados['lados_com_fita'],
        );

        $projeto->calculosFita()->create($dados);

        return back()->with('status', 'Cálculo de fita salvo: '.($dados['metragem_calculada'] + 0).' m.');
    }

    public function destroyFita(Projeto $projeto, CalculoFita $calculo)
    {
        abort_unless($calculo->projeto_id === $projeto->id, 404);

        $calculo->delete();

        return back()->with('status', 'Cálculo de fita removido.');
    }
}
