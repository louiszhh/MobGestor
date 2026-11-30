<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Projeto;
use App\Support\CalculadoraFitaBorda;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'material_id' => ['bail', 'required', 'integer', 'exists:materiais,id'],
            // Opcional: material sem ambiente vale para o projeto inteiro.
            'ambiente_id' => ['bail', 'nullable', 'integer', Rule::exists('ambientes', 'id')->where('projeto_id', $projeto->id)],
            'quantidade_prevista' => ['nullable', 'min:0.001', ...LimitesValidacao::quantidade()],
            // Campos opcionais da calculadora de fita de borda, dimensoes em metros.
            'fita_comprimento' => ['nullable', 'numeric', 'min:0', 'max:'.LimitesValidacao::DIMENSAO_PECA, 'decimal:0,3'],
            'fita_largura' => ['nullable', 'numeric', 'min:0', 'max:'.LimitesValidacao::DIMENSAO_PECA, 'decimal:0,3'],
            'fita_lados_compridos' => ['nullable', 'integer', 'min:0', 'max:2'],
            'fita_lados_curtos' => ['nullable', 'integer', 'min:0', 'max:2'],
            'fita_pecas' => ['nullable', 'integer', 'min:1', 'max:'.LimitesValidacao::PECAS_IGUAIS],
        ]);

        $ambienteId = ($dados['ambiente_id'] ?? null) !== null ? (int) $dados['ambiente_id'] : null;

        if ($this->jaVinculado($projeto, (int) $dados['material_id'], $ambienteId)) {
            throw ValidationException::withMessages([
                'material_id' => $ambienteId
                    ? 'Este material já está vinculado a este ambiente do projeto.'
                    : 'Este material já está vinculado ao projeto sem ambiente específico.',
            ]);
        }

        $material = Material::findOrFail($dados['material_id']);

        $prevista = $this->quantidadePrevista($dados);

        if ($prevista === null || $prevista < 0.001) {
            throw ValidationException::withMessages([
                'quantidade_prevista' => 'Informe a quantidade prevista ou preencha a calculadora de fita de borda.',
            ]);
        }

        $disponivel = $material->quantidadeDisponivelParaReserva();

        // RF23: bloqueia o vínculo se a quantidade prevista não cabe no disponível.
        if ($prevista > $disponivel) {
            throw ValidationException::withMessages([
                'quantidade_prevista' => 'Estoque insuficiente. Disponível para reserva: '
                    .($disponivel + 0).' '.$material->unidade.'.',
            ]);
        }

        // RF24: aprovado, reserva o total previsto. Não altera o estoque físico.
        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $ambienteId,
            'quantidade_prevista' => $prevista,
            'quantidade_reservada' => $prevista,
        ]);

        return back()->with('status', 'Material vinculado e '.($prevista + 0).' '.$material->unidade.' reservados.');
    }

    // O mesmo material pode se repetir em ambientes diferentes do projeto, mas
    // não duas vezes no mesmo ambiente nem duas vezes como material geral.
    private function jaVinculado(Projeto $projeto, int $materialId, ?int $ambienteId): bool
    {
        $vinculos = $projeto->materiais()->wherePivot('material_id', $materialId);

        if ($ambienteId === null) {
            $vinculos->wherePivotNull('ambiente_id');
        } else {
            $vinculos->wherePivot('ambiente_id', $ambienteId);
        }

        return $vinculos->exists();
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

    // Remove uma linha do vínculo, não todas as linhas do material: o mesmo
    // material pode estar em mais de um ambiente do projeto.
    public function destroy(Projeto $projeto, int $vinculo)
    {
        abort_unless($projeto->materiais()->wherePivot('id', $vinculo)->exists(), 404);

        $projeto->materiais()->wherePivot('id', $vinculo)->detach();

        return back()->with('status', 'Material desvinculado e reserva liberada.');
    }
}
