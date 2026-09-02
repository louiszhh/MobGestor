<?php

namespace App\Models;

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

    public const TIPOS = [
        'residencial' => 'Residencial',
        'comercial' => 'Comercial',
    ];

    public function rotuloTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function projetos(): HasMany
    {
        return $this->hasMany(Projeto::class);
    }
}
