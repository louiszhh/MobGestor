<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Rules\QuantidadeCompativelComUnidade;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MaterialController extends Controller
{
    // Teto para estoque_atual e estoque_minimo, evita estouro da coluna decimal(12,3)
    // do Postgres (limite real e 999.999.999,999) e telas quebrando com valores
    // absurdos (ver item 5 da revisao do Sprint 1).
    private const QUANTIDADE_MAXIMA = 999999;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $categoria = $request->query('categoria');
        $busca = $request->query('busca');

        $materiais = Material::query()
            ->daCategoria($categoria)
            ->when($busca, fn ($q) => $q->where('nome', 'ilike', '%'.$busca.'%'))
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('materiais.index', [
            'materiais' => $materiais,
            'categorias' => Material::CATEGORIAS,
            'categoriaSelecionada' => $categoria,
            'busca' => $busca,
            'totais' => $this->totaisPorSituacao(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        return view('materiais.create', [
            'categorias' => Material::CATEGORIAS,
            'unidades' => Material::UNIDADES,
            // RF15: chegando de um codigo lido/digitado que nao foi encontrado,
            // pre-preenche o campo pra nao precisar digitar de novo.
            'codigoInicial' => $request->query('codigo'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $dados = $this->dadosValidados($request);

        $this->impedirDuplicidade($dados);

        Material::create($dados);

        return redirect()
            ->route('materiais.index')
            ->with('status', 'Material cadastrado com sucesso.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Material $material)
    {
        return view('materiais.edit', [
            'material' => $material,
            'categorias' => Material::CATEGORIAS,
            'unidades' => Material::UNIDADES,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Material $material)
    {
        $dados = $this->dadosValidados($request, $material);

        $this->impedirDuplicidade($dados, $material);

        $material->update($dados);

        return redirect()
            ->route('materiais.index')
            ->with('status', 'Material atualizado com sucesso.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Material $material)
    {
        $material->delete();

        return redirect()
            ->route('materiais.index')
            ->with('status', 'Material excluído.');
    }

    private function dadosValidados(Request $request, ?Material $material = null): array
    {
        $unidade = $request->input('unidade');

        return $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'categoria' => ['required', Rule::in(Material::CATEGORIAS)],
            'especificacao' => ['nullable', 'string', 'max:255'],
            'codigo' => [
                'nullable', 'string', 'max:255',
                Rule::unique('materiais', 'codigo')->ignore($material),
            ],
            'unidade' => ['required', Rule::in(Material::UNIDADES)],
            'estoque_atual' => [
                'required', 'numeric', 'min:0', 'max:'.self::QUANTIDADE_MAXIMA,
                new QuantidadeCompativelComUnidade($unidade),
            ],
            'estoque_minimo' => [
                'required', 'numeric', 'min:0', 'max:'.self::QUANTIDADE_MAXIMA,
                new QuantidadeCompativelComUnidade($unidade),
            ],
            'custo_unitario' => ['required', 'numeric', 'min:0'],
            'localizacao' => ['nullable', 'string', 'max:255'],
        ]);
    }

    // "Novo material" e so para um item que nunca existiu. Se ja existir um
    // material com o mesmo nome e especificacao, orienta a usar "Entrada de material".
    private function impedirDuplicidade(array $dados, ?Material $material = null): void
    {
        $existente = Material::where('nome', $dados['nome'])
            ->when(
                $dados['especificacao'] ?? null,
                fn ($q, $especificacao) => $q->where('especificacao', $especificacao),
                fn ($q) => $q->whereNull('especificacao'),
            )
            ->when($material, fn ($q) => $q->whereKeyNot($material->id))
            ->exists();

        if ($existente) {
            throw ValidationException::withMessages([
                'nome' => 'Já existe um material com esse nome e especificação. Use "Entrada de material" para adicionar quantidade ao estoque existente.',
            ]);
        }
    }

    // Contagem de materiais por situacao de estoque, exibida nos cards da listagem.
    private function totaisPorSituacao(): array
    {
        return [
            'total' => Material::count(),
            'disponiveis' => Material::where('estoque_atual', '>', 0)
                ->whereColumn('estoque_atual', '>', 'estoque_minimo')
                ->count(),
            'baixo' => Material::where('estoque_atual', '>', 0)
                ->whereColumn('estoque_atual', '<=', 'estoque_minimo')
                ->count(),
            'sem_estoque' => Material::where('estoque_atual', '<=', 0)->count(),
        ];
    }
}
