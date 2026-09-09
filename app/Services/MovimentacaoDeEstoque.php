<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use Illuminate\Validation\ValidationException;

// Baixa de estoque de material, reaproveitada por qualquer fluxo que precise
// tirar quantidade do estoque: saída manual (RF12) e conclusão de item de
// checklist (RF32). Centraliza a regra de não deixar o estoque negativo (RNF14)
// e o formato do registro de movimentação.
class MovimentacaoDeEstoque
{
    // Registra a saída de `quantidade` unidades do material e grava a
    // movimentação com o usuário responsável. Deve ser chamada dentro de uma
    // transação pelo fluxo que a usa. Lança ValidationException, no campo
    // informado, se a baixa passar do estoque disponível (RNF14).
    public static function registrarSaida(Material $material, float $quantidade, int $usuarioId, string $campoErro = 'quantidade'): void
    {
        if ($quantidade > (float) $material->estoque_atual) {
            throw ValidationException::withMessages([
                $campoErro => 'Quantidade indisponível em estoque de '.$material->nome
                    .', disponível: '.($material->estoque_atual + 0).' '.$material->unidade.'.',
            ]);
        }

        $material->decrement('estoque_atual', $quantidade);

        MovimentacaoEstoque::create([
            'material_id' => $material->id,
            'tipo' => MovimentacaoEstoque::TIPO_SAIDA,
            'quantidade' => $quantidade,
            'usuario_id' => $usuarioId,
        ]);
    }
}
