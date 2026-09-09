<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Cadastro de clientes (RF18).
class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->query('busca');
        $tipo = $request->query('tipo');

        $clientes = Cliente::query()
            ->when($busca, fn ($q) => $q->where('nome', 'ilike', '%'.$busca.'%'))
            ->doTipo($tipo)
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('clientes.index', [
            'clientes' => $clientes,
            'tipos' => Cliente::TIPOS,
            'tipoSelecionado' => $tipo,
            'busca' => $busca,
            'totais' => $this->totais(),
        ]);
    }

    public function create()
    {
        return view('clientes.create', ['tipos' => Cliente::TIPOS]);
    }

    public function store(Request $request)
    {
        Cliente::create($this->dadosValidados($request));

        return redirect()
            ->route('clientes.index')
            ->with('status', 'Cliente cadastrado com sucesso.');
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', [
            'cliente' => $cliente,
            'tipos' => Cliente::TIPOS,
        ]);
    }

    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($this->dadosValidados($request));

        return redirect()
            ->route('clientes.index')
            ->with('status', 'Cliente atualizado com sucesso.');
    }

    public function destroy(Cliente $cliente)
    {
        $cliente->delete();

        return redirect()
            ->route('clientes.index')
            ->with('status', 'Cliente excluído.');
    }

    private function dadosValidados(Request $request): array
    {
        return $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'tipo' => ['required', Rule::in(array_keys(Cliente::TIPOS))],
            'cidade' => ['nullable', 'string', 'max:255'],
        ]);
    }

    // Contagens exibidas nos cards da listagem.
    private function totais(): array
    {
        return [
            'total' => Cliente::count(),
            'residenciais' => Cliente::where('tipo', 'residencial')->count(),
            'comerciais' => Cliente::where('tipo', 'comercial')->count(),
            'novos_mes' => Cliente::where('created_at', '>=', now()->startOfMonth())->count(),
        ];
    }
}
