<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Projeto;
use App\Support\CalculadoraFitaBorda;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// Vínculo de materiais a um projeto (RF22), com verificação de disponibilidade
// real de estoque (RF23) e reserva lógica automática quando aprovado (RF24).
// Para material em metro (fita de borda), a quantidade prevista pode vir da
// calculadora de metragem (RF38, RF39).
class ProjetoMaterialController extends Controller
{
    public function store(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'material_id' => ['required', 'exists:materiais,id'],
            'quantidade_prevista' => ['nullable', 'numeric', 'min:0.001'],
            // Campos opcionais da calculadora de fita de borda.
            'fita_comprimento' => ['nullable', 'numeric', 'min:0'],
            'fita_largura' => ['nullable', 'numeric', 'min:0'],
            'fita_lados_compridos' => ['nullable', 'integer', 'min:0', 'max:2'],
            'fita_lados_curtos' => ['nullable', 'integer', 'min:0', 'max:2'],
            'fita_pecas' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($projeto->materiais()->where('material_id', $dados['material_id'])->exists()) {
            throw ValidationException::withMessages([
                'material_id' => 'Este material já está vinculado ao projeto.',
            ]);
        }

        $material = Material::findOrFail($dados['material_id']);

        $prevista = $this->quantidadePrevista($dados);

        if ($prevista === null || $prevista < 0.001) {
            throw ValidationException::withMessages([
                'quantidade_prevista' => 'Informe a quantidade prevista ou preencha a calculadora de fita de borda.',
            ]);
        }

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

    // Quantidade prevista informada tem prioridade; se vier vazia, tenta calcular
    // a partir dos campos da calculadora de fita de borda (RF38, RF39).
    private function quantidadePrevista(array $dados): ?float
    {
        if (($dados['quantidade_prevista'] ?? null) !== null) {
            return (float) $dados['quantidade_prevista'];
        }

        if (($dados['fita_comprimento'] ?? null) === null && ($dados['fita_largura'] ?? null) === null) {
            return null;
        }

        $metragem = CalculadoraFitaBorda::metragem(
            (float) ($dados['fita_comprimento'] ?? 0),
            (float) ($dados['fita_largura'] ?? 0),
            (int) ($dados['fita_lados_compridos'] ?? 0),
            (int) ($dados['fita_lados_curtos'] ?? 0),
            (int) ($dados['fita_pecas'] ?? 1),
        );

        return $metragem > 0 ? $metragem : null;
    }

    public function destroy(Projeto $projeto, Material $material)
    {
        abort_unless($projeto->materiais()->where('material_id', $material->id)->exists(), 404);

        $projeto->materiais()->detach($material->id);

        return back()->with('status', 'Material desvinculado e reserva liberada.');
    }
}
