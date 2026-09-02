<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Rules\QuantidadeCompativelComUnidade;
use Illuminate\Http\Request;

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
            'material_id' => ['required', 'exists:materiais,id'],
        ]);

        $material = Material::findOrFail($request->input('material_id'));

        $dados = $request->validate([
            'quantidade' => [
                'required', 'numeric', 'min:0.001',
                new QuantidadeCompativelComUnidade($material->unidade),
            ],
        ]);

        $material->increment('estoque_atual', $dados['quantidade']);

        return redirect()
            ->route('materiais.index')
            ->with('status', 'Entrada registrada: +'.$dados['quantidade'].' '.$material->unidade.' em '.$material->nome.'.');
    }
}
