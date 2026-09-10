<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Material;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Cadastro de projetos vinculados a um cliente (RF19), com fluxo em etapas:
// dados do projeto -> ambientes (RF20) -> resumo. O tipo de imóvel cobre o RF21.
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
            ->comStatus($status)
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('projetos.index', [
            'projetos' => $projetos,
            'situacoes' => Projeto::STATUS,
            'statusSelecionado' => $status,
            'busca' => $busca,
            'totais' => $this->totais(),
        ]);
    }

    public function create()
    {
        return view('projetos.create', [
            'clientes' => Cliente::orderBy('nome')->get(),
            'situacoes' => Projeto::STATUS,
            'tiposImovel' => Projeto::TIPOS_IMOVEL,
        ]);
    }

    public function store(Request $request)
    {
        $projeto = Projeto::create($this->dadosValidados($request));

        // Etapa 1 concluída: segue para a etapa 2 (ambientes).
        return redirect()
            ->route('projetos.ambientes', $projeto)
            ->with('status', 'Projeto criado. Agora adicione os ambientes.');
    }

    // Etapa 2 do fluxo: adicionar e remover ambientes do projeto.
    public function ambientes(Projeto $projeto)
    {
        $projeto->load('ambientes');

        return view('projetos.ambientes', ['projeto' => $projeto]);
    }

    public function show(Request $request, Projeto $projeto)
    {
        $projeto->load(['cliente', 'ambientes', 'materiais']);

        return view('projetos.show', [
            'projeto' => $projeto,
            'aba' => $request->query('aba', 'resumo'),
            // Materiais ainda não vinculados, para o formulário de vínculo (RF22).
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
            'tiposImovel' => Projeto::TIPOS_IMOVEL,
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
            'tipo_imovel' => ['required', Rule::in(Projeto::TIPOS_IMOVEL)],
            'status' => ['required', Rule::in(array_keys(Projeto::STATUS))],
            'data_inicio' => ['nullable', 'date'],
            'previsao_entrega' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'valor_orcamento' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    // Contagens exibidas nos cards da listagem.
    private function totais(): array
    {
        return [
            'total' => Projeto::count(),
            'orcamento' => Projeto::where('status', 'orcamento')->count(),
            'em_producao' => Projeto::whereIn('status', ['producao', 'montagem'])->count(),
            'concluidos' => Projeto::where('status', 'concluido')->count(),
        ];
    }
}
