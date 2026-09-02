<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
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
    public function create()
    {
        return view('materiais.create', [
            'categorias' => Material::CATEGORIAS,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Material::create($this->dadosValidados($request));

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
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Material $material)
    {
        $material->update($this->dadosValidados($request));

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

    private function dadosValidados(Request $request): array
    {
        return $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'categoria' => ['required', Rule::in(Material::CATEGORIAS)],
            'especificacao' => ['nullable', 'string', 'max:255'],
            'unidade' => ['required', 'string', 'max:20'],
            'estoque_atual' => ['required', 'numeric', 'min:0'],
            'estoque_minimo' => ['required', 'numeric', 'min:0'],
            'custo_unitario' => ['required', 'numeric', 'min:0'],
            'localizacao' => ['nullable', 'string', 'max:255'],
        ]);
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
