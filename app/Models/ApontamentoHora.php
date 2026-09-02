<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApontamentoHora extends Model
{
    /** @use HasFactory<\Database\Factories\ApontamentoHoraFactory> */
    use HasFactory;

    protected $table = 'apontamentos_hora';

    protected $fillable = [
        'funcionario_id',
        'projeto_id',
        'data',
        'quantidade_horas',
        'tipo',
        'observacao',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'quantidade_horas' => 'decimal:2',
        ];
    }

    public const TIPO_EXTRA = 'extra';
    public const TIPO_PROJETO = 'projeto';

    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    // Valor do apontamento: horas x valor da hora configurado (RF27, RF35).
    public function valor(): float
    {
        return (float) $this->quantidade_horas * Configuracao::valorHora();
    }
}
