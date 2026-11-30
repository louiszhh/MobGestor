<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Rules\QuantidadeCompativelComUnidade;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Entrada de estoque para material ja cadastrado (RF11 + RF14 simplificados).
// Leitura de codigo de barras (RF13) fica para o Sprint 2, aqui a busca e por nome.
class EntradaEstoqueController extends Controller
{
    public function create()
    {
        return view('materiais.entrada', [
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

        // Evita que a soma da entrada ultrapasse o mesmo teto do cadastro de materiais.
        if ((float) $material->estoque_atual + (float) $dados['quantidade'] > LimitesValidacao::QUANTIDADE) {
            throw ValidationException::withMessages([
                'quantidade' => 'Essa entrada ultrapassa o limite máximo de estoque ('.LimitesValidacao::QUANTIDADE.').',
            ]);
        }

        DB::transaction(function () use ($material, $dados, $request) {
            $material->increment('estoque_atual', $dados['quantidade']);

            MovimentacaoEstoque::create([
                'material_id' => $material->id,
                'tipo' => MovimentacaoEstoque::TIPO_ENTRADA,
                'quantidade' => $dados['quantidade'],
                'usuario_id' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('materiais.index')
            ->with('status', 'Entrada registrada: +'.$dados['quantidade'].' '.$material->unidade.' em '.$material->nome.'.');
    }
}
