<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;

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
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Material $material)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Material $material)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Material $material)
    {
        //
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
