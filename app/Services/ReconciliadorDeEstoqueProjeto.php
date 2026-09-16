<?php

namespace App\Services;

use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\Projeto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

// Reconciliação de estoque ao concluir um projeto: o que foi previsto (RF22)
// e ainda não tinha baixa registrada via checklist (RF32) é descontado agora,
// e a reserva lógica (RF24) é liberada, já que um projeto concluído não
// reserva mais nada. Concluir é uma ação do usuário e não pode travar por
// causa de uma inconsistência de estoque, então falhas viram log, não exceção.
class ReconciliadorDeEstoqueProjeto
{
    public static function reconciliar(Projeto $projeto): void
    {
        // O mesmo material pode estar vinculado a mais de um ambiente do
        // projeto, em linhas separadas. A baixa e a reserva sao por material,
        // entao soma o previsto das linhas antes de reconciliar, senao o total
        // ja baixado no checklist seria descontado uma vez por linha.
        foreach ($projeto->materiais->groupBy('id') as $linhas) {
            $material = $linhas->first();
            $previsto = (float) $linhas->sum(fn (Material $linha) => (float) $linha->pivot->quantidade_prevista);

            try {
                self::reconciliarMaterial($projeto, $material, $previsto);
            } catch (Throwable $erro) {
                Log::warning('Falha ao reconciliar estoque na conclusão do projeto.', [
                    'projeto_id' => $projeto->id,
                    'material_id' => $material->id,
                    'erro' => $erro->getMessage(),
                ]);
            }
        }
    }

    private static function reconciliarMaterial(Projeto $projeto, Material $material, float $previsto): void
    {
        DB::transaction(function () use ($projeto, $material, $previsto) {
            $jaBaixadoViaChecklist = (float) ItemChecklist::query()
                ->where('projeto_id', $projeto->id)
                ->where('material_id', $material->id)
                ->sum('quantidade_concluida');

            $faltante = $previsto - $jaBaixadoViaChecklist;

            if ($faltante > 0) {
                $materialAtual = Material::whereKey($material->id)->lockForUpdate()->first();
                $disponivel = (float) $materialAtual->estoque_atual;
                $baixar = min($faltante, $disponivel);
                $usuarioId = Auth::id();

                if ($baixar > 0 && $usuarioId !== null) {
                    MovimentacaoDeEstoque::registrarSaida($materialAtual, $baixar, $usuarioId, 'conclusao_projeto');
                } elseif ($baixar > 0) {
                    Log::warning('Baixa de estoque na conclusão do projeto não registrada: sem usuário autenticado.', [
                        'projeto_id' => $projeto->id,
                        'material_id' => $material->id,
                        'quantidade' => $baixar,
                    ]);
                }

                if ($faltante > $disponivel) {
                    Log::warning('Estoque insuficiente para reconciliar material na conclusão do projeto.', [
                        'projeto_id' => $projeto->id,
                        'material_id' => $material->id,
                        'faltante' => $faltante,
                        'disponivel' => $disponivel,
                    ]);
                }
            }

            // A reserva não faz mais sentido para um projeto concluído,
            // independente de a baixa acima ter coberto tudo ou não.
            $projeto->materiais()->updateExistingPivot($material->id, [
                'quantidade_reservada' => 0,
            ]);
        });
    }
}
