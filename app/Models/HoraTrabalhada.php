<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Horas normais trabalhadas num projeto (RF34). Diferente de HoraExtra, que é
// controle de folha mensal e não tem projeto.
class HoraTrabalhada extends Model
{
    /** @use HasFactory<\Database\Factories\HoraTrabalhadaFactory> */
    use HasFactory;

    protected $table = 'horas_trabalhadas';

    protected $fillable = [
        'funcionario_id',
        'projeto_id',
        'data',
        'quantidade_horas',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'quantidade_horas' => 'decimal:2',
        ];
    }

    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class);
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }
}
