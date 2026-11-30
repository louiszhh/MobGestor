<?php

namespace App\Http\Controllers;

use App\Models\Despesa;
use App\Models\Funcionario;
use App\Models\HoraTrabalhada;
use App\Models\Projeto;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Custos e orçamento de um projeto (RF34 a RF41), protótipo 07. Todos os totais
// são calculados ao vivo pelos métodos do model Projeto, nada é persistido.
class CustoController extends Controller
{
    public function show(Projeto $projeto)
    {
        $projeto->load(['cliente', 'despesas', 'materiais', 'horasTrabalhadas.funcionario']);

        $materiais = $projeto->custoMateriais();
        $maoDeObra = $projeto->custoMaoDeObra();
        $despesas = $projeto->custoDespesas();

        return view('custos.show', [
            'projeto' => $projeto,
            'tiposDespesa' => Despesa::TIPOS,
            'funcionarios' => Funcionario::orderBy('nome')->get(),
            'custos' => [
                'materiais' => $materiais,
                'mao_de_obra' => $maoDeObra,
                'despesas' => $despesas,
                'deslocamento' => $projeto->custoDeslocamento(),
                'total' => $materiais + $maoDeObra + $despesas,
            ],
        ]);
    }

    public function storeHora(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'funcionario_id' => ['bail', 'required', 'integer', 'exists:funcionarios,id'],
            'data' => ['required', ...LimitesValidacao::data()],
            'quantidade_horas' => ['required', 'numeric', 'min:0.25', 'max:24', 'decimal:0,2'],
        ]);

        $projeto->horasTrabalhadas()->create($dados);

        return back()->with('status', 'Horas trabalhadas registradas.');
    }

    public function destroyHora(Projeto $projeto, HoraTrabalhada $hora)
    {
        abort_unless($hora->projeto_id === $projeto->id, 404);

        $hora->delete();

        return back()->with('status', 'Registro de horas removido.');
    }

    public function storeDespesa(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'tipo' => ['required', 'string', Rule::in(array_keys(Despesa::TIPOS))],
            'descricao' => ['nullable', 'string', 'max:'.LimitesValidacao::TEXTO],
            'valor' => ['required', ...LimitesValidacao::valor()],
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
