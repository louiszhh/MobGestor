<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Rules\QuantidadeCompativelComUnidade;
use App\Services\MovimentacaoDeEstoque;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Saida de estoque para material ja cadastrado (RF12).
class SaidaEstoqueController extends Controller
{
    public function create()
    {
        return view('materiais.saida', [
            'materiais' => Material::orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'material_id' => ['bail', 'required', 'integer', 'exists:materiais,id'],
        ]);

        $material = Material::findOrFail($request->input('material_id'));

        $dados = $request->validate([
            'quantidade' => [
                'required', 'min:0.001', ...LimitesValidacao::quantidade(),
                new QuantidadeCompativelComUnidade($material->unidade),
            ],
        ]);

        // Baixa de estoque com a regra do RNF14 (nao deixar negativo) centralizada
        // no servico, reaproveitado pela conclusao de item de checklist (RF32).
        DB::transaction(fn () => MovimentacaoDeEstoque::registrarSaida(
            $material,
            (float) $dados['quantidade'],
            $request->user()->id,
        ));

        return redirect()
            ->route('materiais.index')
            ->with('status', 'Saída registrada: -'.$dados['quantidade'].' '.$material->unidade.' em '.$material->nome.'.');
    }
}
