<?php

namespace App\Support;

// Metragem de fita de borda sugerida a partir das dimensões da peça e de quantos
// lados recebem fita (RF38, RF39). Simplificação: cada lado comprido consome o
// comprimento da peça, cada lado curto consome a largura; multiplica pelo número
// de peças iguais. O resultado é só uma sugestão para preencher a quantidade
// prevista, não uma trava.
class CalculadoraFitaBorda
{
    public static function metragem(
        float $comprimento,
        float $largura,
        int $ladosCompridos,
        int $ladosCurtos,
        int $pecas = 1,
    ): float {
        $ladosCompridos = max(0, min(2, $ladosCompridos));
        $ladosCurtos = max(0, min(2, $ladosCurtos));
        $pecas = max(1, $pecas);

        $porPeca = $ladosCompridos * $comprimento + $ladosCurtos * $largura;

        return round($porPeca * $pecas, 3);
    }
}
