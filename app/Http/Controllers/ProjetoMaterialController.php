<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// Vínculo de materiais a um projeto (RF22), com verificação de disponibilidade
// real de estoque (RF23) e reserva lógica automática quando aprovado (RF24).
class ProjetoMaterialController extends Controller
{
    public function store(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'material_id' => ['required', 'exists:materiais,id'],
            'quantidade_prevista' => ['required', 'numeric', 'min:0.001'],
        ]);

        if ($projeto->materiais()->where('material_id', $dados['material_id'])->exists()) {
            throw ValidationException::withMessages([
                'material_id' => 'Este material já está vinculado ao projeto.',
            ]);
        }

        $material = Material::findOrFail($dados['material_id']);
        $prevista = (float) $dados['quantidade_prevista'];
        $disponivel = $material->quantidadeDisponivelParaReserva($projeto->id);

        // RF23: bloqueia o vínculo se a quantidade prevista não cabe no disponível.
        if ($prevista > $disponivel) {
            throw ValidationException::withMessages([
                'quantidade_prevista' => 'Estoque insuficiente. Disponível para reserva: '
                    .($disponivel + 0).' '.$material->unidade.'.',
            ]);
        }

        // RF24: aprovado, reserva o total previsto. Não altera o estoque físico.
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => $prevista,
            'quantidade_reservada' => $prevista,
        ]);

        return back()->with('status', 'Material vinculado e '.($prevista + 0).' '.$material->unidade.' reservados.');
    }

    public function destroy(Projeto $projeto, Material $material)
    {
        abort_unless($projeto->materiais()->where('material_id', $material->id)->exists(), 404);

        $projeto->materiais()->detach($material->id);

        return back()->with('status', 'Material desvinculado e reserva liberada.');
    }
}
