<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Despesa extends Model
{
    /** @use HasFactory<\Database\Factories\DespesaFactory> */
    use HasFactory;

    protected $table = 'despesas';

    protected $fillable = [
        'projeto_id',
        'tipo',
        'descricao',
        'valor',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
        ];
    }

    public const TIPOS = [
        'frete' => 'Frete',
        'combustivel' => 'Combustível',
        'outros' => 'Outros',
    ];

    // Tipo cujo total forma o custo de deslocamento do projeto (RF37).
    public const TIPO_DESLOCAMENTO = 'frete';

    public function rotuloTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }
}
