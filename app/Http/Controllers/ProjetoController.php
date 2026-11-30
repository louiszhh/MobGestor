<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Material;
use App\Models\Projeto;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Cadastro de projetos vinculados a um cliente (RF19), com fluxo em etapas:
// dados do projeto -> ambientes (RF20) -> resumo. O tipo de imóvel cobre o RF21.
class ProjetoController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:'.LimitesValidacao::TEXTO],
            'status' => ['nullable', 'string', Rule::in(array_keys(Projeto::STATUS))],
        ]);

        $busca = $filtros['busca'] ?? null;
        $status = $filtros['status'] ?? null;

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
            // Catálogo inteiro: um material já vinculado a um ambiente ainda
            // pode ser vinculado a outro ambiente do mesmo projeto (RF22).
            'materiaisDisponiveis' => Material::orderBy('nome')->get(),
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
            'cliente_id' => ['bail', 'required', 'integer', 'exists:clientes,id'],
            'nome' => ['required', 'string', 'max:'.LimitesValidacao::TEXTO],
            'tipo_imovel' => ['required', 'string', Rule::in(Projeto::TIPOS_IMOVEL)],
            'status' => ['required', 'string', Rule::in(array_keys(Projeto::STATUS))],
            'data_inicio' => ['nullable', ...LimitesValidacao::data()],
            'previsao_entrega' => ['nullable', ...LimitesValidacao::data(), 'after_or_equal:data_inicio'],
            'descricao' => ['nullable', 'string', 'max:'.LimitesValidacao::TEXTO_LONGO],
            'valor_orcamento' => ['nullable', ...LimitesValidacao::valor(LimitesValidacao::VALOR_ORCAMENTO)],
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
