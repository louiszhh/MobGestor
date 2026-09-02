<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Rules\QuantidadeCompativelComUnidade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
            'material_id' => ['required', 'exists:materiais,id'],
        ]);

        $material = Material::findOrFail($request->input('material_id'));

        $dados = $request->validate([
            'quantidade' => [
                'required', 'numeric', 'min:0.001',
                new QuantidadeCompativelComUnidade($material->unidade),
            ],
        ]);

        // RNF14: nao permitir saida maior que o disponivel.
        if ((float) $dados['quantidade'] > (float) $material->estoque_atual) {
            throw ValidationException::withMessages([
                'quantidade' => 'Quantidade indisponível em estoque, disponível: '.($material->estoque_atual + 0).'.',
            ]);
        }

        DB::transaction(function () use ($material, $dados, $request) {
            $material->decrement('estoque_atual', $dados['quantidade']);

            MovimentacaoEstoque::create([
                'material_id' => $material->id,
                'tipo' => MovimentacaoEstoque::TIPO_SAIDA,
                'quantidade' => $dados['quantidade'],
                'usuario_id' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('materiais.index')
            ->with('status', 'Saída registrada: -'.$dados['quantidade'].' '.$material->unidade.' em '.$material->nome.'.');
    }
}
