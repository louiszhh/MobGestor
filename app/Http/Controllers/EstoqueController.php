<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;

// Visão de estoque (protótipo 08): mesma base de Materiais, com foco em
// quantidades, situação e localização. RF17 (alerta de estoque mínimo).
class EstoqueController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->query('busca');
        $categoria = $request->query('categoria');
        $situacao = $request->query('situacao');

        $materiais = Material::query()
            ->daCategoria($categoria)
            ->when($busca, fn ($q) => $q->where('nome', 'ilike', '%'.$busca.'%'))
            ->when($situacao === 'disponivel', fn ($q) => $q->where('estoque_atual', '>', 0)->whereColumn('estoque_atual', '>', 'estoque_minimo'))
            ->when($situacao === 'baixo', fn ($q) => $q->where('estoque_atual', '>', 0)->whereColumn('estoque_atual', '<=', 'estoque_minimo'))
            ->when($situacao === 'sem_estoque', fn ($q) => $q->where('estoque_atual', '<=', 0))
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        return view('estoque.index', [
            'materiais' => $materiais,
            'categorias' => Material::CATEGORIAS,
            'busca' => $busca,
            'categoriaSelecionada' => $categoria,
            'situacaoSelecionada' => $situacao,
            'totais' => [
                'total' => Material::count(),
                'disponiveis' => Material::where('estoque_atual', '>', 0)->whereColumn('estoque_atual', '>', 'estoque_minimo')->count(),
                'baixo' => Material::where('estoque_atual', '>', 0)->whereColumn('estoque_atual', '<=', 'estoque_minimo')->count(),
                'sem_estoque' => Material::where('estoque_atual', '<=', 0)->count(),
            ],
        ]);
    }
}
