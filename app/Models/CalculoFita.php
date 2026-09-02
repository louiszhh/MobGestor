<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculoFita extends Model
{
    /** @use HasFactory<\Database\Factories\CalculoFitaFactory> */
    use HasFactory;

    protected $table = 'calculos_fita';

    protected $fillable = [
        'projeto_id',
        'descricao',
        'comprimento_mm',
        'largura_mm',
        'quantidade_pecas',
        'lados_com_fita',
        'metragem_calculada',
    ];

    protected function casts(): array
    {
        return [
            'metragem_calculada' => 'decimal:3',
        ];
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    // Metragem de fita necessaria (RF38, RF39), formula simplificada: os lados
    // sao contados alternando comprimento e largura, comecando pelo comprimento.
    // 1 lado = comprimento; 2 = comprimento + largura; 3 = 2xcomprimento + largura;
    // 4 = 2xcomprimento + 2xlargura. Resultado em metros x quantidade de pecas.
    public static function calcularMetragem(int $comprimentoMm, int $larguraMm, int $quantidadePecas, int $lados): float
    {
        $lados = max(0, min(4, $lados));

        $vezesComprimento = (int) ceil($lados / 2);
        $vezesLargura = (int) floor($lados / 2);

        $perimetroMm = $vezesComprimento * $comprimentoMm + $vezesLargura * $larguraMm;

        return round($perimetroMm / 1000 * max(1, $quantidadePecas), 3);
    }
}
