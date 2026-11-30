<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use Illuminate\Http\Request;

// Historico de movimentacoes de estoque (RF16), mais recente primeiro.
class MovimentacaoEstoqueController extends Controller
{
    public function index(Request $request)
    {
        $materialId = $request->validate([
            'material_id' => ['nullable', 'integer'],
        ])['material_id'] ?? null;

        $movimentacoes = MovimentacaoEstoque::with(['material', 'usuario'])
            ->when($materialId, fn ($q) => $q->where('material_id', $materialId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('materiais.movimentacoes', [
            'movimentacoes' => $movimentacoes,
            'materiais' => Material::orderBy('nome')->get(),
            'materialSelecionado' => $materialId,
        ]);
    }
}
