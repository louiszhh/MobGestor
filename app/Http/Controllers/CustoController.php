<?php

namespace App\Http\Controllers;

use App\Models\Despesa;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Custos e orçamento de um projeto (RF36 a RF41), protótipo 07. Todos os totais
// são calculados ao vivo pelos métodos do model Projeto, nada é persistido.
class CustoController extends Controller
{
    public function show(Projeto $projeto)
    {
        $projeto->load(['cliente', 'despesas', 'materiais']);

        $materiais = $projeto->custoMateriais();
        $despesas = $projeto->custoDespesas();

        return view('custos.show', [
            'projeto' => $projeto,
            'tiposDespesa' => Despesa::TIPOS,
            'custos' => [
                'materiais' => $materiais,
                'despesas' => $despesas,
                'deslocamento' => $projeto->custoDeslocamento(),
                'total' => $materiais + $despesas,
            ],
        ]);
    }

    public function storeDespesa(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Despesa::TIPOS))],
            'descricao' => ['nullable', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0'],
        ]);

        $projeto->despesas()->create($dados);

        return back()->with('status', 'Despesa registrada.');
    }

    public function destroyDespesa(Projeto $projeto, Despesa $despesa)
    {
        abort_unless($despesa->projeto_id === $projeto->id, 404);

        $despesa->delete();

        return back()->with('status', 'Despesa removida.');
    }
}
