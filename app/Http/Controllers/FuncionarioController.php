<?php

namespace App\Http\Controllers;

use App\Models\Funcionario;
use Illuminate\Http\Request;

// Cadastro de funcionarios (RF25).
class FuncionarioController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->query('busca');

        $funcionarios = Funcionario::query()
            ->when($busca, fn ($q) => $q->where('nome', 'ilike', '%'.$busca.'%'))
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('funcionarios.index', [
            'funcionarios' => $funcionarios,
            'busca' => $busca,
            'totais' => [
                'total' => Funcionario::count(),
                'ativos' => Funcionario::where('ativo', true)->count(),
                'inativos' => Funcionario::where('ativo', false)->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('funcionarios.create');
    }

    public function store(Request $request)
    {
        Funcionario::create($this->dadosValidados($request));

        return redirect()
            ->route('funcionarios.index')
            ->with('status', 'Funcionário cadastrado com sucesso.');
    }

    public function edit(Funcionario $funcionario)
    {
        return view('funcionarios.edit', ['funcionario' => $funcionario]);
    }

    public function update(Request $request, Funcionario $funcionario)
    {
        $funcionario->update($this->dadosValidados($request));

        return redirect()
            ->route('funcionarios.index')
            ->with('status', 'Funcionário atualizado com sucesso.');
    }

    public function destroy(Funcionario $funcionario)
    {
        $funcionario->delete();

        return redirect()
            ->route('funcionarios.index')
            ->with('status', 'Funcionário excluído.');
    }

    private function dadosValidados(Request $request): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'funcao' => ['nullable', 'string', 'max:255'],
            // Foto opcional por URL; o upload de arquivo fica para depois.
            'foto' => ['nullable', 'url', 'max:500'],
        ]);

        $dados['ativo'] = $request->boolean('ativo');

        return $dados;
    }
}
