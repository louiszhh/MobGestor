<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    /** @use HasFactory<\Database\Factories\ClienteFactory> */
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'nome',
        'telefone',
        'email',
        'tipo',
        'cidade',
    ];

    // Tipos de cliente (RF18), usados no select do formulário e nos indicadores.
    public const TIPOS = [
        'residencial' => 'Residencial',
        'comercial' => 'Comercial',
    ];

    public function rotuloTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function scopeDoTipo(Builder $query, ?string $tipo): Builder
    {
        return $query->when($tipo, fn (Builder $q) => $q->where('tipo', $tipo));
    }

    public function projetos(): HasMany
    {
        return $this->hasMany(Projeto::class);
    }
}
