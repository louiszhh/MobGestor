<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HoraExtra extends Model
{
    /** @use HasFactory<\Database\Factories\HoraExtraFactory> */
    use HasFactory;

    protected $table = 'horas_extras';

    protected $fillable = [
        'funcionario_id',
        'data',
        'quantidade_horas',
        'valor_calculado',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'quantidade_horas' => 'decimal:2',
            'valor_calculado' => 'decimal:2',
        ];
    }

    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }

    // Valor das horas extras a partir da quantidade e do valor da hora vigente
    // (RF27). Usado no momento do registro para gravar valor_calculado.
    public static function calcularValor(float $quantidadeHoras): float
    {
        return round($quantidadeHoras * Configuracao::valorHora(), 2);
    }
}
