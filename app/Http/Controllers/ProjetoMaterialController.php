<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Vínculo de materiais a um projeto (RF22), com verificação de disponibilidade
// de estoque (RF23) e reserva automática do que estiver disponível (RF24).
class ProjetoMaterialController extends Controller
{
    public function store(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'material_id' => ['required', 'exists:materiais,id'],
            'quantidade_prevista' => ['required', 'numeric', 'min:0.001'],
        ]);

        if ($projeto->materiais()->where('material_id', $dados['material_id'])->exists()) {
            return back()->withErrors(['material_id' => 'Este material já está vinculado ao projeto.']);
        }

        $material = Material::findOrFail($dados['material_id']);
        $prevista = (float) $dados['quantidade_prevista'];

        // RF23 + RF24: reserva o que estiver disponível, sem deixar o disponível negativo.
        $disponivel = max(0, $material->quantidadeDisponivel());
        $reservada = min($prevista, $disponivel);

        DB::transaction(function () use ($projeto, $material, $prevista, $reservada) {
            $projeto->materiais()->attach($material->id, [
                'quantidade_prevista' => $prevista,
                'quantidade_reservada' => $reservada,
            ]);

            if ($reservada > 0) {
                $material->increment('quantidade_reservada', $reservada);
            }
        });

        $mensagem = $reservada >= $prevista
            ? 'Material vinculado e '.($reservada + 0).' '.$material->unidade.' reservados no estoque.'
            : 'Material vinculado. Estoque insuficiente: apenas '.($reservada + 0).' de '.($prevista + 0).' '.$material->unidade.' reservados.';

        return back()->with('status', $mensagem);
    }

    public function destroy(Projeto $projeto, Material $material)
    {
        $vinculo = $projeto->materiais()->where('material_id', $material->id)->first();

        abort_unless($vinculo !== null, 404);

        DB::transaction(function () use ($projeto, $material, $vinculo) {
            $reservada = (float) $vinculo->pivot->quantidade_reservada;

            if ($reservada > 0) {
                $material->decrement('quantidade_reservada', $reservada);
            }

            $projeto->materiais()->detach($material->id);
        });

        return back()->with('status', 'Material desvinculado e reserva liberada.');
    }
}
