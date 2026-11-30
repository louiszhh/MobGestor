<?php

namespace App\Http\Controllers;

use App\Models\Funcionario;
use App\Models\User;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Cadastro de funcionários (RF25).
class FuncionarioController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->validate([
            'busca' => ['nullable', 'string', 'max:'.LimitesValidacao::TEXTO],
        ])['busca'] ?? null;

        $funcionarios = Funcionario::query()
            ->with('user')
            ->when($busca, fn ($q) => $q->where('nome', 'ilike', '%'.$busca.'%'))
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('funcionarios.index', [
            'funcionarios' => $funcionarios,
            'busca' => $busca,
            'totais' => [
                'total' => Funcionario::count(),
                'com_acesso' => Funcionario::whereNotNull('user_id')->count(),
                'sem_acesso' => Funcionario::whereNull('user_id')->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('funcionarios.create', ['usuarios' => $this->usuariosDisponiveis()]);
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
        return view('funcionarios.edit', [
            'funcionario' => $funcionario,
            'usuarios' => $this->usuariosDisponiveis($funcionario),
        ]);
    }

    public function update(Request $request, Funcionario $funcionario)
    {
        $funcionario->update($this->dadosValidados($request, $funcionario));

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

    private function dadosValidados(Request $request, ?Funcionario $funcionario = null): array
    {
        return $request->validate([
            'nome' => ['required', 'string', 'max:'.LimitesValidacao::TEXTO],
            'funcao' => ['required', 'string', 'max:'.LimitesValidacao::TEXTO],
            // Foto opcional por URL; upload de arquivo fica para depois. So http(s),
            // porque o valor vai para o src de uma imagem.
            'foto_url' => ['nullable', 'string', 'url:http,https', 'max:'.LimitesValidacao::TEXTO],
            // Um usuário só pode estar vinculado a um funcionário.
            'user_id' => [
                'bail', 'nullable', 'integer',
                Rule::exists('users', 'id'),
                Rule::unique('funcionarios', 'user_id')->ignore($funcionario),
            ],
        ]);
    }

    // Usuários ainda não vinculados a nenhum funcionário (mais o já vinculado a este).
    private function usuariosDisponiveis(?Funcionario $funcionario = null)
    {
        return User::query()
            ->where(function ($q) use ($funcionario) {
                $q->whereNotIn('id', Funcionario::whereNotNull('user_id')->pluck('user_id'));

                if ($funcionario?->user_id) {
                    $q->orWhere('id', $funcionario->user_id);
                }
            })
            ->orderBy('name')
            ->get();
    }
}
