<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'foto_url',
        'user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function horasExtras(): HasMany
    {
        return $this->hasMany(HoraExtra::class);
    }

    public function itensChecklistConfirmados(): HasMany
    {
        return $this->hasMany(ItemChecklist::class, 'responsavel_id');
    }

    // Iniciais do nome, usadas no avatar quando não há foto.
    public function iniciais(): string
    {
        $partes = preg_split('/\s+/', trim($this->nome)) ?: [];
        $primeira = Str::substr($partes[0] ?? '', 0, 1);
        $ultima = count($partes) > 1 ? Str::substr(end($partes), 0, 1) : '';

        return Str::upper($primeira.$ultima);
    }

    public function temAcessoAoSistema(): bool
    {
        return $this->user_id !== null;
    }
}
