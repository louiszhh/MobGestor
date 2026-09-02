<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Funcionario extends Model
{
    /** @use HasFactory<\Database\Factories\FuncionarioFactory> */
    use HasFactory;

    protected $table = 'funcionarios';

    protected $fillable = [
        'nome',
        'funcao',
        'foto',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }

    public function apontamentos(): HasMany
    {
        return $this->hasMany(ApontamentoHora::class);
    }

    // Iniciais do nome, usadas no avatar quando nao ha foto.
    public function iniciais(): string
    {
        $partes = preg_split('/\s+/', trim($this->nome)) ?: [];
        $primeira = Str::substr($partes[0] ?? '', 0, 1);
        $ultima = count($partes) > 1 ? Str::substr(end($partes), 0, 1) : '';

        return Str::upper($primeira.$ultima);
    }
}
