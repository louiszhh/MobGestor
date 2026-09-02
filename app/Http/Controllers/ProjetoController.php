<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Material;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Cadastro de projetos vinculados a um cliente (RF19 a RF24).
class ProjetoController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->query('busca');
        $status = $request->query('status');

        $projetos = Projeto::query()
            ->with('cliente')
            ->withCount('ambientes')
            ->when($busca, fn ($q) => $q->where('nome', 'ilike', '%'.$busca.'%'))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('projetos.index', [
            'projetos' => $projetos,
            'busca' => $busca,
            'statusSelecionado' => $status,
            'situacoes' => Projeto::STATUS,
            'totais' => [
                'total' => Projeto::count(),
                'em_andamento' => Projeto::where('status', 'em_andamento')->count(),
                'orcamento' => Projeto::where('status', 'orcamento')->count(),
                'concluidos' => Projeto::where('status', 'concluido')->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('projetos.create', [
            'clientes' => Cliente::orderBy('nome')->get(),
            'situacoes' => Projeto::STATUS,
        ]);
    }

    public function store(Request $request)
    {
        $projeto = Projeto::create($this->dadosValidados($request));

        // Segue para a etapa 2 do fluxo (ambientes), como no protótipo.
        return redirect()
            ->route('projetos.ambientes', $projeto)
            ->with('status', 'Projeto criado. Agora adicione os ambientes.');
    }

    // Etapa 2 do cadastro de projeto: adicionar ambientes (protótipo 04).
    public function ambientes(Projeto $projeto)
    {
        $projeto->load('ambientes');

        return view('projetos.ambientes', ['projeto' => $projeto]);
    }

    public function show(Request $request, Projeto $projeto)
    {
        $projeto->load(['cliente', 'ambientes', 'materiais']);

        $aba = $request->query('aba', 'resumo');

        return view('projetos.show', [
            'projeto' => $projeto,
            'aba' => $aba,
            // Materiais que ainda nao estao vinculados, para o formulário de vínculo.
            'materiaisDisponiveis' => Material::orderBy('nome')
                ->whereNotIn('id', $projeto->materiais->pluck('id'))
                ->get(),
        ]);
    }

    public function edit(Projeto $projeto)
    {
        return view('projetos.edit', [
            'projeto' => $projeto,
            'clientes' => Cliente::orderBy('nome')->get(),
            'situacoes' => Projeto::STATUS,
        ]);
    }

    public function update(Request $request, Projeto $projeto)
    {
        $projeto->update($this->dadosValidados($request));

        return redirect()
            ->route('projetos.show', $projeto)
            ->with('status', 'Projeto atualizado com sucesso.');
    }

    public function destroy(Projeto $projeto)
    {
        // Libera as reservas de estoque dos materiais vinculados antes de excluir.
        foreach ($projeto->materiais as $material) {
            $material->decrement('quantidade_reservada', $material->pivot->quantidade_reservada);
        }

        $projeto->delete();

        return redirect()
            ->route('projetos.index')
            ->with('status', 'Projeto excluído.');
    }

    private function dadosValidados(Request $request): array
    {
        return $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
            'nome' => ['required', 'string', 'max:255'],
            'tipo_imovel' => ['nullable', 'string', 'max:255'],
            'data_inicio' => ['nullable', 'date'],
            'previsao_entrega' => ['nullable', 'date'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(Projeto::STATUS))],
            'valor_orcamento' => ['nullable', 'numeric', 'min:0'],
        ]);
    }
}
