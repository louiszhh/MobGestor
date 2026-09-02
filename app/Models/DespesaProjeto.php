<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DespesaProjeto extends Model
{
    /** @use HasFactory<\Database\Factories\DespesaProjetoFactory> */
    use HasFactory;

    protected $table = 'despesas_projeto';

    protected $fillable = [
        'projeto_id',
        'tipo',
        'descricao',
        'valor',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data' => 'date',
        ];
    }

    public const TIPOS = [
        'frete' => 'Frete',
        'combustivel' => 'Combustível',
        'viagem' => 'Viagem',
        'outros' => 'Outros',
    ];

    // Tipos que compoem o custo de deslocamento (RF37).
    public const TIPOS_DESLOCAMENTO = ['frete', 'combustivel', 'viagem'];

    public function rotuloTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }
}
