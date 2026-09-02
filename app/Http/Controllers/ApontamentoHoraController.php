<?php

namespace App\Http\Controllers;

use App\Models\ApontamentoHora;
use App\Models\Configuracao;
use App\Models\Funcionario;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Apontamento de horas: horas extras (RF26, RF27) e horas por projeto (RF34, RF35).
class ApontamentoHoraController extends Controller
{
    public function index(Request $request)
    {
        $funcionarioId = $request->query('funcionario_id');
        $tipo = $request->query('tipo');

        $apontamentos = ApontamentoHora::query()
            ->with(['funcionario', 'projeto'])
            ->when($funcionarioId, fn ($q) => $q->where('funcionario_id', $funcionarioId))
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->orderByDesc('data')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $valorHora = Configuracao::valorHora();

        return view('apontamentos.index', [
            'apontamentos' => $apontamentos,
            'funcionarios' => Funcionario::orderBy('nome')->get(),
            'projetos' => Projeto::orderBy('nome')->get(),
            'funcionarioSelecionado' => $funcionarioId,
            'tipoSelecionado' => $tipo,
            'valorHora' => $valorHora,
            'totalHorasMes' => (float) ApontamentoHora::whereBetween('data', [now()->startOfMonth(), now()->endOfMonth()])->sum('quantidade_horas'),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'funcionario_id' => ['required', 'exists:funcionarios,id'],
            'projeto_id' => ['nullable', 'exists:projetos,id'],
            'data' => ['required', 'date'],
            'quantidade_horas' => ['required', 'numeric', 'min:0.25', 'max:24'],
            'tipo' => ['required', Rule::in([ApontamentoHora::TIPO_EXTRA, ApontamentoHora::TIPO_PROJETO])],
            'observacao' => ['nullable', 'string', 'max:255'],
        ]);

        // Hora de projeto exige projeto; hora extra ignora o projeto informado.
        if ($dados['tipo'] === ApontamentoHora::TIPO_PROJETO && empty($dados['projeto_id'])) {
            return back()->withErrors(['projeto_id' => 'Selecione o projeto para horas de projeto.'])->withInput();
        }

        if ($dados['tipo'] === ApontamentoHora::TIPO_EXTRA) {
            $dados['projeto_id'] = null;
        }

        ApontamentoHora::create($dados);

        return back()->with('status', 'Apontamento registrado.');
    }

    public function destroy(ApontamentoHora $apontamento)
    {
        $apontamento->delete();

        return back()->with('status', 'Apontamento removido.');
    }
}
