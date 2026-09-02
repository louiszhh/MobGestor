<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Rules\QuantidadeCompativelComUnidade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Entrada de estoque para material ja cadastrado (RF11 + RF14 simplificados).
// Leitura de codigo de barras (RF13) fica para o Sprint 2, aqui a busca e por nome.
class EntradaEstoqueController extends Controller
{
    // Mesmo teto usado no cadastro de materiais (MaterialController), evita
    // que a soma da entrada ultrapasse o limite de negocio combinado.
    private const QUANTIDADE_MAXIMA = 999999;

    public function create()
    {
        return view('materiais.entrada', [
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
                'required', 'numeric', 'min:0.001', 'max:'.self::QUANTIDADE_MAXIMA,
                new QuantidadeCompativelComUnidade($material->unidade),
            ],
        ]);

        if ((float) $material->estoque_atual + (float) $dados['quantidade'] > self::QUANTIDADE_MAXIMA) {
            throw ValidationException::withMessages([
                'quantidade' => 'Essa entrada ultrapassa o limite máximo de estoque ('.self::QUANTIDADE_MAXIMA.').',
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
